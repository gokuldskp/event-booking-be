<?php

namespace App\Http\Controllers;

use App\Http\Responses\RegisterResponse;
use App\Http\Requests\RegisterRequest;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    
    public function register(RegisterRequest $request): RegisterResponse
    {
        return new RegisterResponse("Registered successfully");
    }

}
