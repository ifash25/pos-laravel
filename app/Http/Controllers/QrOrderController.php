<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TableQrCode;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class QrOrderController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function show(string $token): View
    {
        $qr = TableQrCode::query()
            ->with('table')
            ->where('token', $token)
            ->where('is_active', true)
            ->firstOrFail();

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $products = Product::query()
            ->with(['variants' => fn ($q) => $q->where('is_active', true)])
            ->where('is_available', true)
            ->where('is_sold_out', false)
            ->orderBy('name')
            ->get();

        return view('qr.menu', [
            'tenant' => $this->tenantContext->tenant(),
            'table' => $qr->table,
            'qr' => $qr,
            'categories' => $categories,
            'products' => $products,
        ]);
    }

    public function store(Request $request, string $token): JsonResponse
    {
        $tenant = $this->tenantContext->tenant();
        $qr = TableQrCode::query()
            ->with('table')
            ->where('token', $token)
            ->where('is_active', true)
            ->firstOrFail();

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'exists:product_variants,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $order = DB::transaction(function () use ($data, $tenant, $qr) {
            $subtotal = 0.0;
            $prepared = [];

            foreach ($data['items'] as $row) {
                $product = Product::with('category')->where('is_available', true)->where('is_sold_out', false)->findOrFail($row['product_id']);
                $variant = ! empty($row['variant_id']) ? ProductVariant::where('is_active', true)->findOrFail($row['variant_id']) : null;

                $unitPrice = (float) $product->base_price + ($variant ? (float) $variant->extra_price : 0.0);
                $qty = (int) $row['qty'];
                $lineSubtotal = $unitPrice * $qty;
                $subtotal += $lineSubtotal;

                $station = $product->category?->station ?? 'bar';

                $prepared[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'name_snapshot' => $product->name . ($variant ? " ({$variant->name})" : ''),
                    'qty' => $qty,
                    'price' => $unitPrice,
                    'hpp' => (float) $product->hpp,
                    'subtotal' => $lineSubtotal,
                    'note' => $row['notes'] ?? null,
                    'station' => in_array($station, ['kitchen', 'bar', 'none'], true) ? $station : 'bar',
                ];
            }

            $taxRate = (float) ($tenant->tax_rate ?? 0);
            $taxAmount = round($subtotal * ($taxRate / 100), 2);
            $totalAmount = round($subtotal + $taxAmount, 2);

            $order = Order::create([
                'order_number' => 'QR-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                'channel' => 'self_order',
                'table_number' => $qr->table?->number,
                'table_id' => $qr->table_id,
                'subtotal' => $subtotal,
                'discount' => 0,
                'tax' => $taxAmount,
                'total' => $totalAmount,
                'payment_method' => 'qris',
                'paid_amount' => 0,
                'change_amount' => 0,
                'status' => 'pending',
                'notes' => trim("Pelanggan: {$data['customer_name']}. " . ($data['notes'] ?? '')),
            ]);

            foreach ($prepared as $item) {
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
            }

            return $order->load('items');
        });

        return response()->json([
            'message' => 'Pesanan QR meja berhasil dikirim ke kasir & dapur.',
            'order' => $order,
        ], 201);
    }
}
