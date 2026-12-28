{{-- Éditeur OnlyOffice en pleine page, avec une fine barre de retour. --}}
<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $document->titre }} · GEST'PARC</title>
    @vite(['resources/css/app.css'])
    <style>html, body { height: 100%; margin: 0; } #editeur-zone { height: calc(100% - 3rem); }</style>
</head>
<body class="h-full bg-white text-gray-900">
    <header class="flex h-12 items-center gap-3 border-b border-gray-200 px-3 sm:px-4">
        <a href="{{ route('documents.index') }}" class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-100">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            Documents
        </a>
        @include('documents._icone', ['extension' => $document->extension, 'taille' => 'h-6 w-6 !text-[11px] !rounded'])
        <h1 class="min-w-0 flex-1 truncate text-sm font-semibold">{{ $document->titre }}</h1>
        <span class="hidden text-xs text-gray-600 sm:inline">Enregistrement automatique : une version est gardée quand l'éditeur est fermé</span>
    </header>
    <div id="editeur-zone">
        <div id="editeur"></div>
        <div id="editeur-erreur" hidden class="mx-auto max-w-md px-4 pt-24 text-center">
            <p class="font-semibold">L'éditeur ne répond pas.</p>
            <p class="mt-2 text-sm text-gray-600">Le serveur OnlyOffice est peut-être arrêté. Vous pouvez réessayer plus tard ou <a class="text-primary-700 underline" href="{{ route('documents.telecharger', $document) }}">télécharger le document</a>.</p>
        </div>
    </div>
    <script src="{{ $script }}"></script>
    <script>
        (function () {
            if (typeof DocsAPI === 'undefined') {
                document.getElementById('editeur-erreur').hidden = false;
                return;
            }
            new DocsAPI.DocEditor('editeur', @json($configuration));
        })();
    </script>
</body>
</html>
