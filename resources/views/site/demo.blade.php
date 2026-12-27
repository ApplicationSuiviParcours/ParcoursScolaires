@extends('layouts.site')
@section('titre', __('Demander une démo'))
@section('description', __('Demandez une démonstration gratuite de GEST\'PARC pour votre école. Nous vous recontactons pour vous présenter l\'application.'))

@php
    $champ = \App\Support\Ui::CHAMP;
    $libelle = 'block text-sm font-medium text-gray-700 dark:text-gray-300';
    $whatsapp = config('site.whatsapp') ? 'https://wa.me/' . preg_replace('/\D/', '', config('site.whatsapp')) : null;
@endphp

@section('contenu')
    <section class="relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-96 bg-gradient-to-b from-primary-50 to-transparent dark:from-primary-500/10"></div>
        <div class="relative mx-auto grid max-w-6xl gap-12 px-4 py-16 sm:px-6 lg:grid-cols-[1fr_1.3fr] lg:py-20">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-primary-700 dark:text-primary-300">{{ __('Démonstration gratuite') }}</p>
                <h1 class="mt-3 text-4xl font-bold leading-tight tracking-tight">{{ __('Voyons ensemble ce que GEST\'PARC peut faire pour votre école') }}</h1>
                <p class="mt-5 text-lg text-gray-600 dark:text-gray-300">{{ __('Laissez vos coordonnées : nous vous recontactons pour fixer un moment.') }}</p>

                <h2 class="mt-10 font-semibold">{{ __('Pendant la démonstration') }}</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    @foreach ([__('Nous vous montrons l\'application en direct, sur ordinateur et sur mobile'), __('Nous regardons comment l\'adapter à votre organisation'), __('Nous répondons à vos questions sur la sécurité et les tarifs'), __('Nous préparons avec vous la mise en place')] as $point)
                        <li class="flex gap-3"><x-site.icone nom="coche" class="mt-0.5 h-5 w-5 flex-shrink-0 text-primary-600 dark:text-primary-400" /><span>{{ $point }}</span></li>
                    @endforeach
                </ul>

                @if (config('site.email') || config('site.telephone') || $whatsapp)
                    <h2 class="mt-10 font-semibold">{{ __('Vous préférez nous écrire directement ?') }}</h2>
                    <ul class="mt-4 space-y-2 text-sm">
                        @if (config('site.email'))<li><a href="mailto:{{ config('site.email') }}" class="text-primary-700 hover:underline dark:text-primary-300">{{ config('site.email') }}</a></li>@endif
                        @if (config('site.telephone'))<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', config('site.telephone')) }}" class="text-primary-700 hover:underline dark:text-primary-300">{{ config('site.telephone') }}</a></li>@endif
                        @if ($whatsapp)<li><a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="text-primary-700 hover:underline dark:text-primary-300">{{ __('Écrire sur WhatsApp') }}</a></li>@endif
                    </ul>
                @endif
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-xl shadow-primary-900/5 dark:border-white/10 dark:bg-gray-900 sm:p-8">
                @if (session('demande_envoyee'))
                    <div role="status" class="py-10 text-center">
                        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-400"><x-site.icone nom="coche" class="h-7 w-7" /></span>
                        <h2 class="mt-5 text-2xl font-bold">{{ __('Merci, votre demande est envoyée') }}</h2>
                        <p class="mt-2 text-gray-600 dark:text-gray-300">{{ __('Nous vous recontactons très vite pour fixer la démonstration.') }}</p>
                        <a href="{{ route('site.accueil') }}" class="{{ \App\Support\Ui::bouton('secondaire') }} mt-8">{{ __('Retour à l\'accueil') }}</a>
                    </div>
                @else
                    <form method="POST" action="{{ route('site.demo.envoyer') }}" class="space-y-5" novalidate>
                        @csrf
                        {{-- Piège à robots : invisible pour les visiteurs --}}
                        <div class="hidden" aria-hidden="true"><label>Site web <input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></div>

                        @if ($errors->any())
                            <x-ui.alerte type="erreur">{{ __('Vérifiez les champs signalés ci-dessous.') }}</x-ui.alerte>
                        @endif

                        @php
                            $lignes = [
                                [['nom', __('Nom et prénom'), 'text', true, 'name'], ['fonction', __('Fonction'), 'text', false, 'organization-title', __('Exemple : directeur, promoteur')]],
                                [['ecole', __('Établissement'), 'text', true, 'organization'], ['effectif', __('Nombre d\'élèves'), 'select', false, null]],
                                [['pays', __('Pays'), 'text', true, 'country-name'], ['ville', __('Ville'), 'text', false, 'address-level2']],
                                [['telephone', __('Téléphone ou WhatsApp'), 'tel', true, 'tel', __('Avec l\'indicatif, par exemple +242')], ['email', __('Adresse e-mail'), 'email', true, 'email']],
                            ];
                        @endphp
                        @foreach ($lignes as $ligne)
                            <div class="grid gap-5 sm:grid-cols-2">
                                @foreach ($ligne as $c)
                                    @php [$nom, $texte, $type, $requis, $auto] = $c; $aide = $c[5] ?? null; @endphp
                                    <div>
                                        <label for="{{ $nom }}" class="{{ $libelle }}">{{ $texte }}@if($requis) <span class="text-red-600" aria-hidden="true">*</span>@endif</label>
                                        @if ($type === 'select')
                                            <select id="{{ $nom }}" name="{{ $nom }}" class="{{ $champ }} mt-1.5">
                                                <option value="">{{ __('Choisir') }}</option>
                                                @foreach (\App\Models\DemandeDemo::EFFECTIFS as $cle => $valeur)
                                                    <option value="{{ $cle }}" @selected(old($nom) === $cle)>{{ __($valeur) }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}" value="{{ old($nom) }}" @if($requis) required aria-required="true" @endif
                                                   @if($auto) autocomplete="{{ $auto }}" @endif @if($aide) placeholder="{{ $aide }}" @endif
                                                   @error($nom) aria-invalid="true" aria-describedby="{{ $nom }}-erreur" @enderror
                                                   class="{{ $champ }} mt-1.5 @error($nom) border-red-500 @enderror">
                                        @endif
                                        @error($nom)<p id="{{ $nom }}-erreur" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                                    </div>
                                @endforeach
                            </div>
                        @endforeach

                        <div>
                            <label for="message" class="{{ $libelle }}">{{ __('Votre message') }}</label>
                            <textarea id="message" name="message" rows="4" maxlength="2000" placeholder="{{ __('Vos besoins, vos questions, le moment qui vous arrange…') }}" class="{{ $champ }} mt-1.5">{{ old('message') }}</textarea>
                        </div>

                        <div>
                            <label class="flex gap-3 text-sm text-gray-600 dark:text-gray-400">
                                <input type="checkbox" name="accord" value="1" @checked(old('accord')) class="mt-0.5 h-4 w-4 flex-shrink-0 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                                <span>{{ __('J\'accepte d\'être recontacté par GEST\'PARC au sujet de ma demande.') }} <a href="{{ route('site.confidentialite') }}" class="text-primary-700 hover:underline dark:text-primary-300">{{ __('Confidentialité') }}</a></span>
                            </label>
                            @error('accord')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <button type="submit" class="{{ \App\Support\Ui::bouton('principal') }} w-full">{{ __('Envoyer ma demande') }}</button>
                        <p class="text-center text-xs text-gray-500 dark:text-gray-400">{{ __('Les champs marqués d\'une étoile sont obligatoires.') }}</p>
                    </form>
                @endif
            </div>
        </div>
    </section>
@endsection
