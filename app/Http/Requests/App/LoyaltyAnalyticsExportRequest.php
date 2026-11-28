<?php

namespace App\Http\Requests\App;

use App\Support\Loyalty\LoyaltyAnalyticsDefinitions;
use Illuminate\Validation\Validator;

final class LoyaltyAnalyticsExportRequest extends LoyaltyAnalyticsRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'report' => $this->stringQuery('report', 'summary'),
            'format' => $this->stringQuery('format', 'csv'),
        ]);
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'report' => ['required', 'in:'.implode(',', LoyaltyAnalyticsDefinitions::exportReportValues())],
            'format' => ['required', 'in:'.implode(',', LoyaltyAnalyticsDefinitions::EXPORT_FORMATS)],
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        parent::withValidator($validator);

        $validator->after(function (Validator $validator): void {
            $report = (string) $this->input('report');
            $format = (string) $this->input('format');

            if ($report === 'all' && $format !== 'xlsx') {
                $validator->errors()->add('format', 'El reporte completo solo está disponible en Excel.');
            }
        });
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'report.in' => 'El reporte seleccionado no es válido.',
            'format.in' => 'El formato seleccionado no es válido.',
        ]);
    }
}
