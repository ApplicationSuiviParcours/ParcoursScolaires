<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Le parent se connecte à l'application avec son numéro : il faut au moins 8 chiffres. */
class TelephoneDeConnexion implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (strlen(preg_replace('/\D+/', '', (string) $value)) < 8) {
            $fail("Le numéro doit compter au moins 8 chiffres : le parent s'en sert pour se connecter à l'application.");
        }
    }
}
