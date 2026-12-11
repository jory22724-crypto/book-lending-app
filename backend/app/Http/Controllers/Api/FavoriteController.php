<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $books = $request->user()
            ->favoriteBooks()
            ->with('category')
            ->latest('favorites.created_at')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data'    => $books,
        ]);
    }

    public function store(Request $request, Book $book)
    {
        $request->user()->favoriteBooks()->syncWithoutDetaching([$book->id]);

        return response()->json([
            'success' => true,
            'message' => 'Added to favorites',
            'data'    => null,
        ], 201);
    }

    public function destroy(Request $request, Book $book)
    {
        $request->user()->favoriteBooks()->detach($book->id);

        return response()->json([
            'success' => true,
            'message' => 'Removed from favorites',
            'data'    => null,
        ]);
    }
}