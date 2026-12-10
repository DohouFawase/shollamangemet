<?php

namespace App\Models\Domain\Reports\Models;

use Database\Factories\Domain\Reports\Models\ReportExportFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportExport extends Model
{
    /** @use HasFactory<ReportExportFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['school_id', 'user_id', 'report_type', 'format', 'filters', 'generated_at'];

    protected function casts(): array
    {
        return ['filters' => 'array', 'generated_at' => 'datetime'];
    }
}
