<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data'    => $request->user(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'sometimes|required|string|max:100',
            'last_name'  => 'sometimes|required|string|max:100',
            'address'    => 'nullable|string|max:255',
            'password'   => 'sometimes|required|string|min:6',
        ]);

        $request->user()->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated',
            'data'    => $request->user()->fresh(),
        ]);
    }
}