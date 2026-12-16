<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\ReportStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ReportResource extends JsonResource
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
            'file' => $this->status === ReportStatus::Completed
                ? $disk->temporaryUrl($this->file_path, now()->addMinutes(10))
                : null,
        ];
    }
}
