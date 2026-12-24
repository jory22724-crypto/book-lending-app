<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    private function dates(Request $request): array
    {
        $d = $request->validate([
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
        ]);

        return [$d['from'] . ' 00:00:00', $d['to'] . ' 23:59:59'];
    }

    public function books(Request $request)
    {
        [$from, $to] = $this->dates($request);

        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('books', 'books.id', '=', 'order_items.book_id')
            ->whereNotNull('orders.sent_at')
            ->whereBetween('orders.sent_at', [$from, $to])
            ->groupBy('books.id', 'books.title')
            ->select(
                'books.id as book_id',
                'books.title',
                DB::raw('COUNT(order_items.id) as borrowed_count'),
                DB::raw('SUM(order_items.price) as total_price')
            )
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Borrowed books report',
            'data' => [
                'books' => $rows,
                'total_borrowed' => $rows->sum('borrowed_count'),
            ],
            'errors' => null,
        ]);
    }

    public function orders(Request $request)
    {
        [$from, $to] = $this->dates($request);

        $orders = Order::with('user:id,first_name,last_name,phone')
            ->whereBetween('created_at', [$from, $to])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Orders report',
            'data' => [
                'orders' => $orders,
                'count' => $orders->count(),
                'total_price' => $orders->sum('total_price'),
            ],
            'errors' => null,
        ]);
    }
}
