{{-- Bas de liste commun : pages et choix « Afficher 5 / 10 / 25 / 50 ». Rien quand la liste tient sur une page de 5. --}}
@props(['liste'])
@if ($liste->hasPages() || (method_exists($liste, 'total') && $liste->total() > \App\Support\Pagination::CHOIX[0]))
    <div {{ $attributes->merge(['class' => 'px-4 sm:px-6 py-3 border-t border-gray-200 dark:border-white/10']) }}>
        {{ $liste->links() }}
    </div>
@endif
