<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KdsController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function index(Request $request): View|JsonResponse
    {
        $station = $request->query('station');

        $orders = Order::query()
            ->with(['table', 'items' => function ($query) use ($station) {
                $query->whereIn('kds_status', ['pending', 'cooking', 'done'])
                    ->when($station, fn ($q) => $q->where('station', $station));
            }])
            ->whereIn('status', ['paid', 'pending'])
            ->whereHas('items', function ($query) use ($station) {
                $query->whereIn('kds_status', ['pending', 'cooking'])
                    ->when($station, fn ($q) => $q->where('station', $station));
            })
            ->orderBy('created_at')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['orders' => $orders]);
        }

        return view('kds.index', [
            'tenant' => $this->tenantContext->tenant(),
            'orders' => $orders,
            'station' => $station,
        ]);
    }

    public function updateItemStatus(Request $request, OrderItem $orderItem): JsonResponse
    {
        $data = $request->validate([
            'kds_status' => ['required', 'in:pending,cooking,done,served'],
        ]);

        $orderItem->update([
            'kds_status' => $data['kds_status'],
            'kds_updated_at' => now(),
        ]);

        $order = $orderItem->order()->with('items')->first();

        return response()->json([
            'message' => 'Status KDS diperbarui.',
            'item' => $orderItem,
            'order_status' => $order?->status,
        ]);
    }
}
