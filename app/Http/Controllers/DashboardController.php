<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
class DashboardController extends Controller
{
    public function index()
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user) {
            return redirect('/login');
        }

        if ($user->estSuperAdmin()) {
            return redirect()->route('plateforme.tableau');
        }

        if ($user->isComptable() && !$user->isAdmin()) {
            return redirect()->route('finances.tableau');
        }

        $roles = $user->roles->pluck('name')->implode(', ');
        $dbRole = $user->role;

        $effectiveRole = $roles ?: $dbRole;

        // Priorité: Spatie > DB column
        if (in_array('administrateur', explode(',', $roles)) || $effectiveRole === 'administrateur') {
            return redirect()->route('admin.dashboard');
        }

        if (in_array('enseignant', explode(',', $roles)) || $effectiveRole === 'enseignant') {
            return redirect()->route('enseignant.dashboard');
        }

        // Élèves et parents : application mobile (ReserverWebAuPersonnel les a déjà déconnectés)
        if ($user->hasAnyRole(['eleve', 'parent'])) {
            return redirect()->route('application-mobile');
        }

        // Debug fallback - show generic dashboard instead of logout
        Log::warning('No valid role for user: ' . $user->id . ' - Showing generic dashboard');
        return view('dashboard', ['user' => $user]);
    }
}