<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());
        return response()->json([
            'message' => 'Registered succesfully',
            'user' => $user
        ]);
    }

}
