<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Mismas reglas que StoreProductoRequest, pero:
    // - 'sometimes': en PATCH/PUT se puede enviar solo lo que cambia
    // - unique ignora al propio producto (si no, chocaría consigo mismo)
    public function rules(): array
    {
        $id = $this->route('producto')?->id;

        return [
            'codigo' => ['sometimes', 'required', 'max:20', 'alpha_dash',
                Rule::unique('productos', 'codigo')->ignore($id)],
            'nombre' => ['sometimes', 'required', 'max:100'],
            'descripcion' => ['sometimes', 'required', 'max:500'],
            'precio' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:999999.99', 'decimal:0,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.required' => 'El código es obligatorio.',
            'codigo.max' => 'El código admite como máximo 20 caracteres.',
            'codigo.alpha_dash' => 'El código solo admite letras, números y guiones.',
            'codigo.unique' => 'Ya existe un producto con ese código.',
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre admite como máximo 100 caracteres.',
            'descripcion.required' => 'La descripción es obligatoria.',
            'descripcion.max' => 'La descripción admite como máximo 500 caracteres.',
            'precio.required' => 'El precio es obligatorio.',
            'precio.numeric' => 'El precio debe ser un número.',
            'precio.gt' => 'El precio debe ser mayor que cero.',
            'precio.max' => 'El precio no puede superar 999999.99.',
            'precio.decimal' => 'El precio admite como máximo 2 decimales.',
        ];
    }
}
