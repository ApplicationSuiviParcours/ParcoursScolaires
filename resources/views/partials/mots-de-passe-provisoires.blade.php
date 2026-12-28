@if(session('mots_de_passe') && (auth()->user()?->isAdmin() || auth()->user()?->estSuperAdmin()))
    <div class="mb-4 bg-amber-50 border-2 border-amber-400 rounded-xl shadow p-4" role="alert">
        <p class="font-bold text-amber-800 text-sm">Accès à transmettre</p>
        <p class="text-xs text-amber-700 mt-1">Ils ne seront plus affichés.</p>
        @foreach(session('mots_de_passe') as $acces)
            <div class="mt-3 bg-white border border-amber-300 rounded-lg px-4 py-2 text-sm text-gray-800">
                <span class="font-semibold">{{ $acces['nom'] }}</span><br>
                Identifiant : <span class="font-mono font-bold select-all">{{ $acces['identifiant'] }}</span><br>
                @if($acces['mot_de_passe'] ?? null)
                    Mot de passe : <span class="font-mono font-bold select-all">{{ $acces['mot_de_passe'] }}</span><br>
                @endif
                @if($acces['note'] ?? null)
                    <span class="text-xs text-gray-600">{{ $acces['note'] }}</span>
                @endif
            </div>
        @endforeach
    </div>
@endif
