<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_is_deducted_only_once_on_sent(): void
    {
        $owner = User::forceCreate([
            'first_name' => 'Owner',
            'last_name' => 'User',
            'phone' => '0700000001',
            'password' => 'secret123',
            'role' => 'owner',
            'address' => 'Amman',
        ]);
        $borrower = User::forceCreate([
            'first_name' => 'Sam',
            'last_name' => 'User',
            'phone' => '0700000002',
            'password' => 'secret123',
            'role' => 'borrower',
            'address' => 'Amman',
        ]);
        $category = Category::forceCreate(['name_ar' => 'تصنيف', 'name_en' => 'Cat']);
        $book = Book::forceCreate([
            'category_id' => $category->id,
            'title' => 'Test',
            'author' => 'Author',
            'quantity' => 5,
            'price' => 10,
            'description' => 'Desc',
        ]);

        Sanctum::actingAs($borrower);
        $response = $this->postJson('/api/orders', [
            'address' => 'Amman',
            'payment_method' => 'cash',
            'items' => [['book_id' => $book->id, 'return_date' => now()->addDays(5)->toDateString()]],
        ]);
        $response->assertStatus(201);
        $orderId = $response->json('data.id');

        Sanctum::actingAs($owner);
        $this->patchJson("/api/owner/orders/{$orderId}/status", ['status' => 'sent'])->assertOk();
        $this->assertEquals(4, $book->fresh()->quantity);

        $this->patchJson("/api/owner/orders/{$orderId}/status", ['status' => 'sent'])->assertStatus(422);
        $this->assertEquals(4, $book->fresh()->quantity);
    }
}
