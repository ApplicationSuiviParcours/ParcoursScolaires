@extends('layouts.app')

@php
    use App\Support\Ui;
    use App\Models\Inscription;
    use Illuminate\Support\Carbon;
    $ecole = \App\Models\Etablissement::courant();
    $max = (float) ($ecole->note_max ?: 20);
    $nombre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $echelle = fn ($sur20) => $nombre($sur20 * $max / 20);
    $liens = ['pere' => 'Père', 'mere' => 'Mère', 'tuteur' => 'Tuteur', 'autre' => 'Autre'];
    $moyenne = $stats['moyenne_generale'];
@endphp

@section('title', $eleve->prenom . ' ' . $eleve->nom)
@section('sous-titre', collect(['matricule ' . $eleve->matricule, $classeActuelle?->nom ?? 'sans classe cette année'])->implode(' · '))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.eleves.index')">Tous les élèves</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.eleves.parcours', $eleve)">Parcours</x-ui.bouton>
    @include('cartes._bouton', ['adresse' => route('admin.eleves.carte', $eleve), 'perdue' => route('admin.eleves.carte.perdue', $eleve), 'libelle' => 'Carte scolaire', 'classes' => Ui::bouton('secondaire') . ' w-full sm:w-auto'])
    <x-ui.bouton icone="crayon" :href="route('admin.eleves.edit', $eleve)">Modifier</x-ui.bouton>
@endsection

@section('content')
@if($eleve->user?->must_change_password)
    <x-ui.alerte type="attention" class="mb-6">{{ $eleve->prenom }} n'a pas encore remplacé son mot de passe provisoire.</x-ui.alerte>
@endif

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Moyenne actuelle" :valeur="$moyenne !== null ? $echelle($moyenne) . ' / ' . $nombre($max) : '—'"
               :aide="$moyenne !== null ? ($moyenne >= $ecole->seuil_sur20 ? 'au-dessus du seuil' : 'sous le seuil de ' . $echelle($ecole->seuil_sur20)) : 'pas encore de notes'"
               :ton="$moyenne !== null ? ($moyenne >= $ecole->seuil_sur20 ? 'bon' : 'alerte') : null" :lien="route('admin.eleves.releve-notes', $eleve)" />
    <x-ui.stat libelle="Absences" :valeur="$stats['total_absences']" :aide="$stats['absences_non_justifiees'] ? $stats['absences_non_justifiees'] . ' non justifiée(s)' : 'toutes justifiées'"
               :ton="$stats['absences_non_justifiees'] ? 'attention' : null" :lien="route('admin.absences.byEleve', $eleve)" />
    <x-ui.stat libelle="Notes" :valeur="$stats['notes_count']" :lien="route('admin.notes.by-eleve', $eleve)" />
    @if($finances && ($finances['lignes']->isNotEmpty() || $finances['paiements']->isNotEmpty()))
        <x-ui.stat libelle="Reste à payer" :valeur="$finances['reste'] > 0 ? $ecole->montant($finances['reste']) : 'Soldé'"
                   :aide="$finances['retard'] > 0 ? $ecole->montant($finances['retard']) . ' en retard' : $anneeFinances->nom" :ton="$finances['retard'] > 0 ? 'alerte' : null"
                   :lien="route('finances.eleves.show', ['eleve' => $eleve, 'annee' => $anneeFinances->id])" />
    @else
        <x-ui.stat libelle="Bulletins" :valeur="$stats['bulletins_count']" :aide="$finances ? 'aucun frais cette année' : null" />
    @endif
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6">
        <x-ui.carte>
            <div class="flex items-center gap-4">
                @if($eleve->photo)
                    <img src="{{ Storage::url($eleve->photo) }}" alt="" class="h-16 w-16 rounded-full object-cover">
                @else
                    <span class="flex h-16 w-16 items-center justify-center rounded-full bg-primary-600 text-lg font-semibold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($eleve->prenom, 0, 1) . mb_substr($eleve->nom, 0, 1)) }}</span>
                @endif
                <div>
                    <p class="font-semibold text-gray-900 dark:text-white">{{ $eleve->prenom }} {{ $eleve->nom }}</p>
                    <div class="mt-1 flex flex-wrap gap-1">
                        @if($classeActuelle)<x-ui.badge couleur="vert">Inscrit · {{ $classeActuelle->nom }}</x-ui.badge>@else<x-ui.badge>Non inscrit</x-ui.badge>@endif
                    </div>
                </div>
            </div>
            <dl class="mt-5 space-y-4 border-t border-gray-100 pt-5 dark:border-white/10">
                <x-ui.info libelle="Matricule" :valeur="$eleve->matricule" />
                <x-ui.info libelle="Genre" :valeur="['m' => 'Garçon', 'f' => 'Fille'][strtolower((string) $eleve->genre)] ?? null" />
                <x-ui.info libelle="Naissance" :valeur="$eleve->date_naissance ? Carbon::parse($eleve->date_naissance)->format('d/m/Y') . ' (' . Carbon::parse($eleve->date_naissance)->age . ' ans)' . ($eleve->lieu_naissance ? ' à ' . $eleve->lieu_naissance : '') : null" />
                <x-ui.info libelle="Téléphone" :valeur="$eleve->telephone" />
                <x-ui.info libelle="E-mail" :valeur="$eleve->email" />
                <x-ui.info libelle="Adresse" :valeur="$eleve->adresse" />
            </dl>
        </x-ui.carte>

        <x-ui.carte titre="Parents" :sous-titre="$eleve->parents->isEmpty() ? 'Aucun parent relié : il ne peut pas suivre l\'élève sur mobile.' : null">
            <div class="space-y-3">
                @foreach($eleve->parents as $parent)
                    <a href="{{ route('admin.parents.show', $parent) }}" class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 px-3 py-2.5 hover:border-primary-300 hover:bg-primary-50/50 dark:border-white/10 dark:hover:bg-primary-500/5">
                        <span class="min-w-0">
                            <span class="block truncate font-medium text-gray-900 dark:text-white">{{ $parent->prenom }} {{ $parent->nom }}</span>
                            <span class="block text-xs text-gray-500">{{ collect([$liens[$parent->pivot->lien_parental] ?? ucfirst((string) $parent->pivot->lien_parental), $parent->telephone])->filter()->implode(' · ') }}</span>
                        </span>
                        <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @endforeach
                <x-ui.bouton genre="secondaire" taille="petit" icone="plus" :href="route('admin.parents.create')">Ajouter un parent</x-ui.bouton>
            </div>
        </x-ui.carte>

        <x-ui.carte titre="Compte mobile" :sous-titre="$eleve->user ? null : 'Sans compte, l\'élève ne peut pas utiliser l\'application.'">
            @if($eleve->user)
                <dl class="space-y-4">
                    <x-ui.info libelle="E-mail de connexion" :valeur="$eleve->user->email" />
                    <x-ui.info libelle="Dernière connexion" :valeur="$eleve->user->last_login_at ? Carbon::parse($eleve->user->last_login_at)->diffForHumans() : 'jamais'" />
                </dl>
                <div class="mt-5 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.eleves.reset-password', $eleve) }}" onsubmit="return confirm('Créer un nouveau mot de passe provisoire pour {{ e(addslashes($eleve->prenom)) }} ?')">
                        @csrf <x-ui.bouton genre="secondaire" taille="petit" type="submit">Réinitialiser le mot de passe</x-ui.bouton>
                    </form>
                    <form method="POST" action="{{ route('admin.eleves.delete-user', $eleve) }}" onsubmit="return confirm('Supprimer le compte de connexion ? La fiche de l\'élève est conservée.')">
                        @csrf @method('DELETE') <x-ui.bouton genre="discret" taille="petit" type="submit" class="!text-red-600">Supprimer le compte</x-ui.bouton>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('admin.eleves.create-user', $eleve) }}" onsubmit="return confirm('Créer un compte de connexion pour {{ e(addslashes($eleve->prenom)) }} ? Un mot de passe provisoire sera créé.')">
                    @csrf <x-ui.bouton taille="petit" type="submit" icone="plus">Créer le compte</x-ui.bouton>
                </form>
            @endif
        </x-ui.carte>

        @if($eleve->inscriptions->isEmpty())
            <x-ui.carte titre="Supprimer l'élève" sous-titre="Possible tant qu'il n'a aucune inscription.">
                <form method="POST" action="{{ route('admin.eleves.destroy', $eleve) }}" onsubmit="return confirm('Supprimer définitivement {{ e(addslashes($eleve->prenom . ' ' . $eleve->nom)) }} ?')">
                    @csrf @method('DELETE') <x-ui.bouton genre="danger" taille="petit" type="submit">Supprimer l'élève</x-ui.bouton>
                </form>
            </x-ui.carte>
        @endif
    </div>

    <div class="space-y-6 lg:col-span-2">
        @if($anneeFinances)
            <x-ui.carte titre="Frais de scolarité" :sous-titre="$anneeFinances->nom">
                @if($finances['lignes']->isEmpty() && $finances['paiements']->isEmpty())
                    <p class="text-sm text-gray-500">Aucun frais pour cette année.</p>
                @else
                    <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <x-ui.info libelle="Total dû" :valeur="$ecole->montant($finances['du'])" />
                        <x-ui.info libelle="Versé" :valeur="$ecole->montant($finances['paye'])" />
                        <x-ui.info libelle="En retard">@if($finances['retard'] > 0)<span class="text-red-600 dark:text-red-400">{{ $ecole->montant($finances['retard']) }}</span>@else<span class="font-normal text-gray-400">—</span>@endif</x-ui.info>
                        <x-ui.info libelle="Reste à payer">{{ $finances['reste'] > 0 ? $ecole->montant($finances['reste']) : 'Soldé' }}</x-ui.info>
                    </dl>
                @endif
                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <x-ui.bouton taille="petit" :href="route('finances.eleves.show', ['eleve' => $eleve, 'annee' => $anneeFinances->id]) . '#encaisser'">Encaisser un paiement</x-ui.bouton>
                    <a href="{{ route('finances.eleves.show', ['eleve' => $eleve, 'annee' => $anneeFinances->id]) }}" class="text-sm font-medium text-primary-700 hover:underline dark:text-primary-300">Détail des frais et des reçus</a>
                </div>
            </x-ui.carte>
        @endif

        <x-ui.tableau>
            <x-slot:outils>
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Inscriptions</h2>
                <x-ui.bouton genre="secondaire" taille="petit" :href="route('admin.reinscriptions.create', ['eleve_id' => $eleve->id])">Réinscrire</x-ui.bouton>
            </x-slot:outils>
            <x-slot:tete>
                <th class="{{ Ui::TH }}">Année</th><th class="{{ Ui::TH }}">Classe</th><th class="{{ Ui::TH }} hidden sm:table-cell">Date</th><th class="{{ Ui::TH }}">Statut</th>
            </x-slot:tete>
            @foreach($eleve->inscriptions as $inscription)
                <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                    <td class="{{ Ui::TD }}"><a href="{{ route('admin.inscriptions.show', $inscription) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white">{{ ($inscription->anneeScolaire ?? $inscription->classe?->anneeScolaire)?->nom ?? '—' }}</a></td>
                    <td class="{{ Ui::TD }}">{{ $inscription->classe?->nom ?? '—' }}</td>
                    <td class="{{ Ui::TD }} hidden whitespace-nowrap sm:table-cell">{{ $inscription->date_inscription ? Carbon::parse($inscription->date_inscription)->format('d/m/Y') : '—' }}</td>
                    <td class="{{ Ui::TD }}">
                        @if($inscription->estActive())<x-ui.badge couleur="vert">En cours</x-ui.badge>@else<x-ui.badge>Terminée</x-ui.badge>@endif
                        @if($inscription->decision_libelle)<x-ui.badge :couleur="$inscription->decision === 'admis' ? 'vert' : 'orange'">{{ $inscription->decision_libelle }}</x-ui.badge>@endif
                    </td>
                </tr>
            @endforeach
            <x-slot:vide><x-ui.vide titre="Aucune inscription" texte="L'élève n'est inscrit dans aucune classe." /></x-slot:vide>
        </x-ui.tableau>

        <x-ui.tableau>
            <x-slot:outils>
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Dernières notes</h2>
                <a href="{{ route('admin.eleves.releve-notes', $eleve) }}" class="text-sm font-medium text-primary-700 hover:underline dark:text-primary-300">Relevé de notes</a>
            </x-slot:outils>
            <x-slot:tete>
                <th class="{{ Ui::TH }}">Évaluation</th><th class="{{ Ui::TH }} hidden sm:table-cell">Matière</th><th class="{{ Ui::TH }} hidden sm:table-cell">Saisie</th><th class="{{ Ui::TH }} text-right">Note</th>
            </x-slot:tete>
            @foreach($eleve->notes->take(8) as $note)
                <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                    <td class="{{ Ui::TD }}"><a href="{{ route('admin.notes.edit', $note) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white">{{ $note->evaluation?->nom ?? '—' }}</a></td>
                    <td class="{{ Ui::TD }} hidden sm:table-cell">{{ $note->evaluation?->matiere?->nom ?? '—' }}</td>
                    <td class="{{ Ui::TD }} hidden whitespace-nowrap sm:table-cell">{{ $note->created_at?->format('d/m/Y') }}</td>
                    <td class="{{ Ui::TD }} whitespace-nowrap text-right font-medium tabular-nums {{ $note->note_sur_20 !== null && $note->note_sur_20 < $ecole->seuil_sur20 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">
                        {{ $note->note_sur_20 !== null ? $echelle($note->note_sur_20) . ' / ' . $nombre($max) : 'absent' }}
                    </td>
                </tr>
            @endforeach
            <x-slot:vide><x-ui.vide titre="Aucune note" /></x-slot:vide>
        </x-ui.tableau>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <x-ui.carte titre="Dernières absences" :sous-titre="$stats['total_absences'] ? $stats['absences_justifiees'] . ' justifiée(s) sur ' . $stats['total_absences'] : null">
                <ul class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse($eleve->absences->take(6) as $absence)
                        <li class="flex items-center justify-between gap-3 py-2.5 text-sm first:pt-0 last:pb-0">
                            <a href="{{ route('admin.absences.edit', $absence) }}" class="min-w-0 hover:text-primary-700">
                                <span class="block font-medium text-gray-900 dark:text-white">{{ $absence->date_absence?->translatedFormat('d M Y') }}</span>
                                <span class="block truncate text-xs text-gray-500">{{ $absence->matiere?->nom ?? 'Matière non précisée' }}</span>
                            </a>
                            @if($absence->justifiee)<x-ui.badge couleur="vert">Justifiée</x-ui.badge>@else<x-ui.badge couleur="orange">À justifier</x-ui.badge>@endif
                        </li>
                    @empty
                        <li class="text-sm text-gray-500">Aucune absence.</li>
                    @endforelse
                </ul>
                @if($stats['total_absences'])
                    <a href="{{ route('admin.absences.byEleve', $eleve) }}" class="mt-4 inline-block text-sm font-medium text-primary-700 hover:underline dark:text-primary-300">Toutes les absences</a>
                @endif
            </x-ui.carte>

            <x-ui.carte titre="Bulletins">
                <ul class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse($eleve->bulletins as $bulletin)
                        <li class="flex items-center justify-between gap-3 py-2.5 text-sm first:pt-0 last:pb-0">
                            <a href="{{ route('admin.bulletins.show', $bulletin) }}" class="min-w-0 hover:text-primary-700">
                                <span class="block font-medium text-gray-900 dark:text-white">{{ $bulletin->periode }}</span>
                                <span class="block truncate text-xs text-gray-500">{{ collect([$bulletin->classe?->nom, $bulletin->anneeScolaire?->nom, $bulletin->rang ? 'rang ' . $bulletin->rang . ($bulletin->effectif_classe ? '/' . $bulletin->effectif_classe : '') : null])->filter()->implode(' · ') }}</span>
                            </a>
                            <span class="text-right">
                                <span class="block font-medium tabular-nums text-gray-900 dark:text-white">{{ $bulletin->moyenne_generale !== null ? $echelle($bulletin->moyenne_generale) : '—' }}</span>
                                @unless($bulletin->isPublished())<span class="block text-xs text-gray-500">brouillon</span>@endunless
                            </span>
                        </li>
                    @empty
                        <li class="text-sm text-gray-500">Aucun bulletin.</li>
                    @endforelse
                </ul>
            </x-ui.carte>
        </div>
    </div>
</div>
@endsection
