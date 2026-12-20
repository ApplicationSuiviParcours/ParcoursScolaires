<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        // Supprimer un élément encore utilisé (paiements, cours…) : la base refuse, on l'explique.
        $this->renderable(function (QueryException $e, Request $request) {
            if (!$request->isMethod('DELETE') || !preg_match('/foreign key constraint/i', $e->getMessage())) {
                return null;
            }

            $message = 'Suppression impossible : cet élément est encore utilisé ailleurs (cours, tarifs, paiements…).';

            return $request->expectsJson() ? response()->json(['message' => $message], 409) : back()->with('error', $message);
        });
    }
}
