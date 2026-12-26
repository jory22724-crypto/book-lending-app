<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Support\Facades\Notification;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Book;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use App\Models\OrderItem;
use App\Services\OrderStatusService;




class OrderController extends Controller
{
    public function store(StoreOrderRequest $request)
    {
        $data = $request->validated();

        $order = DB::transaction(function () use ($data, $request) {
            $order = Order::create([
                'user_id' => $request->user()->id,
                'address' => $data['address'],
                'payment_method' => $data['payment_method'],
                'payment_reference' => $data['payment_reference'] ?? null,
            ]);

            $total = 0;

            foreach ($data['items'] as $i => $item) {
                $book = Book::findOrFail($item['book_id']);

                if ($book->quantity < 1) {
                    throw ValidationException::withMessages([
                        "items.$i.book_id" => 'Book out of stock',
                    ]);
                }

                $order->items()->create([
                    'book_id' => $book->id,
                    'price' => $book->price,
                    'return_date' => $item['return_date'],
                ]);

                $total += $book->price;
            }

            $order->update(['total_price' => $total]);

            return $order;
        });
        Notification::send(
            User::where('role', 'owner')->get(),
            new NewOrderNotification($order)
        );

        return response()->json([
            'success' => true,
            'message' => 'Order created',
            'data' => $order->fresh('items.book'),
            'errors' => null,
        ], 201);
    }
    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with('items.book')
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Orders list',
            'data' => $orders->items(),
            'errors' => null,
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Order details',
            'data' => $order->load('items.book'),
            'errors' => null,
        ]);
    }
    public function updateStatus(Request $request, Order $order, OrderStatusService $service)
    {
        if ($order->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        $data = $request->validate([
            'status' => 'required|in:received',
        ]);

        $order = $service->changeStatus($order, $data['status']);

        return response()->json([
            'success' => true,
            'message' => 'Status updated',
            'data' => $order->load('items.book'),
            'errors' => null,
        ]);
    }

    public function history(Request $request)
    {
        $items = OrderItem::with(['book', 'order'])
            ->whereHas('order', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                    ->whereIn('status', ['sent', 'received']);
            })
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Borrow history',
            'data' => $items->items(),
            'errors' => null,
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
            ],
        ]);
    }
}
