@extends('layouts.app')

@section('title', 'Tableau de bord')

@if($annee)
    @section('sous-titre', 'L\'essentiel de l\'école pour l\'année ' . $annee->nom . ', et ce qui attend une action.')
    @section('actions')
        <x-ui.bouton genre="secondaire" :href="route('admin.bulletins.index')">Bulletins</x-ui.bouton>
        <x-ui.bouton icone="plus" :href="route('admin.inscriptions.create')">Nouvelle inscription</x-ui.bouton>
    @endsection
@endif

@section('content')
@if(! $annee)
    <x-ui.carte>
        <x-ui.vide titre="Aucune année scolaire" texte="Créez l'année scolaire en cours pour commencer : classes, inscriptions et notes s'y rattachent.">
            <x-ui.bouton icone="plus" :href="route('admin.annee_scolaires.create')">Créer l'année scolaire</x-ui.bouton>
        </x-ui.vide>
    </x-ui.carte>
@else
    @php
        $monnaie = \App\Models\Etablissement::courant()->monnaie ?: 'FCFA';
        $argent = fn (int $n) => number_format($n, 0, ',', ' ') . ' ' . $monnaie;
        $jourActif = now()->dayOfWeekIso <= 6 ? now()->dayOfWeekIso - 1 : null;
        $seuil = \App\Models\Etablissement::courant()->seuil_sur20;
        $moisActif = array_search(rtrim(ucfirst(now()->translatedFormat('M')), '.'), array_keys($encaissementsMois), true);
        $moisActif = $moisActif === false ? null : $moisActif;
    @endphp

    @if($anneeTerminee)
        <x-ui.alerte type="attention" titre="L'année {{ $annee->nom }} est terminée depuis le {{ $annee->date_fin->format('d/m/Y') }}" class="mb-6">
            Créez la nouvelle année scolaire et activez-la : inscriptions, appels et notes s'y rattacheront.
            <a href="{{ route('admin.annee_scolaires.index') }}" class="font-semibold underline">Gérer les années scolaires</a>
        </x-ui.alerte>
    @endif

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 mb-6">
        <x-ui.stat accent libelle="Élèves inscrits" :valeur="$eleves" :lien="route('admin.eleves.index')"
                   :aide="$nouveauxMois ? '+' . $nouveauxMois . ' inscription' . ($nouveauxMois > 1 ? 's' : '') . ' ce mois' : $classes . ' classes, ' . $enseignants . ' enseignants'" />

        <x-ui.stat libelle="Frais encaissés" :valeur="$finances['taux'] === null ? '–' : $finances['taux'] . ' %'" :lien="route('finances.tableau')"
                   :ton="$finances['taux'] === null ? null : ($finances['retard'] > 0 ? 'attention' : 'bon')"
                   :aide="$finances['taux'] === null ? 'Aucun tarif saisi pour cette année' : ($finances['reste'] > 0 ? $argent($finances['reste']) . ' restent à encaisser' : 'Tout est encaissé')" />

        <x-ui.stat libelle="Absences ce mois" :valeur="$absencesCeMois" :lien="route('admin.absences.index')"
                   :ton="$nonJustifiees > 0 ? 'attention' : 'bon'"
                   :aide="$nonJustifiees > 0 ? $nonJustifiees . ' absence' . ($nonJustifiees > 1 ? 's' : '') . ' à justifier sur l\'année' : ($absencesCeMois === 0 ? 'Aucune absence ce mois' : 'Toutes justifiées')" />

        <x-ui.stat libelle="Moyenne des notes" :valeur="$notes['total'] ? number_format($notes['moyenne_generale'], 2, ',', ' ') . ' / 20' : '–'" :lien="route('admin.notes.index')"
                   :ton="$notes['total'] && $notes['moyenne_generale'] >= $seuil ? 'bon' : null"
                   :aide="$notes['total'] ? round(100 * $notes['reussites'] / $notes['total']) . ' % des notes atteignent ' . rtrim(rtrim(number_format($seuil, 2, ',', ''), '0'), ',') . ' / 20' : 'Pas encore de notes cette année'" />
    </div>

    <x-ui.onglets cle="tableau-admin" :onglets="[
        'jour' => ['Aujourd\'hui', count($aFaire)],
        'finances' => 'Finances',
        'resultats' => 'Résultats',
        'eleves' => 'Élèves',
    ]">
        {{-- Aujourd'hui : ce qui attend une action --}}
        <x-ui.panneau nom="jour" premier class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- À faire --}}
        <x-ui.carte :class="$appels ? '' : 'lg:col-span-2'" titre="À faire" sous-titre="Ce qui attend une action">
            @forelse($aFaire as [$libelle, $nombre, $lien])
                <a href="{{ $lien }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-2.5 hover:bg-gray-50 dark:hover:bg-white/5">
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ $libelle }}</span>
                    <span class="flex h-7 min-w-[1.75rem] flex-shrink-0 items-center justify-center rounded-full px-2 text-sm font-semibold {{ $nombre === '!' ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' : 'bg-primary-50 text-primary-700 dark:bg-primary-500/10 dark:text-primary-200' }}">{{ $nombre }}</span>
                </a>
            @empty
                <x-ui.vide titre="Rien en attente" texte="Appels, absences, paiements, notes et bulletins sont à jour." />
            @endforelse
        </x-ui.carte>
            @if($appels)
        {{-- Appels du jour --}}
        <x-ui.carte titre="Appels du jour" :sous-titre="ucfirst(now()->translatedFormat('l j F'))" :lien="route('admin.appels.index')" lien-texte="Suivi des appels">
            @if(! $appels)
                <x-ui.vide titre="Pas d'appel attendu" texte="Les appels sont suivis pendant l'année scolaire en cours." />
            @elseif($appels['cours']->isEmpty())
                <x-ui.vide titre="Aucun cours aujourd'hui" texte="L'emploi du temps ne prévoit pas de cours ce jour." />
            @else
                <x-ui.anneau :centre="$appels['compte']['fait'] . ' / ' . $appels['cours']->count()" legende="appels faits" :parts="[
                    ['Faits', $appels['compte']['fait'], 'vert'],
                    ['En cours', $appels['compte']['en_cours'], 'primaire'],
                    ['À venir', $appels['compte']['a_venir'], 'gris'],
                    ['Manquants', $appels['compte']['manquant'], 'rouge'],
                ]" />
            @endif
        </x-ui.carte>
            @endif
        {{-- Présences de la semaine --}}
        <x-ui.carte titre="Présences de la semaine" sous-titre="Part des élèves présents chaque jour">
            @if($eleves === 0)
                <x-ui.vide titre="Aucun élève inscrit" texte="Les présences s'afficheront après les premières inscriptions." />
            @else
                <x-ui.barres :donnees="$presenceSemaine" suffixe=" %" :max="100" :actif="$jourActif" />
            @endif
        </x-ui.carte>
        </x-ui.panneau>

        {{-- Finances --}}
        <x-ui.panneau nom="finances">
            @if($finances['taux'] === null && $paiements->isEmpty())
                <x-ui.carte>
                    <x-ui.vide titre="Aucun tarif saisi pour {{ $annee->nom }}" texte="Saisissez les tarifs de l'année : encaissements, recouvrement et retards s'afficheront ici.">
                        <x-ui.bouton icone="plus" :href="route('finances.tarifs')">Saisir les tarifs</x-ui.bouton>
                    </x-ui.vide>
                </x-ui.carte>
            @else
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- Encaissements par mois --}}
        <x-ui.carte class="lg:col-span-2 lg:row-span-2" titre="Encaissements par mois" :sous-titre="'Paiements reçus pour ' . $annee->nom . ', en ' . $monnaie" :lien="route('finances.journal')" lien-texte="Journal de caisse">
            @if(collect($encaissementsMois)->filter()->isEmpty())
                <x-ui.vide titre="Aucun paiement cette année" texte="La courbe se remplira au fil des encaissements." />
            @else
                <x-ui.courbe :donnees="$encaissementsMois" :format="fn ($v) => \App\Support\Statistiques::court($v)" :actif="$moisActif" hauteur="h-56" />
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Total : <span class="font-semibold text-gray-900 dark:text-white">{{ $argent(array_sum(array_filter($encaissementsMois))) }}</span></p>
            @endif
        </x-ui.carte>
        {{-- Recouvrement --}}
        <x-ui.carte titre="Recouvrement des frais" :lien="route('finances.tableau')" lien-texte="Finances">
            @if($finances['taux'] === null)
                <x-ui.vide titre="Aucun frais pour cette année" texte="Saisissez les tarifs pour suivre les paiements.">
                    <x-ui.bouton genre="secondaire" taille="petit" :href="route('finances.tarifs')">Saisir les tarifs</x-ui.bouton>
                </x-ui.vide>
            @else
                <x-ui.jauge :valeur="$finances['taux']" libelle="encaissé" />
                <dl class="mt-5 space-y-2 text-sm">
                    <div class="flex justify-between gap-2"><dt class="flex items-center gap-2 text-gray-600"><span class="h-2.5 w-2.5 rounded-full bg-primary-600"></span>Encaissé</dt><dd class="font-medium text-gray-900">{{ $argent($finances['encaisse']) }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="flex items-center gap-2 text-gray-600"><span class="h-2.5 w-2.5 rounded-full bg-gray-200"></span>Reste</dt><dd class="font-medium text-gray-900">{{ $argent($finances['reste']) }}</dd></div>
                    @if($finances['retard'] > 0)
                        <div class="flex justify-between gap-2"><dt class="flex items-center gap-2 text-gray-600"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>Dont en retard</dt><dd class="font-medium text-amber-700">{{ $argent($finances['retard']) }}</dd></div>
                    @endif
                </dl>
            @endif
        </x-ui.carte>
        {{-- Derniers paiements --}}
        <x-ui.carte titre="Derniers paiements" :lien="route('finances.journal')" lien-texte="Journal">
            @forelse($paiements as $paiement)
                <div class="flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-gray-900">{{ $paiement->eleve?->nom_complet ?? 'Élève' }}</p>
                        <p class="text-xs text-gray-500">{{ $paiement->date_paiement?->translatedFormat('d M') }} · {{ ucfirst(str_replace('_', ' ', $paiement->mode)) }}</p>
                    </div>
                    <span class="flex-shrink-0 text-sm font-semibold text-gray-900">{{ $argent($paiement->montant) }}</span>
                </div>
            @empty
                <x-ui.vide titre="Aucun paiement enregistré" />
            @endforelse
        </x-ui.carte>
                </div>
            @endif
        </x-ui.panneau>

        {{-- Résultats --}}
        <x-ui.panneau nom="resultats" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- Répartition des notes --}}
        <x-ui.carte class="lg:col-span-2 lg:row-span-2" titre="Répartition des notes" :sous-titre="$repartition['total'] . ' notes sur 20 cette année'" :lien="route('admin.notes.index')" lien-texte="Notes">
            @if($repartition['total'] === 0)
                <x-ui.vide titre="Pas encore de notes" />
            @else
                <x-ui.barres :donnees="$repartition['donnees']" :couleurs="$repartition['couleurs']" hauteur="h-56" />
                <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>Sous la moyenne</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-primary-500"></span>Moyenne atteinte ({{ \App\Support\Statistiques::note($seuil) }})</span>
                </p>
            @endif
        </x-ui.carte>
            @if(count($moyennesClasses) > 1)
        {{-- Moyenne par classe --}}
        <x-ui.carte titre="Moyenne par classe" sous-titre="Le trait marque la moyenne de passage" :lien="route('admin.notes.index')" lien-texte="Notes">
            @if(empty($moyennesClasses))
                <x-ui.vide titre="Pas encore de notes" />
            @else
                <x-ui.lignes :donnees="$moyennesClasses" :max="20" :seuil="$seuil" :format="fn ($v) => \App\Support\Statistiques::note($v)" />
            @endif
        </x-ui.carte>
            @endif
        {{-- Évaluations à venir --}}
        <x-ui.carte titre="Évaluations à venir" :lien="route('admin.evaluations.index')">
            @forelse($evaluations as $evaluation)
                <div class="flex items-start gap-3 py-2 first:pt-0 last:pb-0">
                    <div class="flex w-11 flex-shrink-0 flex-col items-center rounded-lg bg-gray-50 py-1 text-center">
                        <span class="text-[10px] font-medium uppercase text-gray-500">{{ $evaluation->date_evaluation->translatedFormat('M') }}</span>
                        <span class="text-base font-semibold leading-tight text-gray-900">{{ $evaluation->date_evaluation->format('d') }}</span>
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-gray-900">{{ $evaluation->nom }}</p>
                        <p class="truncate text-xs text-gray-500">{{ $evaluation->matiere?->nom }} · {{ $evaluation->classe?->nom }}</p>
                    </div>
                </div>
            @empty
                <x-ui.vide titre="Aucune évaluation prévue" />
            @endforelse
        </x-ui.carte>
        </x-ui.panneau>

        {{-- Élèves --}}
        <x-ui.panneau nom="eleves" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- Absences par mois --}}
        <x-ui.carte class="lg:col-span-2 lg:row-span-2" titre="Absences par mois" sous-titre="Nombre d'absences relevées chaque mois" :lien="route('admin.absences.index')" lien-texte="Absences">
            @if(collect($absencesMois)->filter()->isEmpty())
                <x-ui.vide titre="Aucune absence cette année" />
            @else
                <x-ui.barres :donnees="$absencesMois" hauteur="h-56" />
            @endif
        </x-ui.carte>
        {{-- Effectifs --}}
        <x-ui.carte titre="Effectifs par classe" sous-titre="Les plus grandes classes, filles et garçons" :lien="route('admin.classes.index')" lien-texte="Classes">
            @if($genres['f'] + $genres['m'] > 0)
                @php $partFilles = round(100 * $genres['f'] / ($genres['f'] + $genres['m'])); @endphp
                <div class="mb-4">
                    <div class="flex h-2.5 overflow-hidden rounded-full" role="img" aria-label="{{ $genres['f'] }} filles, {{ $genres['m'] }} garçons">
                        <div class="bg-primary-600 dark:bg-primary-400" style="width: {{ $partFilles }}%"></div>
                        <div class="ml-0.5 flex-1 bg-primary-200 dark:bg-primary-800"></div>
                    </div>
                    <div class="mt-1.5 flex justify-between text-xs text-gray-600 dark:text-gray-400">
                        <span><span class="font-semibold text-gray-900 dark:text-white">{{ $genres['f'] }}</span> filles · {{ $partFilles }} %</span>
                        <span><span class="font-semibold text-gray-900 dark:text-white">{{ $genres['m'] }}</span> garçons · {{ 100 - $partFilles }} %</span>
                    </div>
                </div>
            @endif
            @php $plusGrand = max(1, $effectifs->max('inscriptions_count')); @endphp
            @forelse($effectifs as $classe)
                <div class="py-1.5">
                    <div class="flex justify-between text-sm"><span class="truncate text-gray-700">{{ $classe->nom }}</span><span class="font-medium text-gray-900">{{ $classe->inscriptions_count }}</span></div>
                    <div class="mt-1 h-2 rounded-full bg-gray-100"><div class="h-2 rounded-full bg-primary-500" style="width: {{ round(100 * $classe->inscriptions_count / $plusGrand) }}%"></div></div>
                </div>
            @empty
                <x-ui.vide titre="Aucune classe" />
            @endforelse
        </x-ui.carte>
        {{-- Inscriptions récentes --}}
        <x-ui.carte titre="Inscriptions récentes" :lien="route('admin.inscriptions.index')">
            @forelse($inscriptions as $inscription)
                <div class="flex items-center gap-3 py-2 first:pt-0 last:pb-0">
                    <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-primary-50 text-xs font-semibold text-primary-700" aria-hidden="true">{{ mb_strtoupper(mb_substr($inscription->eleve?->prenom ?? '', 0, 1) . mb_substr($inscription->eleve?->nom ?? '', 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-gray-900">{{ $inscription->eleve?->nom_complet }}</p>
                        <p class="truncate text-xs text-gray-500">{{ $inscription->classe?->nom }}</p>
                    </div>
                    <span class="flex-shrink-0 text-xs text-gray-500">{{ optional($inscription->date_inscription ?? $inscription->created_at)->translatedFormat('d M') }}</span>
                </div>
            @empty
                <x-ui.vide titre="Aucune inscription" />
            @endforelse
        </x-ui.carte>
        </x-ui.panneau>
    </x-ui.onglets>
@endif
@endsection
