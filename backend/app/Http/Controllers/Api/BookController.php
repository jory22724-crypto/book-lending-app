<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::with('category');

        // المستعير يشوف الكتب المتوفرة فقط، والمالك يشوف الكل
        if ($request->user()->role !== 'owner') {
            $query->where('quantity', '>', 0);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('author', 'like', "%{$s}%")
                  ->orWhereHas('category', function ($c) use ($s) {
                      $c->where('name_ar', 'like', "%{$s}%")
                        ->orWhere('name_en', 'like', "%{$s}%");
                  });
            });
        }

        $books = $query->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data'    => $books->items(),
            'meta'    => [
                'current_page' => $books->currentPage(),
                'last_page'    => $books->lastPage(),
                'total'        => $books->total(),
            ],
        ]);
    }
public function show(Request $request, Book $book)
{
    if ($request->user()->role !== 'owner' && $book->quantity <= 0) {
        return response()->json([
            'success' => false,
            'message' => 'Not found',
            'data'    => null,
        ], 404);
    }

    return response()->json([
        'success' => true,
        'message' => 'OK',
        'data'    => $book->load('category'),
    ]);
}

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title'       => 'required|string|max:255',
            'author'      => 'required|string|max:255',
            'quantity'    => 'required|integer|min:0',
            'price'       => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $book = Book::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Book created',
            'data'    => $book->load('category'),
        ], 201);
    }

    public function update(Request $request, Book $book)
    {
        $data = $request->validate([
            'category_id' => 'sometimes|required|exists:categories,id',
            'title'       => 'sometimes|required|string|max:255',
            'author'      => 'sometimes|required|string|max:255',
            'quantity'    => 'sometimes|required|integer|min:0',
            'price'       => 'sometimes|required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $book->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Book updated',
            'data'    => $book->load('category'),
        ]);
    }
}