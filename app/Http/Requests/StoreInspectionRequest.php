<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * Pedido de revisión precompra desde la landing.
 *
 * El formulario pide lo mínimo para coordinar: quién, cómo contactarlo, qué
 * auto y dónde está. El resto (patente, enlace, dudas) sale en la
 * conversación de WhatsApp que se abre al enviar.
 */
class StoreInspectionRequest extends FormRequest
{
    /** Marcas de dos palabras, para no partirlas entre marca y modelo. */
    private const MARCAS_COMPUESTAS = [
        'land rover', 'mercedes benz', 'alfa romeo', 'great wall', 'aston martin', 'rolls royce',
    ];

    /**
     * "Mazda CX-5 2019" llega en un solo campo y se guarda separado en marca,
     * modelo y año: el panel y la revisión los usan por separado.
     */
    protected function prepareForValidation(): void
    {
        $texto = Str::squish((string) $this->input('auto'));
        $anio = null;

        if (preg_match('/\b(19[5-9]\d|20\d\d)\b/', $texto, $m)) {
            $anio = (int) $m[1];
            $texto = Str::squish(str_replace($m[1], '', $texto));
        }

        $palabras = $texto === '' ? [] : explode(' ', $texto);
        $largoMarca = in_array(Str::lower(implode(' ', array_slice($palabras, 0, 2))), self::MARCAS_COMPUESTAS, true) ? 2 : 1;

        $this->merge([
            't_brand' => implode(' ', array_slice($palabras, 0, $largoMarca)) ?: null,
            't_model' => implode(' ', array_slice($palabras, $largoMarca)) ?: null,
            't_year' => $anio,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'auto' => ['required', 'string', 'max:120'],
            't_brand' => ['nullable', 'string', 'max:60'],
            't_model' => ['nullable', 'string', 'max:60'],
            't_year' => ['nullable', 'integer', 'min:1950', 'max:'.(date('Y') + 1)],
            't_comuna' => ['required', 'string', 'max:80'],
            'website' => ['nullable', 'size:0'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'phone' => 'teléfono',
            'auto' => 'auto',
            't_comuna' => 'comuna',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'website.size' => 'No pudimos procesar el formulario.',
            'auto.required' => 'Cuéntanos qué auto es, por ejemplo Mazda CX-5 2019.',
            't_comuna.required' => 'Necesitamos saber dónde está el auto para coordinar la visita.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $digitos = preg_replace('/\D+/', '', (string) $this->input('phone'));

                if (strlen((string) $digitos) < 8 || strlen((string) $digitos) > 15) {
                    $validator->errors()->add(
                        'phone',
                        'Escribe un teléfono válido, por ejemplo +56 9 1234 5678.'
                    );
                }
            },
        ];
    }
}
