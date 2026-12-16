<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'unique:users,email'],
            'password' => 'required',
            'name' => 'required',
            'role' => ['required', Rule::enum(Role::class)->except([Role::Admin])],
        ];
    }
}
