<?php

namespace App\Validation;

use Illuminate\Validation\Validator;

class Validateur extends Validator
{
    public function validateExists($attribute, $value, $parameters)
    {
        $verifier = $this->getPresenceVerifier();
        $verification = fn () => parent::validateExists($attribute, $value, $parameters);

        return $verifier instanceof PresenceParEtablissement
            ? $verifier->pendantExistence($verification)
            : $verification();
    }
}
