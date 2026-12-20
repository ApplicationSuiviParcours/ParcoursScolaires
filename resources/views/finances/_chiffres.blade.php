<dl class="grid gap-3 sm:gap-4" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 11rem), 1fr));">
    @foreach($chiffres as $libelle => $valeur)
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
            <dt class="text-sm text-gray-600">{{ $libelle }}</dt>
            <dd class="mt-1 text-lg font-bold tabular-nums whitespace-nowrap {{ in_array($libelle, ['En retard']) && !str_starts_with($valeur, '0') ? 'text-red-700' : 'text-gray-900' }}">{{ $valeur }}</dd>
        </div>
    @endforeach
</dl>
