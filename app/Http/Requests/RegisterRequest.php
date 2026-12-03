<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom'       => 'required|string|max:100',
            'prenom'    => 'required|string|max:100',
            'telephone' => 'required|string|max:20',
            'email'     => 'required|email|unique:mongodb.users,email',
            'password'  => 'required|string|min:8|confirmed',
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required'       => 'Le nom est obligatoire',
            'prenom.required'    => 'Le prénom est obligatoire',
            'telephone.required' => 'Le numéro de téléphone est obligatoire',
            'email.required'     => 'L\'email est obligatoire',
            'email.email'        => 'L\'email n\'est pas valide',
            'email.unique'       => 'Cet email est déjà utilisé',
            'password.required'  => 'Le mot de passe est obligatoire',
            'password.min'       => 'Le mot de passe doit contenir au moins 8 caractères',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas',
        ];
    }
}