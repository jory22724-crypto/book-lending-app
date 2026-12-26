<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('role', 'borrower')->first();
        $books = Book::take(2)->get();

        if (! $user || $books->isEmpty()) {
            return;
        }

        $order = Order::create([
            'user_id' => $user->id,
            'address' => 'Amman',
            'payment_method' => 'cash',
            'total_price' => $books->sum('price'),
        ]);

        foreach ($books as $i => $book) {
            $order->items()->create([
                'book_id' => $book->id,
                'price' => $book->price,
                'return_date' => now()->addDays(7 + $i * 3)->toDateString(),
            ]);
        }
    }
}
