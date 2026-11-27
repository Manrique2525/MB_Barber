<?php

namespace App\Http\Requests\App;

use App\Models\Barber;
use Illuminate\Foundation\Http\FormRequest;

class BarberServicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $barber = $this->barber();

        if ($this->route('barber') !== null && $barber === null) {
            abort(404);
        }

        return $this->user()->can('update', $barber);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'services' => ['present', 'array'],
            'services.*' => ['string', 'max:26', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'services.present' => 'La lista de servicios es obligatoria.',
            'services.array' => 'La lista de servicios no es válida.',
            'services.*.string' => 'Cada servicio debe identificarse por su identificador público.',
            'services.*.max' => 'El identificador público del servicio no es válido.',
            'services.*.distinct' => 'No se puede repetir un servicio.',
        ];
    }

    private function barber(): ?Barber
    {
        $value = $this->route('barber');

        if ($value instanceof Barber) {
            return $value;
        }

        return is_string($value)
            ? Barber::query()->where('public_id', $value)->first()
            : null;
    }
}
