<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Override;

class RegisterResponse implements Responsable
{
    public function __construct(private string $message) {}

    #[Override]
    public function toResponse($request): JsonResponse
    {
        return response()
            ->json(['message' => $this->message], 201);
    }
}
