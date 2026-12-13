<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function rules(): array {
        return [
            'email' => ['required', 'unique:users,email'],
            'password' => 'required',
            'name' => 'required',
            'role' => 'required'
        ];
    }
}
