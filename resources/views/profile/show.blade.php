@extends('layouts.app')

@section('title', 'Mon profil')

@section('content')
<div class="overflow-x-hidden">
    <div class="max-w-4xl mx-auto">
        <!-- En-tête avec titre - Responsive -->
        <div class="mb-4 sm:mb-5 md:mb-6">
            <p class="text-sm sm:text-base text-gray-600 mt-1">Gérez vos informations personnelles</p>
        </div>
        
        <!-- Messages de notification - Responsive -->
        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 px-3 sm:px-4 py-2 sm:py-3 rounded mb-3 sm:mb-4 shadow-sm" role="alert">
                <div class="flex items-center text-sm sm:text-base">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5 mr-1.5 sm:mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-3 sm:px-4 py-2 sm:py-3 rounded mb-3 sm:mb-4 shadow-sm" role="alert">
                <div class="flex items-center text-sm sm:text-base">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5 mr-1.5 sm:mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <!-- En-tête du profil avec avatar - Responsive -->
            <div class="px-4 sm:px-5 md:px-6 py-5 sm:py-6 md:py-8 border-b border-gray-100 bg-white">
                <div class="flex flex-col sm:flex-row items-center sm:items-start text-center sm:text-left">
                    <div class="w-20 h-20 sm:w-24 sm:h-24 bg-white rounded-full flex items-center justify-center text-2xl sm:text-3xl font-bold text-yellow-600 shadow-lg flex-shrink-0">
                        {{ mb_substr($user->name, 0, 1) }}
                    </div>
                    <div class="sm:ml-6 mt-3 sm:mt-0">
                        <h2 class="text-xl sm:text-2xl font-bold text-gray-900">{{ $user->name }}</h2>
                        <p class="text-gray-500 text-sm sm:text-base break-all">{{ $user->email }}</p>
                        <p class="text-xs sm:text-sm text-gray-500 mt-1">
                            Membre depuis {{ $user->created_at->translatedFormat('d F Y') }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Informations du profil -->
            <div class="p-4 sm:p-5 md:p-6">
                <!-- Statistiques rapides - Responsive -->
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4 mb-6 sm:mb-8">
                    <div class="bg-gray-50 rounded-lg p-3 sm:p-4 text-center">
                        <div class="text-xl sm:text-2xl font-bold text-yellow-600">{{ $user->created_at->format('d/m/Y') }}</div>
                        <div class="text-xs sm:text-sm text-gray-600">Date d'inscription</div>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-3 sm:p-4 text-center">
                        <div class="text-xl sm:text-2xl font-bold text-yellow-600">
                            @if($user->email_verified_at)
                                <span class="text-green-600">✓</span>
                            @else
                                <span class="text-yellow-600">!</span>
                            @endif
                        </div>
                        <div class="text-xs sm:text-sm text-gray-600">
                            @if($user->email_verified_at)
                                Email vérifié
                            @else
                                Email non vérifié
                            @endif
                        </div>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-3 sm:p-4 text-center">
                        <div class="text-xl sm:text-2xl font-bold text-yellow-600">{{ $user->updated_at->format('d/m/Y') }}</div>
                        <div class="text-xs sm:text-sm text-gray-600">Dernière mise à jour</div>
                    </div>
                </div>

                <!-- Informations détaillées -->
                <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-3 sm:mb-4">Informations personnelles</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                    <div class="border rounded-lg p-3 sm:p-4">
                        <label class="block text-xs sm:text-sm font-medium text-gray-500 mb-1">Nom complet</label>
                        <p class="text-sm sm:text-base text-gray-900 break-words">{{ $user->name }}</p>
                    </div>
                    
                    <div class="border rounded-lg p-3 sm:p-4">
                        <label class="block text-xs sm:text-sm font-medium text-gray-500 mb-1">Adresse email</label>
                        <p class="text-sm sm:text-base text-gray-900 break-all">{{ $user->email }}</p>
                        @if(!$user->email_verified_at)
                            <a href="{{ route('verification.notice') }}" class="text-xs sm:text-sm text-yellow-600 hover:text-yellow-700 mt-1 inline-block">
                                Vérifier mon email
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Rôles (si vous utilisez Spatie Permission) -->
                @if(method_exists($user, 'roles') && $user->roles->isNotEmpty())
                <div class="mt-6 sm:mt-8">
                    <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-3 sm:mb-4">Rôles et permissions</h3>
                    <div class="flex flex-wrap gap-1.5 sm:gap-2">
                        @foreach($user->roles as $role)
                            <span class="px-2 sm:px-3 md:px-4 py-1 sm:py-1.5 md:py-2 bg-blue-100 text-purple-800 text-xs sm:text-sm font-medium rounded-lg">
                                {{ ucfirst($role->name) }}
                            </span>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Actions du profil - Responsive -->
                <div class="mt-6 sm:mt-8 flex flex-col sm:flex-row flex-wrap gap-3 sm:gap-4">
                    <a href="{{ route('profile.edit') }}" 
                       class="sm:px-5 md:px-6 sm:py-2.5 md:py-3 sm:text-base inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 mr-1.5 sm:mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Modifier le profil
                    </a>

                    <a href="{{ route('profile.password') }}" 
                       class="inline-flex items-center justify-center px-4 sm:px-5 py-2 sm:py-2.5 border border-gray-300 bg-white text-gray-700 shadow-sm hover:bg-gray-50 dark:border-white/15 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10 font-medium rounded-full transition-colors text-sm">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 mr-1.5 sm:mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        Changer le mot de passe
                    </a>

                    <a href="{{ route('dashboard') }}" 
                       class="inline-flex items-center justify-center px-4 sm:px-5 py-2 sm:py-2.5 border border-gray-300 bg-white text-gray-700 shadow-sm hover:bg-gray-50 dark:border-white/15 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10 font-medium rounded-full transition-colors text-sm">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 mr-1.5 sm:mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        Tableau de bord
                    </a>
                </div>

                <!-- Zone de danger (suppression de compte) - Responsive -->
                <div class="mt-8 sm:mt-10 md:mt-12 pt-4 sm:pt-5 md:pt-6 border-t border-gray-200">
                    <h3 class="text-base sm:text-lg font-semibold text-red-600 mb-3 sm:mb-4">Zone de danger</h3>
                    <div class="bg-red-50 border border-red-200 rounded-lg p-3 sm:p-4">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 sm:gap-4">
                            <div class="flex-1">
                                <p class="font-medium text-red-800 text-sm sm:text-base">Supprimer mon compte</p>
                                <p class="text-xs sm:text-sm text-red-600">Une fois supprimé, toutes vos données seront définitivement effacées.</p>
                            </div>
                            <button onclick="openDeleteModal()" 
                                    class="w-full sm:w-auto px-3 sm:px-4 py-1.5 sm:py-2 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 transition duration-200 text-sm sm:text-base">
                                Supprimer
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de confirmation de suppression - Responsive -->
<div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-10 sm:top-20 mx-auto p-4 sm:p-5 border w-[90%] sm:w-96 shadow-lg rounded-md bg-white">
        <div class="mt-2 sm:mt-3 text-center">
            <div class="mx-auto flex items-center justify-center h-10 w-10 sm:h-12 sm:w-12 rounded-full bg-red-100 mb-3 sm:mb-4">
                <svg class="h-5 w-5 sm:h-6 sm:w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <h3 class="text-base sm:text-lg leading-6 font-medium text-gray-900 mb-3 sm:mb-4">Confirmer la suppression</h3>
            <p class="text-xs sm:text-sm text-gray-500 mb-3 sm:mb-4">
                Êtes-vous sûr de vouloir supprimer votre compte ? Cette action est irréversible.
            </p>
            <form method="POST" action="{{ route('profile.destroy') }}">
                @csrf
                @method('DELETE')
                <div class="mb-3 sm:mb-4">
                    <input type="password" name="password" placeholder="Votre mot de passe" 
                           class="w-full px-2 sm:px-3 py-1.5 sm:py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-red-500 text-sm sm:text-base"
                           required>
                </div>
                <div class="flex flex-col-reverse sm:flex-row justify-end space-y-2 space-y-reverse sm:space-y-0 sm:space-x-3">
                    <button type="button" onclick="closeDeleteModal()"
                            class="px-3 sm:px-4 py-1.5 sm:py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300 transition text-sm sm:text-base">
                        Annuler
                    </button>
                    <button type="submit"
                            class="px-3 sm:px-4 py-1.5 sm:py-2 bg-primary-600 text-white rounded-md hover:bg-primary-700 transition text-sm sm:text-base">
                        Confirmer la suppression
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openDeleteModal() {
        document.getElementById('deleteModal').classList.remove('hidden');
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.add('hidden');
    }

    // Fermer le modal si on clique en dehors
    window.onclick = function(event) {
        const modal = document.getElementById('deleteModal');
        if (event.target == modal) {
            modal.classList.add('hidden');
        }
    }
</script>
@endpush

@push('styles')

@endpush
@endsection