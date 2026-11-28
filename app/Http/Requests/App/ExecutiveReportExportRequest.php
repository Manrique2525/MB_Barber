<?php

namespace App\Http\Requests\App;

use App\Support\Executive\ExecutiveReportDefinitions;
use Illuminate\Validation\Validator;

final class ExecutiveReportExportRequest extends ExecutiveReportRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $format = $this->stringQuery('format', 'csv');

        $this->merge([
            'format' => in_array($format, ExecutiveReportDefinitions::EXPORT_FORMATS, true)
                ? $format
                : 'csv',
        ]);
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'format' => ['required', 'in:'.implode(',', ExecutiveReportDefinitions::EXPORT_FORMATS)],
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

            $formats = ExecutiveReportDefinitions::exportFormats($report);

            if ($formats !== [] && ! in_array($format, $formats, true)) {
                $validator->errors()->add('format', 'El formato seleccionado no está disponible para este reporte.');
            }
        });
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'format.in' => 'El formato seleccionado no es válido.',
        ]);
    }
}
