<?php

namespace App\Actions\Fortify;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Get the validation rules used to validate passwords.
     *
     * @return array<int, Rule|array<mixed>|string>
     */
    protected function passwordRules(): array
    {
        // Politique imposée par la ROADMAP §4.3 : 12 caractères minimum,
        // majuscules/minuscules, chiffres, symboles et vérification de fuite.
        return [
            'required',
            'string',
            Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised(),
            'confirmed',
        ];
    }
}
