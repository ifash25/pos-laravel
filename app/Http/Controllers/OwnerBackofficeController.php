<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Models\Table;
use App\Models\TableQrCode;
use App\Models\User;
use App\Support\OrderVoidService;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OwnerBackofficeController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly OrderVoidService $voidService,
    ) {}

    public function dashboard(): View
    {
        $tenant = $this->tenantContext->tenant();

        $todayOrders = Order::query()
            ->where('status', 'paid')
            ->whereDate('created_at', today());

        $todayRevenue = (float) (clone $todayOrders)->sum('total');
        $todayOrderCount = (int) (clone $todayOrders)->count();

        $todayHpp = (float) OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('status', 'paid')->whereDate('created_at', today()))
            ->selectRaw('COALESCE(SUM(hpp * qty), 0) as total_hpp')
            ->value('total_hpp');

        $lowStockIngredients = Ingredient::query()
            ->whereColumn('stock_qty', '<=', 'min_stock')
            ->orderBy('stock_qty')
            ->get();

        $staffs = User::where('tenant_id', $tenant->id)
            ->whereIn('role', ['kasir', 'barista'])
            ->orderBy('name')
            ->get();

        $products = Product::with(['category', 'recipes.ingredient'])->orderBy('name')->get();
        $categories = Category::orderBy('sort_order')->get();
        $ingredients = Ingredient::orderBy('name')->get();
        $tables = Table::with('qrCode')->orderBy('number')->get();

        return view('owner.dashboard', compact(
            'tenant',
            'staffs',
            'todayRevenue',
            'todayOrderCount',
            'todayHpp',
            'lowStockIngredients',
            'products',
            'categories',
            'ingredients',
            'tables'
        ));
    }

    public function reports(Request $request): View
    {
        $tenant = $this->tenantContext->tenant();

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'cashier_id' => ['nullable', 'integer'],
            'payment_method' => ['nullable', 'in:cash,qris,debit,transfer'],
        ]);

        $from = ! empty($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : today()->startOfDay();
        $to = ! empty($validated['to'])
            ? Carbon::parse($validated['to'])->endOfDay()
            : today()->endOfDay();

        $baseQuery = Order::query()
            ->where('status', 'paid')
            ->whereBetween('created_at', [$from, $to])
            ->when(! empty($validated['cashier_id']), fn ($q) => $q->where('user_id', $validated['cashier_id']))
            ->when(! empty($validated['payment_method']), fn ($q) => $q->where('payment_method', $validated['payment_method']));

        $orderCount = (int) (clone $baseQuery)->count();
        $revenue = (float) (clone $baseQuery)->sum('total');
        $discountTotal = (float) (clone $baseQuery)->sum('discount');
        $taxTotal = (float) (clone $baseQuery)->sum('tax');

        $hppTotal = (float) OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('status', 'paid')->whereBetween('created_at', [$from, $to]))
            ->selectRaw('COALESCE(SUM(hpp * qty), 0) as total_hpp')
            ->value('total_hpp');

        $grossProfit = $revenue - $hppTotal;
        $grossMarginPct = $revenue > 0 ? ($grossProfit / $revenue) * 100 : 0;
        $averageTicket = $orderCount > 0 ? $revenue / $orderCount : 0;

        $byPayment = (clone $baseQuery)
            ->selectRaw('payment_method, COUNT(*) as orders, SUM(total) as revenue')
            ->groupBy('payment_method')
            ->orderByDesc('revenue')
            ->get();

        $byChannel = (clone $baseQuery)
            ->selectRaw('channel, COUNT(*) as orders, SUM(total) as revenue')
            ->groupBy('channel')
            ->orderByDesc('revenue')
            ->get();

        $topProducts = OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('status', 'paid')->whereBetween('created_at', [$from, $to]))
            ->selectRaw('product_id, name_snapshot, SUM(qty) as qty_sold, SUM(subtotal) as revenue')
            ->groupBy('product_id', 'name_snapshot')
            ->orderByDesc('qty_sold')
            ->limit(10)
            ->get();

        $orders = (clone $baseQuery)
            ->with(['items', 'cashier', 'table'])
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $cashiers = User::query()
            ->whereIn('role', ['owner', 'kasir'])
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('owner.reports', compact(
            'tenant',
            'from',
            'to',
            'orderCount',
            'revenue',
            'discountTotal',
            'taxTotal',
            'hppTotal',
            'grossProfit',
            'grossMarginPct',
            'averageTicket',
            'byPayment',
            'byChannel',
            'topProducts',
            'orders',
            'cashiers'
        ));
    }

    public function voidOrder(Request $request, Order $order): RedirectResponse
    {
        // Security: only paid orders can be voided.
        if ($order->status !== 'paid') {
            return back()->with('error', 'Hanya transaksi berstatus lunas yang dapat di-void.');
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        // Security: re-authenticate the owner before a destructive action.
        $actor = $request->user();
        if (! $actor || ! $actor->hasRole('owner') || ! Hash::check($data['password'], $actor->password)) {
            return back()->with('error', 'Konfirmasi kata sandi owner gagal. Void dibatalkan.');
        }

        // Security: refuse voiding orders tied to an already-closed cash shift,
        // because that would silently corrupt the closed shift reconciliation.
        if ($order->shift_id) {
            $shiftOpen = Shift::query()
                ->whereKey($order->shift_id)
                ->where('status', 'open')
                ->exists();

            if (! $shiftOpen) {
                return back()->with('error', 'Transaksi milik shift yang sudah ditutup tidak dapat di-void. Lakukan koreksi melalui laporan shift.');
            }
        }

        try {
            $this->voidService->void($order, $actor, $data['reason']);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Transaksi {$order->order_number} berhasil di-void.");
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'pin' => ['required', 'digits:6'],
            'role' => ['required', 'in:kasir,barista'],
        ]);

        $tenant = $this->tenantContext->tenant();

        User::create([
            'tenant_id' => $tenant->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'pin_hash' => Hash::make($data['pin']),
            'role' => $data['role'],
            'is_active' => true,
        ]);

        return back()->with('success', "Staf {$data['name']} berhasil ditambahkan.");
    }

    public function destroyStaff(Request $request, User $staff): RedirectResponse
    {
        $tenant = $this->tenantContext->tenant();

        if ($staff->tenant_id !== $tenant->id || ! in_array($staff->role, ['kasir', 'barista'], true)) {
            abort(403, 'Akses ditolak.');
        }

        $staff->update(['is_active' => false]);

        return back()->with('success', "Akses staf {$staff->name} berhasil dinonaktifkan.");
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:50'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'takeaway_price' => ['nullable', 'numeric', 'min:0'],
            'hpp' => ['nullable', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        Product::create([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'sku' => $data['sku'] ?? 'SKU-'.strtoupper(Str::random(6)),
            'base_price' => $data['base_price'],
            'takeaway_price' => $data['takeaway_price'] ?? null,
            'hpp' => $data['hpp'] ?? 0,
            'image' => $imagePath,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        return back()->with('success', 'Produk berhasil ditambahkan.');
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:50'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'takeaway_price' => ['nullable', 'numeric', 'min:0'],
            'hpp' => ['nullable', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        $imagePath = $product->image;

        if ($request->hasFile('image')) {
            // Delete the old image if it exists and is not shared.
            if ($imagePath && \Illuminate\Support\Facades\Storage::disk('public')->exists($imagePath)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product->update([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'sku' => $data['sku'] ?? $product->sku,
            'base_price' => $data['base_price'],
            'takeaway_price' => $data['takeaway_price'] ?? null,
            'hpp' => $data['hpp'] ?? 0,
            'image' => $imagePath,
        ]);

        return back()->with('success', 'Produk berhasil diperbarui.');
    }

    public function syncRecipe(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'recipes' => ['required', 'array', 'min:1'],
            'recipes.*.ingredient_id' => ['required', 'exists:ingredients,id'],
            'recipes.*.qty' => ['required', 'numeric', 'min:0.001'],
        ]);

        DB::transaction(function () use ($data, $product) {
            Recipe::where('product_id', $product->id)->whereNull('variant_id')->delete();

            $totalHpp = 0.0;
            foreach ($data['recipes'] as $row) {
                $ingredient = Ingredient::findOrFail($row['ingredient_id']);
                $qty = (float) $row['qty'];

                Recipe::create([
                    'product_id' => $product->id,
                    'variant_id' => null,
                    'ingredient_id' => $ingredient->id,
                    'qty' => $qty,
                ]);

                $totalHpp += $qty * (float) $ingredient->cost_per_unit;
            }

            $product->update(['hpp' => round($totalHpp, 2)]);
        });

        return back()->with('success', "Resep & HPP {$product->name} berhasil diperbarui.");
    }

    public function adjustStock(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:purchase,adjustment,waste,in,out'],
            'qty_change' => ['required', 'numeric'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $ingredient, $request) {
            $rawQty = (float) $data['qty_change'];
            $movementType = match ($data['type']) {
                'purchase', 'in' => 'in',
                'waste', 'out' => 'out',
                default => 'adjustment',
            };

            $delta = $movementType === 'out' ? -abs($rawQty) : ($movementType === 'in' ? abs($rawQty) : $rawQty);

            $ingredient->increment('stock_qty', $delta);

            StockMovement::create([
                'ingredient_id' => $ingredient->id,
                'user_id' => $request->user()->id,
                'type' => $movementType,
                'qty' => abs($delta),
                'note' => $data['notes'] ?? null,
            ]);
        });

        return back()->with('success', "Stok {$ingredient->name} berhasil diperbarui.");
    }

    public function storeIngredient(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'unit' => ['required', 'string', 'max:30'],
            'stock_qty' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'cost_per_unit' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data, $request) {
            $ingredient = Ingredient::create([
                'name' => $data['name'],
                'unit' => $data['unit'],
                'stock_qty' => $data['stock_qty'],
                'min_stock' => $data['min_stock'],
                'cost_per_unit' => $data['cost_per_unit'],
            ]);

            if ((float) $data['stock_qty'] > 0) {
                StockMovement::create([
                    'ingredient_id' => $ingredient->id,
                    'user_id' => $request->user()->id,
                    'type' => 'in',
                    'qty' => (float) $data['stock_qty'],
                    'note' => 'Stok awal bahan baku baru',
                ]);
            }
        });

        return back()->with('success', 'Bahan baku baru berhasil ditambahkan.');
    }

    public function updateIngredient(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'unit' => ['required', 'string', 'max:30'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'cost_per_unit' => ['required', 'numeric', 'min:0'],
            'recalculate_hpp' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $ingredient, $request) {
            $ingredient->update([
                'name' => $data['name'],
                'unit' => $data['unit'],
                'min_stock' => $data['min_stock'],
                'cost_per_unit' => $data['cost_per_unit'],
            ]);

            if ($request->boolean('recalculate_hpp')) {
                $this->recalculateProductHppForIngredient($ingredient->id);
            }
        });

        $msg = $request->boolean('recalculate_hpp')
            ? "Bahan baku {$ingredient->name} diperbarui dan HPP menu terkait dihitung ulang."
            : "Detail bahan baku {$ingredient->name} berhasil diperbarui.";

        return back()->with('success', $msg);
    }

    public function recalculateHpp(): RedirectResponse
    {
        $updatedCount = DB::transaction(function () {
            $products = Product::with(['recipes.ingredient'])->get();
            $count = 0;

            foreach ($products as $product) {
                if ($product->recipes->isEmpty()) {
                    continue;
                }

                $totalHpp = $product->recipes->sum(function (Recipe $recipe) {
                    return (float) $recipe->qty * (float) ($recipe->ingredient?->cost_per_unit ?? 0);
                });

                $product->update(['hpp' => round((float) $totalHpp, 2)]);
                $count++;
            }

            return $count;
        });

        return back()->with('success', "Perhitungan ulang HPP selesai untuk {$updatedCount} produk berbasis resep.");
    }

    private function recalculateProductHppForIngredient(int $ingredientId): void
    {
        $productIds = Recipe::query()
            ->where('ingredient_id', $ingredientId)
            ->pluck('product_id')
            ->unique();

        if ($productIds->isEmpty()) {
            return;
        }

        $products = Product::with(['recipes.ingredient'])
            ->whereIn('id', $productIds)
            ->get();

        foreach ($products as $product) {
            $totalHpp = $product->recipes->sum(function (Recipe $recipe) {
                return (float) $recipe->qty * (float) ($recipe->ingredient?->cost_per_unit ?? 0);
            });

            $product->update(['hpp' => round((float) $totalHpp, 2)]);
        }
    }

    public function regenerateTableQr(Table $table): RedirectResponse
    {
        TableQrCode::updateOrCreate(
            ['table_id' => $table->id],
            [
                'token' => Str::random(64),
                'is_active' => true,
            ]
        );

        return back()->with('success', "Token QR Meja {$table->number} diperbarui.");
    }
}
