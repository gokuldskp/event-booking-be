<?php

declare(strict_types=1);

namespace App\Enums;

enum ReportStatus: string
{
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Failed = 'failed';
}
