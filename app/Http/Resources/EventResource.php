<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class EventResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return [
            ...parent::toArray($request),
            'poster_url' => $this->poster_key
                    ? $disk->temporaryUrl($this->poster_key, now()->addMinutes(30))
                    : null,
        ];
    }
}
