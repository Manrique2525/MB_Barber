<?php

return [
    'accepted' => 'El campo :attribute debe ser aceptado.',
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser una cadena de texto.',
    'email' => 'El campo :attribute debe ser una dirección de correo válida.',
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'max' => [
        'string' => 'El campo :attribute no debe ser mayor que :max caracteres.',
    ],
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'regex' => 'El formato del campo :attribute no es válido.',
    'unique' => 'El valor del campo :attribute ya ha sido tomado.',
    'exists' => 'El valor seleccionado en :attribute no es válido.',
    'sometimes' => 'El campo :attribute es opcional.',

    'attributes' => [
        'email' => 'correo electrónico',
        'password' => 'contraseña',
        'password_confirmation' => 'confirmación de contraseña',
        'name' => 'nombre',
        'slug' => 'identificador',
        'remember' => 'recordarme',
        'token' => 'token',
    ],
];
