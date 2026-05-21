<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        return response()->json([
            'success' => true,
            'token' => 'test-token',
            'user' => [
                'id' => 1,
                'name' => 'Admin',
                'email' => $request->email,
            ]
        ]);
    }

    public function me(Request $request)
    {
        return response()->json([
            'id' => 1,
            'name' => 'Admin',
            'email' => 'admin@admin.com',
        ]);
    }

    public function logout(Request $request)
    {
        return response()->json([
            'success' => true
        ]);
    }
}