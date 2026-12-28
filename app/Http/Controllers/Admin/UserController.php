<?php

namespace App\Http\Controllers\Admin;

use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TableauExport;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\ParentEleve;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * Affiche la liste des utilisateurs
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $roleFilter = $request->get('role');
        $statusFilter = $request->get('status');

        $query = User::with(['roles', 'enseignant', 'eleve', 'parentEleve']);

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($roleFilter) {
            $query->role($roleFilter);
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $users = $query->orderBy('name')->paginate(\App\Support\Pagination::parPage())->withQueryString();

        // Statistiques
        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->count();
        $inactiveUsers = User::where('is_active', false)->count();

        // Statistiques par rôle
        $adminUsers = User::role('administrateur')->count();
        $enseignantUsers = User::role('enseignant')->count();
        $eleveUsers = User::role('eleve')->count();
        $parentUsers = User::role('parent')->count();

        $stats = [
            'with_photo' => User::whereNotNull('photo')->count(),
            'without_photo' => User::whereNull('photo')->count(),
            'never_logged_in' => User::whereNull('last_login_at')->count(),
            'verified_emails' => User::whereNotNull('email_verified_at')->count(),
            'unverified_emails' => User::whereNull('email_verified_at')->count(),
            'recently_joined' => User::where('created_at', '>=', now()->subDays(7))->count(),
        ];

        // Liste des rôles pour le filtre
        $roles = Role::query()->where('name', '!=', 'super_admin')->get();

        return view('admin.users.index', compact(
            'users',
            'search',
            'roleFilter',
            'statusFilter',
            'totalUsers',
            'activeUsers',
            'inactiveUsers',
            'adminUsers',
            'enseignantUsers',
            'eleveUsers',
            'parentUsers',
            'roles',
            'stats'
        ));
    }

    /**
     * Affiche le formulaire de création d'un utilisateur
     */
    public function create()
    {
        $roles = Role::query()->where('name', '!=', 'super_admin')->get();
        $user = new User(['is_active' => true]);
        $userRoles = [];

        return view('admin.users.formulaire', compact('user', 'roles', 'userRoles'));
    }

    /**
     * Enregistre un nouvel utilisateur
     */
    public function store(Request $request)
    {
        // Les fiches élève et enseignant exigent une date de naissance ; toutes les fiches, un genre
        $nomsRoles = Role::query()->whereIn('id', (array) $request->input('roles', []))->pluck('name')->all();
        $fiche = array_intersect($nomsRoles, ['eleve', 'enseignant', 'parent']) !== [];
        $naissance = array_intersect($nomsRoles, ['eleve', 'enseignant']) !== [];

            $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
                'roles' => ['required', 'array', 'min:1'],
                'roles.*' => ['exists:roles,id,name,!super_admin'],
                'is_active' => ['sometimes', 'boolean'],
                'email_verified' => ['sometimes', 'boolean'],
                'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
                
                // Champs optionnels pour les profils
                'date_naissance' => [$naissance ? 'required' : 'nullable', 'date', 'before:today'],
                'lieu_naissance' => ['nullable', 'string', 'max:255'],
                'genre' => [$fiche ? 'required' : 'nullable', 'in:m,f'],
                'telephone' => ['nullable', 'regex:/^[0-9\s\+\-]{6,20}$/'],
                'adresse' => ['nullable', 'string', 'max:500'],
                'specialite' => ['nullable', 'string', 'max:255'],
                'profession' => ['nullable', 'string', 'max:255'],
            ]);

        try {
            // Génération automatique d'un mot de passe sécurisé (jamais visible par l'admin)
            $plainPassword = User::genererMotDePasseProvisoire();

            $data = [
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($plainPassword),
                'is_active' => $request->boolean('is_active', true),
                'email_verified_at' => $request->boolean('email_verified') ? now() : null,
            ];

            // Déterminer le rôle principal pour la colonne 'role' (fallback BD)
            if ($request->has('roles') && is_array($request->roles) && count($request->roles) > 0) {
                // On prend le premier rôle sélectionné et on récupère son nom
                $roleNameForDb = Role::query()->where('id', $request->roles[0])->value('name');
                if ($roleNameForDb) {
                    $data['role'] = $roleNameForDb;
                }
            }

            if ($request->hasFile('photo')) {
                $path = $request->file('photo')->store('users/photos', 'public');
                $data['photo'] = $path;
            }

            // Créer l'utilisateur
            $user = User::create($data);

            if (!$user) {
                throw new \Exception("Échec de la création de l'utilisateur");
            }

            Log::info('Utilisateur créé avec ID: ' . $user->id);

            // Assigner les rôles
            $roleIds = $request->roles;
            $user->roles()->sync($roleIds);
            
            // Récupérer les noms des rôles pour faciliter les vérifications
            $roleNames = Role::query()->whereIn('id', $roleIds)->pluck('name')->toArray();
            
            app(\App\Services\Journal::class)->roles($user, [], $roleNames);

            // ✅ CRÉATION AUTOMATIQUE DES PROFILS SELON LES RÔLES
            $this->createProfilesForUser($user, $roleNames, $request);
            $user->refresh()->signalerMotDePasseProvisoire($plainPassword);

            return redirect()
                ->route('admin.users.show', $user)
                ->with('success', 'Utilisateur créé avec succès.');

        } catch (\Exception $e) {
            Log::error('Erreur création utilisateur: ' . $e->getMessage());
            return redirect()
                ->back()
                ->with('error', 'Erreur: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Crée les profils pour l'utilisateur en fonction de ses rôles
     */
    private function createProfilesForUser($user, $roleNames, $request)
    {
        $nameParts = explode(' ', $user->name, 2);
        $prenom = $nameParts[0];
        $nom = $nameParts[1] ?? $nameParts[0];

        // Créer le profil élève si nécessaire
        if (in_array('eleve', $roleNames)) {
            $this->createEleveProfile($user, $nom, $prenom, $request);
        }

        // Créer le profil enseignant si nécessaire
        if (in_array('enseignant', $roleNames)) {
            $this->createEnseignantProfile($user, $nom, $prenom, $request);
        }

        // Créer le profil parent si nécessaire
        if (in_array('parent', $roleNames)) {
            $this->createParentProfile($user, $nom, $prenom, $request);
        }
    }

    /**
     * Créer le profil élève
     */
    private function createEleveProfile($user, $nom, $prenom, $request)
    {
        try {
            // Vérifier si un profil existe déjà
            if ($user->eleve()->exists()) {
                Log::warning('Un profil élève existe déjà pour l\'utilisateur ' . $user->id);
                return $user->eleve;
            }

            // Générer un matricule
            $matricule = Eleve::genererMatricule($nom);
            
            // Créer l'élève
            $eleve = Eleve::create([
                'user_id' => $user->id,
                'nom' => $nom,
                'prenom' => $prenom,
                'matricule' => $matricule,
                'email' => $user->email,
                'statut' => $user->is_active,
                'date_naissance' => $request->date_naissance,
                'lieu_naissance' => $request->lieu_naissance ?? '',
                'genre' => $request->genre ?? 'm',
                'adresse' => $request->adresse ?? '',
                'telephone' => $request->telephone ?? '',
                'date_inscription' => now(),
            ]);
            
            Log::info('Profil élève créé pour l\'utilisateur ' . $user->id . ' avec ID: ' . $eleve->id);
            
            return $eleve;
            
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création du profil élève: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Créer le profil enseignant
     */
    private function createEnseignantProfile($user, $nom, $prenom, $request)
    {
        try {
            // Vérifier si un profil existe déjà
            if ($user->enseignant()->exists()) {
                Log::warning('Un profil enseignant existe déjà pour l\'utilisateur ' . $user->id);
                return $user->enseignant;
            }

            // Générer un matricule enseignant
            $matricule = Enseignant::genererMatricule($nom);
            
            $enseignant = Enseignant::create([
                'user_id' => $user->id,
                'nom' => $nom,
                'prenom' => $prenom,
                'matricule' => $matricule,
                'email' => $user->email,
                'statut' => $user->is_active,
                'specialite' => $request->specialite ?? '',
                'telephone' => $request->telephone ?? '',
                'date_naissance' => $request->date_naissance,
                'lieu_naissance' => $request->lieu_naissance ?? '',
                'genre' => $request->genre ?? 'm',
                'adresse' => $request->adresse ?? '',
            ]);
            
            Log::info('Profil enseignant créé pour l\'utilisateur ' . $user->id . ' avec ID: ' . $enseignant->id);
            
            return $enseignant;
            
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création du profil enseignant: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Créer le profil parent
     */
    private function createParentProfile($user, $nom, $prenom, $request)
    {
        try {
            // Vérifier si un profil existe déjà
            if ($user->parentEleve()->exists()) {
                Log::warning('Un profil parent existe déjà pour l\'utilisateur ' . $user->id);
                return $user->parentEleve;
            }

            $parent = ParentEleve::create([
                'user_id' => $user->id,
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $user->email,
                'telephone' => $request->telephone ?? '',
                'adresse' => $request->adresse ?? '',
                'profession' => $request->profession ?? '',
            ]);
            
            Log::info('Profil parent créé pour l\'utilisateur ' . $user->id . ' avec ID: ' . $parent->id);
            
            return $parent;
            
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création du profil parent: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Affiche les détails d'un utilisateur
     */
    public function show(User $user)
    {
        $user->load([
            'roles',
            'enseignant',
            'eleve',
            'parentEleve',
            'notifications'
        ]);

        $unreadNotificationsCount = $user->unreadNotifications()->count();

        $dernierAdmin = $this->dernierAdministrateur($user);

        return view('admin.users.show', compact('user', 'unreadNotificationsCount', 'dernierAdmin'));
    }

    /**
     * Affiche le formulaire d'édition d'un utilisateur
     */
    public function edit(User $user)
    {
        $roles = Role::query()->where('name', '!=', 'super_admin')->get();
        $userRoles = $user->roles->pluck('id')->toArray();

        // ✅ Optionnel mais utile
        $hasEnseignant = $user->enseignant()->exists();
        $hasEleve = $user->eleve()->exists();
        $hasParent = $user->parentEleve()->exists();

        $dernierAdmin = $this->dernierAdministrateur($user);

        return view('admin.users.formulaire', compact(
            'user',
            'roles',
            'userRoles',
            'dernierAdmin',
            'hasEnseignant',
            'hasEleve',
            'hasParent'
        ));
    }

    /**
     * Met à jour un utilisateur
     */
    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            // 'password' validation removed as admins can no longer modify passwords
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['exists:roles,id,name,!super_admin'],
            'is_active' => ['sometimes', 'boolean'],
            'email_verified' => ['sometimes', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'remove_photo' => ['sometimes', 'boolean'],
        ]);

        // L'école garde toujours un administrateur actif
        if ($this->dernierAdministrateur($user)) {
            $adminId = Role::query()->where('name', 'administrateur')->value('id');
            if (!in_array($adminId, array_map('intval', $request->roles)) || !$request->boolean('is_active', true)) {
                return back()->withInput()->withErrors(['roles' => 'C\'est le dernier administrateur actif de l\'école : il garde son rôle et reste actif.']);
            }
        }

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'is_active' => $request->boolean('is_active', true),
        ];

        if ($request->boolean('email_verified')) {
            $data['email_verified_at'] = $user->email_verified_at ?? now();
        } else {
            $data['email_verified_at'] = null;
        }

        // Déterminer le rôle principal pour la colonne 'role' (fallback BD)
        if ($request->has('roles') && is_array($request->roles) && count($request->roles) > 0) {
            $roleNameForDb = Role::where('id', $request->roles[0])->value('name');
            if ($roleNameForDb) {
                $data['role'] = $roleNameForDb;
            }
        }

        // Password updating logic removed
        if ($request->boolean('remove_photo') && $user->photo) {
            Storage::disk('public')->delete($user->photo);
            $data['photo'] = null;
        }

        if ($request->hasFile('photo')) {
            if ($user->photo) {
                Storage::disk('public')->delete($user->photo);
            }
            $path = $request->file('photo')->store('users/photos', 'public');
            $data['photo'] = $path;
        }

        $user->update($data);
        
        // Récupérer les anciens rôles avant synchronisation
        $oldRoles = $user->roles->pluck('name')->toArray();
        
        // Synchroniser les rôles
        $user->roles()->sync($request->roles);
        
        // Récupérer les nouveaux rôles
        $newRoles = Role::query()->whereIn('id', $request->roles)->pluck('name')->toArray();
        
        app(\App\Services\Journal::class)->roles($user, $oldRoles, $newRoles);

        // Vérifier si des profils doivent être créés pour les nouveaux rôles
        $this->syncProfilesForUser($user, $oldRoles, $newRoles, $request);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Utilisateur mis à jour avec succès.');
    }

    /**
     * Synchronise les profils en fonction des changements de rôles
     */
    private function syncProfilesForUser($user, $oldRoles, $newRoles, $request)
    {
        $nameParts = explode(' ', $user->name, 2);
        $prenom = $nameParts[0];
        $nom = $nameParts[1] ?? $nameParts[0];

        // Rôles à ajouter (présents dans newRoles mais pas dans oldRoles)
        $rolesToAdd = array_diff($newRoles, $oldRoles);
        
        foreach ($rolesToAdd as $role) {
            switch ($role) {
                case 'eleve':
                    $this->createEleveProfile($user, $nom, $prenom, $request);
                    break;
                case 'enseignant':
                    $this->createEnseignantProfile($user, $nom, $prenom, $request);
                    break;
                case 'parent':
                    $this->createParentProfile($user, $nom, $prenom, $request);
                    break;
            }
        }
        
        // Note: On ne supprime pas automatiquement les profils quand on retire un rôle
        // car on veut garder l'historique. C'est une décision métier à prendre.
    }

    /**
     * Supprime un utilisateur
     */
    public function destroy(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }
        if ($this->dernierAdministrateur($user)) {
            return back()->with('error', 'C\'est le dernier administrateur actif de l\'école : il ne peut pas être supprimé.');
        }

        try {
            // Supprimer la photo si elle existe
            if ($user->photo) {
                Storage::disk('public')->delete($user->photo);
            }
            
            // Supprimer les profils associés (optionnel - dépend de votre logique métier)
            if ($user->eleve) {
                $user->eleve->delete();
                Log::info('Profil élève supprimé pour l\'utilisateur ' . $user->id);
            }
            
            if ($user->enseignant) {
                $user->enseignant->delete();
                Log::info('Profil enseignant supprimé pour l\'utilisateur ' . $user->id);
            }
            
            if ($user->parentEleve) {
                $user->parentEleve->delete();
                Log::info('Profil parent supprimé pour l\'utilisateur ' . $user->id);
            }
            
            $user->delete();
            
            return redirect()
                ->route('admin.users.index')
                ->with('success', 'Utilisateur et profils associés supprimés avec succès.');
                
        } catch (\Exception $e) {
            Log::error('Erreur suppression utilisateur: ' . $e->getMessage());
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Une erreur est survenue lors de la suppression.');
        }
    }

    /**
     * Télécharge la photo d'un utilisateur
     */
    public function downloadPhoto(User $user)
    {
        if (!$user->photo || !Storage::disk('public')->exists($user->photo)) {
            return back()->with('error', 'Aucune photo à télécharger.');
        }

        return Storage::disk('public')->download(
            $user->photo,
            Str::slug($user->name) . '.' . pathinfo($user->photo, PATHINFO_EXTENSION)
        );
    }

    /**
     * Supprime uniquement la photo d'un utilisateur
     */
    public function deletePhoto(User $user)
    {
        try {
            if ($user->photo) {
                Storage::disk('public')->delete($user->photo);
                $user->update(['photo' => null]);
                return redirect()->back()->with('success', 'Photo supprimée avec succès.');
            }
            return redirect()->back()->with('error', 'Aucune photo à supprimer.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Une erreur est survenue.');
        }
    }

    /**
     * Active/Désactive un utilisateur
     */
    public function toggleStatus(User $user)
    {
        if ($user->is_active && ($user->is(auth()->user()) || $this->dernierAdministrateur($user))) {
            return back()->with('error', 'Ce compte ne peut pas être désactivé : vous perdriez l\'accès à l\'administration.');
        }

        try {
            $newStatus = !$user->is_active;
            $user->update(['is_active' => $newStatus]);
            
            // Mettre à jour le statut des profils associés
            if ($user->eleve) {
                $user->eleve->update(['statut' => $newStatus]);
            }
            if ($user->enseignant) {
                $user->enseignant->update(['statut' => $newStatus]);
            }
            
            $message = $newStatus ? 'Utilisateur activé.' : 'Utilisateur désactivé.';
            return redirect()->back()->with('success', $message);
            
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Une erreur est survenue.');
        }
    }

    /**
     * Active un utilisateur
     */
    public function activate(User $user)
    {
        if ($user->is_active) {
            return redirect()->back()->with('info', 'L\'utilisateur est déjà actif.');
        }
        
        $user->update(['is_active' => true]);
        
        // Activer les profils associés
        if ($user->eleve) {
            $user->eleve->update(['statut' => true]);
        }
        if ($user->enseignant) {
            $user->enseignant->update(['statut' => true]);
        }
        
        return redirect()->back()->with('success', 'Utilisateur activé avec succès.');
    }

    /**
     * Désactive un utilisateur
     */
    public function deactivate(User $user)
    {
        if (!$user->is_active) {
            return redirect()->back()->with('info', 'L\'utilisateur est déjà inactif.');
        }
        if ($user->is(auth()->user()) || $this->dernierAdministrateur($user)) {
            return back()->with('error', 'Ce compte ne peut pas être désactivé : vous perdriez l\'accès à l\'administration.');
        }
        
        $user->update(['is_active' => false]);
        
        // Désactiver les profils associés
        if ($user->eleve) {
            $user->eleve->update(['statut' => false]);
        }
        if ($user->enseignant) {
            $user->enseignant->update(['statut' => false]);
        }
        
        return redirect()->back()->with('success', 'Utilisateur désactivé avec succès.');
    }

    /**
     * Renvoie l'email de vérification
     */
    public function resetPassword(User $user)
    {
        $user->signalerMotDePasseProvisoire($user->attribuerMotDePasseProvisoire());

        return back()->with('success', 'Mot de passe réinitialisé. L\'utilisateur devra le changer à sa prochaine connexion.');
    }

    /**
     * Renvoie l'email de vérification
     */
    public function resendVerification(User $user)
    {
        if ($user->email_verified_at) {
            return redirect()->back()->with('info', 'L\'email est déjà vérifié.');
        }
        $user->sendEmailVerificationNotification();
        return redirect()->back()->with('success', 'Email de vérification renvoyé.');
    }

    /** Seul administrateur actif de l'école : on ne peut ni le désactiver, ni le supprimer, ni lui retirer son rôle. */
    private function dernierAdministrateur(User $user): bool
    {
        return $user->isAdmin() && $user->is_active
            && User::role('administrateur')->where('is_active', true)->count() <= 1;
    }

    /**
     * Exporte la liste des utilisateurs en Excel
     */
    public function export()
    {
        $lignes = User::with(['roles', 'eleve', 'enseignant', 'parentEleve'])
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                $user->name,
                $user->email,
                $user->roles->pluck('name')->implode(', '),
                (string) $user->matriculeDeConnexion(),
                $user->is_active ? 'Actif' : 'Inactif',
                $user->created_at?->format('d/m/Y'),
            ])
            ->all();

        return Excel::download(
            new TableauExport(['Nom', 'Email', 'Rôles', 'Matricule', 'Statut', 'Date de création'], $lignes),
            'utilisateurs-' . now()->format('Y-m-d') . '.xlsx'
        );
    }
}