<?php

namespace App\Http\Requests;

use App\DTOs\Reports\GenerateFinancialReportDTO;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateFinancialReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'report_type' => ['required', 'string', Rule::in(['boleto', 'cartao', 'debito', 'delegacia', 'pix'])],
            'competence' => ['required', 'regex:/^(0[1-9]|1[0-2])\/\d{4}$/'],
            'validation_date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function toDTO(): GenerateFinancialReportDTO
    {
        $requestedBy = $this->user()?->getAuthIdentifier();

        return new GenerateFinancialReportDTO(
            reportType: $this->string('report_type')->toString(),
            competence: $this->string('competence')->toString(),
            validationDate: CarbonImmutable::createFromFormat('Y-m-d', $this->string('validation_date')->toString()),
            requestedBy: is_numeric($requestedBy) ? (int) $requestedBy : null,
        );
    }
}
