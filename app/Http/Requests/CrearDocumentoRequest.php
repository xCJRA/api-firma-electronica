<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CrearDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titulo'                   => 'required|string|max:255',
            'archivo'                  => 'required|file|mimes:pdf|max:10240', // max 10MB
            'firmantes'                => 'required|array|min:1|max:5',
            'firmantes.*.nombre'       => 'required|string|max:255',
            'firmantes.*.email'        => 'required|email',
            'firmantes.*.rol'          => 'required|in:gerente,cliente',
            'firmantes.*.orden'        => 'required|integer|min:1|max:5',
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.required'              => 'El título del documento es obligatorio.',
            'archivo.required'             => 'Debes subir un archivo PDF.',
            'archivo.mimes'                => 'El archivo debe ser un PDF.',
            'archivo.max'                  => 'El archivo no puede superar 10MB.',
            'firmantes.required'           => 'Debes definir al menos un firmante.',
            'firmantes.*.nombre.required'  => 'El nombre del firmante es obligatorio.',
            'firmantes.*.email.required'   => 'El email del firmante es obligatorio.',
            'firmantes.*.email.email'      => 'El email del firmante no tiene un formato válido.',
            'firmantes.*.rol.required'     => 'El rol del firmante es obligatorio.',
            'firmantes.*.rol.in'           => 'El rol debe ser "gerente" o "cliente".',
            'firmantes.*.orden.required'   => 'El orden de firma es obligatorio.',
        ];
    }
}
