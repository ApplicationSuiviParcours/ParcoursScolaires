<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Http\Controllers\Controller;
use App\Services\ConnexionService;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = '/dashboard';

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('throttle:60,1')->only('login');
    }

    /**
     * Champ utilisé pour compter les tentatives de connexion.
     */
    public function username(): string
    {
        return 'credential';
    }

    public function login(Request $request, ConnexionService $connexion)
    {
        $estAdmin = $request->input('role') === 'administrateur';

        $request->validate([
            'credential' => $estAdmin ? 'required|email' : 'required|string',
            'password' => 'required|string',
        ], [
            'credential.required' => $estAdmin ? 'L\'adresse email est requise.' : 'Le matricule est requis.',
            'credential.email' => 'Veuillez entrer une adresse email valide.',
            'password.required' => 'Le mot de passe est requis.',
        ]);

        // 5 tentatives par identifiant et par adresse IP, puis blocage d'une minute
        if ($this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);
            $this->sendLockoutResponse($request);
        }

        $user = $connexion->verifier(
            $request->input('role'),
            trim($request->credential),
            $request->password
        );

        // Même message dans tous les cas : ne pas révéler si un matricule existe.
        if (!$user) {
            $this->incrementLoginAttempts($request);

            return $this->echec($request, $estAdmin
                ? 'Les identifiants fournis ne correspondent pas à nos enregistrements.'
                : 'Matricule ou mot de passe incorrect.');
        }

        if (!$user->is_active) {
            return $this->echec($request, 'Votre compte a été désactivé. Veuillez contacter l\'administration.');
        }

        if ($user->etablissementDesactive()) {
            return $this->echec($request, User::MESSAGE_ETABLISSEMENT_DESACTIVE);
        }

        // Le site est réservé au personnel ; l'élève et le parent se connectent dans l'application mobile.
        if ($user->reserveAuMobile()) {
            $this->clearLoginAttempts($request);

            return $this->echec($request, \App\Http\Middleware\ReserverWebAuPersonnel::MESSAGE);
        }

        $this->clearLoginAttempts($request);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        return redirect()->intended($this->redirectPath());
    }

    private function echec(Request $request, string $message)
    {
        $reponse = back()
            ->withErrors(['credential' => $message])
            ->withInput($request->except('password'));

        return $request->input('role') === 'administrateur'
            ? $reponse->with('login_type', 'admin')
            : $reponse;
    }
}
