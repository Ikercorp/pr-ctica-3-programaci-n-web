<?php

namespace App\Requests;

use App\Framework\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'email'    => 'required|email',
            'password' => 'required'
        ];
    }

    public function messages()
    {
        return [
            'email.required' => 'El correo es necesario para iniciar sesión.',
            'password.required' => 'La contraseña no puede estar vacía.'
        ];
    }
}
