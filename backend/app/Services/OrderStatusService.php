<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    public function changeStatus(Order $order, string $newStatus): Order
    {
        return DB::transaction(function () use ($order, $newStatus) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($order->id);

            $current = OrderStatus::from($order->status);
            $target = OrderStatus::from($newStatus);

            if ($current->next() !== $target) {
                throw ValidationException::withMessages([
                    'status' => 'Invalid status transition',
                ]);
            }

            if ($target === OrderStatus::Sent) {
                $needs = $order->items->groupBy('book_id')->map->count();

                $books = Book::whereIn('id', $needs->keys())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($needs as $bookId => $qty) {
                    if ($books[$bookId]->quantity < $qty) {
                        throw ValidationException::withMessages([
                            'status' => "Not enough quantity for book {$bookId}",
                        ]);
                    }
                }

                foreach ($needs as $bookId => $qty) {
                    $books[$bookId]->decrement('quantity', $qty);
                }

                $order->sent_at = now();
            }

            if ($target === OrderStatus::Received) {
                $order->received_at = now();
            }

            $order->status = $target->value;
            $order->save();

            return $order;
        });
    }
}
