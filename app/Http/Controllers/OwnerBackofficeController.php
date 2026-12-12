<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\StockMovement;
use App\Models\Table;
use App\Models\TableQrCode;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OwnerBackofficeController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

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

        $products = Product::with(['category', 'recipes.ingredient'])->orderBy('name')->get();
        $categories = Category::orderBy('sort_order')->get();
        $ingredients = Ingredient::orderBy('name')->get();
        $tables = Table::with('qrCode')->orderBy('number')->get();

        return view('owner.dashboard', compact(
            'tenant',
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

    public function storeProduct(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:50'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'takeaway_price' => ['nullable', 'numeric', 'min:0'],
            'hpp' => ['nullable', 'numeric', 'min:0'],
        ]);

        Product::create([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'sku' => $data['sku'] ?? 'SKU-' . strtoupper(Str::random(6)),
            'base_price' => $data['base_price'],
            'takeaway_price' => $data['takeaway_price'] ?? null,
            'hpp' => $data['hpp'] ?? 0,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        return back()->with('success', 'Produk berhasil ditambahkan.');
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
