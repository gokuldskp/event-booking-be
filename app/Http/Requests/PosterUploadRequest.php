<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PosterUploadRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'file' => 'required|file|mimes:png,jpg|max:10240',
        ];
    }
}
