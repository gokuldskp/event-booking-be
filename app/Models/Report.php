<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable('event_id', 'status', 'file_path')]
class Report extends Model
{
    public function casts()
    {
        return [
            'status' => ReportStatus::class,
        ];
    }
}
