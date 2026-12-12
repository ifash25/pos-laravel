<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Member;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductChannel;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\Recipe;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Models\Table;
use App\Models\User;
use App\Support\OrderVoidService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly OrderVoidService $voidService,
    ) {}

    public function index(Request $request): View
    {
        $tenant = $this->tenantContext->tenant();
        $activeShift = Shift::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $products = Product::query()
            ->with(['category', 'variants' => fn ($q) => $q->where('is_active', true), 'channels' => fn ($q) => $q->where('is_active', true)])
            ->where('is_available', true)
            ->orderBy('name')
            ->get();

        $tables = Table::query()->where('is_active', true)->orderBy('number')->get();
        $members = Member::query()->orderBy('name')->get();
        $shiftOrders = $activeShift
            ? Order::query()
                ->with(['items', 'cashier', 'table'])
                ->where('shift_id', $activeShift->id)
                ->latest('created_at')
                ->get()
            : collect();

        return view('pos.index', compact('tenant', 'activeShift', 'categories', 'products', 'tables', 'members', 'shiftOrders'));
    }

    public function openShift(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:0'],
        ]);

        $existing = Shift::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->first();

        if ($existing) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Anda sudah memiliki shift aktif.', 'shift' => $existing], 422)
                : back()->with('error', 'Anda sudah memiliki shift yang masih terbuka.');
        }

        $shift = Shift::create([
            'user_id' => $request->user()->id,
            'opened_at' => now(),
            'opening_cash' => $data['opening_cash'],
            'status' => 'open',
        ]);

        return $request->expectsJson()
            ? response()->json(['message' => 'Shift berhasil dibuka.', 'shift' => $shift], 201)
            : back()->with('success', 'Shift kasir berhasil dibuka.');
    }

    public function closeShift(Request $request, Shift $shift): RedirectResponse|JsonResponse
    {
        if ($shift->status !== 'open') {
            return back()->with('error', 'Shift ini sudah ditutup.');
        }

        $data = $request->validate([
            'closing_cash' => ['required', 'numeric', 'min:0'],
        ]);

        $cashSales = (float) Order::query()
            ->where('shift_id', $shift->id)
            ->where('status', 'paid')
            ->where('payment_method', 'cash')
            ->sum('total');

        $expectedCash = (float) $shift->opening_cash + $cashSales;
        $closingCash = (float) $data['closing_cash'];

        $shift->update([
            'closed_at' => now(),
            'closing_cash' => $closingCash,
            'expected_cash' => $expectedCash,
            'difference' => $closingCash - $expectedCash,
            'status' => 'closed',
        ]);

        return $request->expectsJson()
            ? response()->json(['message' => 'Shift berhasil ditutup.', 'shift' => $shift])
            : back()->with('success', 'Shift kasir ditutup dan direkonsiliasi.');
    }

    public function voidOrder(Request $request, Order $order): JsonResponse
    {
        // Security: only paid orders can be voided.
        if ($order->status !== 'paid') {
            return response()->json(['message' => 'Hanya transaksi berstatus lunas yang dapat di-void.'], 422);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'owner_pin' => ['required', 'string', 'size:6'],
        ]);

        $actor = $request->user();

        // Security: kasir may only void orders from their own currently-open shift.
        // This prevents cross-cashier and cross-shift manipulation.
        $activeShift = Shift::query()
            ->where('user_id', $actor->id)
            ->where('status', 'open')
            ->first();

        if (! $activeShift) {
            return response()->json(['message' => 'Anda tidak memiliki shift aktif. Void ditolak.'], 403);
        }

        if ((int) $order->shift_id !== (int) $activeShift->id) {
            return response()->json(['message' => 'Transaksi ini bukan bagian dari shift aktif Anda. Void ditolak.'], 403);
        }

        // Security: a void must be authorized by an OWNER of the same tenant via
        // the 6-digit owner PIN. A cashier alone cannot void their own order.
        $authorizingOwner = User::query()
            ->where('tenant_id', $actor->tenant_id)
            ->where('role', 'owner')
            ->where('is_active', true)
            ->whereNotNull('pin_hash')
            ->get()
            ->first(fn (User $u) => Hash::check($data['owner_pin'], $u->pin_hash));

        if (! $authorizingOwner) {
            return response()->json(['message' => 'PIN owner tidak valid. Void dibatalkan.'], 403);
        }

        try {
            $this->voidService->void($order, $actor, $data['reason']);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => "Transaksi {$order->order_number} berhasil di-void.",
            'order_id' => $order->id,
        ]);
    }

    public function storeOrder(Request $request): JsonResponse
    {
        $tenant = $this->tenantContext->tenant();
        $activeShift = Shift::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->first();

        if (! $activeShift) {
            return response()->json(['message' => 'Buka shift kasir terlebih dahulu sebelum membuat transaksi.'], 422);
        }

        $data = $request->validate([
            'order_type' => ['required', 'in:dine_in,takeaway,online'],
            'channel' => ['nullable', 'in:dine_in,takeaway,gofood,grabfood,shopeefood,self_order'],
            'table_id' => ['nullable', 'exists:tables,id'],
            'member_id' => ['nullable', 'exists:members,id'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'promo_code' => ['nullable', 'string', 'max:150'],
            'payment_method' => ['required', 'in:cash,qris,debit,transfer'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'exists:product_variants,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $channel = $data['channel'] ?? match ($data['order_type']) {
            'online' => 'gofood',
            'takeaway' => 'takeaway',
            default => 'dine_in',
        };

        $order = DB::transaction(function () use ($data, $tenant, $activeShift, $channel, $request) {
            $subtotal = 0.0;
            $preparedItems = [];

            foreach ($data['items'] as $row) {
                $product = Product::with('category')->findOrFail($row['product_id']);
                $variant = ! empty($row['variant_id']) ? ProductVariant::findOrFail($row['variant_id']) : null;

                $unitPrice = (float) $product->base_price;
                if ($data['order_type'] === 'takeaway' && $product->takeaway_price !== null) {
                    $unitPrice = (float) $product->takeaway_price;
                } elseif ($data['order_type'] === 'online') {
                    $channelPrice = ProductChannel::query()
                        ->where('product_id', $product->id)
                        ->where('channel', $channel)
                        ->where('is_active', true)
                        ->value('price');
                    if ($channelPrice !== null) {
                        $unitPrice = (float) $channelPrice;
                    }
                }

                if ($variant) {
                    $unitPrice += (float) $variant->extra_price;
                }

                $qty = (int) $row['qty'];
                $lineSubtotal = $unitPrice * $qty;
                $subtotal += $lineSubtotal;

                $recipes = Recipe::query()
                    ->with('ingredient')
                    ->where('product_id', $product->id)
                    ->where(function ($q) use ($variant) {
                        $q->whereNull('variant_id');
                        if ($variant) {
                            $q->orWhere('variant_id', $variant->id);
                        }
                    })
                    ->get();

                $unitHpp = $recipes->sum(fn (Recipe $r) => (float) $r->qty * (float) ($r->ingredient?->cost_per_unit ?? 0));
                if ($unitHpp <= 0) {
                    $unitHpp = (float) $product->hpp;
                }

                $snapshotName = $product->name.($variant ? " ({$variant->name})" : '');
                $station = $product->category?->station ?? 'bar';

                $preparedItems[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'name_snapshot' => $snapshotName,
                    'qty' => $qty,
                    'price' => $unitPrice,
                    'hpp' => $unitHpp,
                    'subtotal' => $lineSubtotal,
                    'note' => $row['notes'] ?? null,
                    'station' => in_array($station, ['kitchen', 'bar', 'none'], true) ? $station : 'bar',
                    'recipes' => $recipes,
                ];
            }

            $discountAmount = 0.0;
            if (! empty($data['promo_code'])) {
                $promo = Promotion::query()
                    ->where('name', trim($data['promo_code']))
                    ->where('is_active', true)
                    ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                    ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
                    ->first();

                if ($promo && $subtotal >= (float) $promo->min_purchase) {
                    $discountAmount = $promo->type === 'percent'
                        ? $subtotal * ((float) $promo->value / 100)
                        : (float) $promo->value;
                }
            }

            $taxable = max(0.0, $subtotal - $discountAmount);
            $taxRate = (float) ($tenant->tax_rate ?? 0);
            $taxAmount = round($taxable * ($taxRate / 100), 2);
            $totalAmount = round($taxable + $taxAmount, 2);
            $paidAmount = (float) $data['paid_amount'];

            if ($paidAmount < $totalAmount) {
                abort(422, 'Nominal pembayaran kurang dari total tagihan.');
            }

            $table = ! empty($data['table_id']) ? Table::find($data['table_id']) : null;

            $order = Order::create([
                'order_number' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                'shift_id' => $activeShift->id,
                'member_id' => $data['member_id'] ?? null,
                'user_id' => $request->user()->id,
                'channel' => $channel,
                'table_number' => $table?->number,
                'table_id' => $table?->id,
                'subtotal' => $subtotal,
                'discount' => $discountAmount,
                'tax' => $taxAmount,
                'total' => $totalAmount,
                'payment_method' => $data['payment_method'],
                'paid_amount' => $paidAmount,
                'change_amount' => round($paidAmount - $totalAmount, 2),
                'status' => 'paid',
                'notes' => trim(($data['customer_name'] ? "Pelanggan: {$data['customer_name']}. " : '').($data['notes'] ?? '')) ?: null,
            ]);

            foreach ($preparedItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']->id,
                    'variant_id' => $item['variant']?->id,
                    'name_snapshot' => $item['name_snapshot'],
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'hpp' => $item['hpp'],
                    'subtotal' => $item['subtotal'],
                    'note' => $item['note'],
                    'station' => $item['station'],
                    'kds_status' => 'pending',
                ]);

                foreach ($item['recipes'] as $recipe) {
                    $deduct = (float) $recipe->qty * $item['qty'];
                    Ingredient::where('id', $recipe->ingredient_id)->decrement('stock_qty', $deduct);

                    StockMovement::create([
                        'ingredient_id' => $recipe->ingredient_id,
                        'user_id' => $request->user()->id,
                        'type' => 'out',
                        'qty' => $deduct,
                        'note' => "Penjualan {$order->order_number}",
                    ]);
                }
            }

            if (! empty($data['member_id'])) {
                $member = Member::find($data['member_id']);
                if ($member) {
                    $member->increment('total_spent', $totalAmount);
                    $member->increment('points', (int) floor($totalAmount / 10000));
                }
            }

            return $order->load(['items', 'cashier', 'table']);
        });

        return response()->json([
            'message' => 'Transaksi berhasil diproses.',
            'order' => $order,
        ], 201);
    }
}
