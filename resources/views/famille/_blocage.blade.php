{{-- Explique pourquoi un bulletin n'apparaît pas quand l'école lie les bulletins aux paiements. --}}
@if(\App\Models\Etablissement::courant()->bloquer_bulletin && $eleve && \App\Models\FraisEleve::query()->enRetard()->where('eleve_id', $eleve->id)->exists())
    <div class="max-w-7xl mx-auto mt-6 px-4 sm:px-6 lg:px-8"><div class="p-4 text-sm text-yellow-900 bg-yellow-50 border border-yellow-300 rounded-lg">
        Des frais de scolarité sont en retard : les bulletins de l'année concernée seront visibles une fois la situation réglée.
        <a href="{{ auth()->user()->isParent() ? route('parent.enfant.paiements', $eleve->id) : route('eleve.paiements') }}" class="font-semibold underline">Voir les paiements</a>
    </div></div>
@endif
