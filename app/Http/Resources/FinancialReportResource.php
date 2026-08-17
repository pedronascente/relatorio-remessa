<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FinancialReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'report_type' => $this->report_type,
            'report_name' => $this->report_name,
            'competence' => $this->competence,
            'validation_date' => $this->validation_date?->toDateString(),
            'status' => $this->status?->value,
            'requested_by' => $this->requested_by,
            'requested_at' => $this->requested_at?->toISOString(),
            'started_at' => $this->started_at?->toISOString(),
            'finished_at' => $this->finished_at?->toISOString(),
            'file_name' => $this->file_name,
            'file_size' => $this->file_size,
            'total_records' => $this->total_records,
            'error_message' => $this->error_message,
            'parameters' => $this->parameters,
        ];
    }
}
