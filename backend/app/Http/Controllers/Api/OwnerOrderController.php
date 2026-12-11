<?php

namespace App\Http\Controllers\Api;
// use App\Http\Controllers\Api\OwnerOrderController;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
// use App\Http\Controllers\Api\OwnerOrderController;


class OwnerOrderController extends Controller
{
    public function __construct(private OrderStatusService $service) {}

    public function index()
    {
        $orders = Order::with(['user', 'items.book'])->latest()->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'All orders',
            'data' => $orders->items(),
            'errors' => null,
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => 'required|in:preparing,sent,received',
        ]);

        $order = $this->service->changeStatus($order, $data['status']);

        return response()->json([
            'success' => true,
            'message' => 'Status updated',
            'data' => $order->load('items.book'),
            'errors' => null,
        ]);
    }

    public function updatePayment(Request $request, Order $order)
    {
        $data = $request->validate([
            'payment_status' => 'required|in:paid,unpaid',
        ]);

        $order->update(['payment_status' => $data['payment_status']]);

        return response()->json([
            'success' => true,
            'message' => 'Payment status updated',
            'data' => $order,
            'errors' => null,
        ]);
    }

    public function returnItem(OrderItem $item)
    {
        $item = DB::transaction(function () use ($item) {
            $item = OrderItem::with('order')->lockForUpdate()->findOrFail($item->id);

            if ($item->returned_at) {
                throw ValidationException::withMessages([
                    'item' => 'Item already returned',
                ]);
            }

            if ($item->order->status === 'preparing') {
                throw ValidationException::withMessages([
                    'item' => 'Order not sent yet',
                ]);
            }

            $item->update(['returned_at' => now()]);
            Book::where('id', $item->book_id)->increment('quantity');

            return $item;
        });

        return response()->json([
            'success' => true,
            'message' => 'Item returned',
            'data' => $item->fresh(),
            'errors' => null,
        ]);
    }
}
