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
     * Administration : 3 essais manqués, puis 5 minutes de blocage.
     * Enseignants : 5 essais manqués, puis 1 minute de blocage.
     */
    public function maxAttempts(): int
    {
        return $this->pourAdministration() ? 3 : 5;
    }

    public function decayMinutes(): int
    {
        return $this->pourAdministration() ? 5 : 1;
    }

    protected function sendLockoutResponse(Request $request)
    {
        $secondes = $this->limiter()->availableIn($this->throttleKey($request));
        $attente = $secondes > 60 ? ceil($secondes / 60) . ' minutes' : $secondes . ' secondes';

        throw \Illuminate\Validation\ValidationException::withMessages([
            $this->username() => ["Trop d'essais manqués. Réessayez dans $attente."],
        ])->status(429);
    }

    private function pourAdministration(): bool
    {
        return request()->input('role') === 'administrateur';
    }

    /**
     * Champ utilisé pour compter les tentatives de connexion.
     */
    public function username(): string
    {
        return 'credential';
    }

    /**
     * /login mène à la connexion enseignant. L'administration n'est annoncée nulle part :
     * elle se trouve à /admin/login. Les erreurs éventuelles suivent la redirection.
     */
    public function showLoginForm()
    {
        session()->reflash();

        return redirect()->route('login.enseignant');
    }

    public function login(Request $request, ConnexionService $connexion)
    {
        $estAdmin = $request->input('role') === 'administrateur';
        // Sur le site, administrateurs et enseignants se connectent avec leur adresse e-mail
        $parEmail = in_array($request->input('role'), ['administrateur', 'enseignant'], true);

        $request->validate([
            'credential' => $parEmail ? 'required|email' : 'required|string',
            'password' => 'required|string',
        ], [
            'credential.required' => $parEmail ? 'L\'adresse e-mail est requise.' : 'Le matricule est requis.',
            'credential.email' => 'Veuillez entrer une adresse email valide.',
            'password.required' => 'Le mot de passe est requis.',
        ]);

        // Tentatives comptées par identifiant et par adresse IP (voir maxAttempts et decayMinutes)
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

            return $this->echec($request, match (true) {
                $estAdmin => 'Les identifiants fournis ne correspondent pas à nos enregistrements.',
                $parEmail => 'Adresse e-mail ou mot de passe incorrect.',
                default => 'Matricule ou mot de passe incorrect.',
            });
        }

        if (!$user->is_active) {
            return $this->echec($request, 'Votre compte a été désactivé. Veuillez contacter l\'administration.');
        }

        if ($user->etablissementDesactive()) {
            return $this->echec($request, User::MESSAGE_ETABLISSEMENT_DESACTIVE);
        }

        // Sur le site, l'enseignant utilise son adresse e-mail ; le matricule reste pour l'application mobile.
        if (! $parEmail && $user->hasRole('enseignant')) {
            $this->incrementLoginAttempts($request);

            return $this->echec($request, 'Sur le site, connectez-vous avec votre adresse e-mail.');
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
