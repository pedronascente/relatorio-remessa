<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialReportHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'report_type',
        'report_name',
        'competence',
        'validation_date',
        'status',
        'requested_by',
        'requested_at',
        'started_at',
        'finished_at',
        'file_name',
        'file_path',
        'file_size',
        'total_records',
        'error_message',
        'parameters',
    ];

    protected $casts = [
        'validation_date' => 'date',
        'requested_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'status' => ReportStatus::class,
        'parameters' => 'array',
        'file_size' => 'integer',
        'total_records' => 'integer',
    ];
}
