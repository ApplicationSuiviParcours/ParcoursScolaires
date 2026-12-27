@extends('layouts.site')
@section('titre', __('Demander une démo'))
@section('description', __('Demandez une démonstration gratuite de GEST\'PARC pour votre école. Nous vous recontactons pour vous présenter l\'application.'))

@php
    $champ = 'block w-full border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 transition placeholder:text-gray-400 focus:border-gray-950 focus:outline-none focus:ring-0 dark:border-white/15 dark:bg-white/5 dark:text-gray-100 dark:focus:border-white';
    $libelle = 'block text-sm font-medium text-gray-700 dark:text-gray-300';
    $whatsapp = \App\Support\Site::whatsapp();
    $telephones = \App\Support\Site::telephones();
@endphp

@section('contenu')
    <section class="bg-gray-50 dark:bg-white/[0.02]">
        {{-- Sur téléphone : titre, formulaire, puis les détails. Sur ordinateur : texte à gauche, formulaire à droite. --}}
        <div class="mx-auto grid max-w-7xl gap-x-16 gap-y-10 px-4 pb-20 pt-32 sm:px-6 lg:grid-cols-[1fr_1.25fr] lg:grid-rows-[auto_1fr] lg:px-8 lg:pt-36">
            <div class="lg:col-start-1 lg:row-start-1">
                <h1 data-reveal class="font-display text-[clamp(2.1rem,3.8vw,3.1rem)] font-semibold leading-[1.1] tracking-[-0.025em]">{{ __('Voyons ensemble ce que GEST’PARC peut faire pour votre école') }}</h1>
                <p data-reveal data-delai="120" class="mt-5 text-lg text-gray-600 dark:text-gray-300">{{ __('Laissez vos coordonnées : nous vous recontactons pour fixer un moment. La démonstration est gratuite.') }}</p>
            </div>

            <div class="order-last lg:order-none lg:col-start-1 lg:row-start-2">
                <h2 data-reveal class="font-semibold">{{ __('Pendant la démonstration') }}</h2>
                <ul data-reveal class="mt-4 space-y-3 text-[15px]">
                    @foreach ([__('Nous vous montrons l\'application en direct, sur ordinateur et sur mobile'), __('Nous regardons comment l\'adapter à votre organisation'), __('Nous répondons à vos questions sur la sécurité et les tarifs'), __('Nous préparons avec vous la mise en place')] as $point)
                        <li class="flex gap-3"><x-site.icone nom="coche-rond" class="mt-0.5 h-5 w-5 flex-shrink-0 text-primary-600 dark:text-primary-400" /><span>{{ $point }}</span></li>
                    @endforeach
                </ul>

                @if (config('site.email') || $telephones || $whatsapp)
                    <h2 class="mt-10 font-semibold">{{ __('Vous préférez nous écrire directement ?') }}</h2>
                    <ul class="mt-4 space-y-3 text-[15px]">
                        @foreach ($telephones as $tel)
                            <li><a href="tel:{{ $tel['lien'] }}" class="group inline-flex items-center gap-3 hover:text-primary-700 dark:hover:text-primary-300"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-300"><x-site.icone nom="telephone" class="h-4 w-4" /></span>{{ $tel['affiche'] }}</a></li>
                        @endforeach
                        @if ($whatsapp)
                            <li><a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="group inline-flex items-center gap-3 hover:text-primary-700 dark:hover:text-primary-300"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#25D366]/10 text-[#25D366]"><x-site.icone nom="message" class="h-4 w-4" /></span>{{ __('Écrire sur WhatsApp') }}</a></li>
                        @endif
                        @if (config('site.email'))
                            <li><a href="mailto:{{ config('site.email') }}" class="group inline-flex items-center gap-3 hover:text-primary-700 dark:hover:text-primary-300"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-300"><x-site.icone nom="mail" class="h-4 w-4" /></span>{{ config('site.email') }}</a></li>
                        @endif
                    </ul>
                @endif
            </div>

            <div data-reveal data-delai="150" class="self-start bg-white p-6 shadow-[0_30px_70px_-35px_rgb(15_23_42/.3)] dark:bg-gray-900 sm:p-10 lg:col-start-2 lg:row-span-2 lg:row-start-1">
                @if (session('demande_envoyee'))
                    <div role="status" class="py-10 text-center">
                        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-400"><x-site.icone nom="coche" class="h-7 w-7" /></span>
                        <h2 class="mt-5 text-2xl font-bold">{{ __('Merci, votre demande est envoyée') }}</h2>
                        <p class="mt-2 text-gray-600 dark:text-gray-300">{{ __('Nous vous recontactons très vite pour fixer la démonstration.') }}</p>
                        <a href="{{ route('site.accueil') }}" class="{{ \App\Support\Site::BOUTON_CONTOUR }} mt-8">{{ __('Retour à l\'accueil') }}</a>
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
                                [['nom', __('Nom et prénom'), 'text', true, 'name'], ['ecole', __('Établissement'), 'text', true, 'organization']],
                                [['pays', __('Pays'), 'text', true, 'country-name'], ['effectif', __('Nombre d\'élèves'), 'select', false, null]],
                                [['telephone', __('Téléphone ou WhatsApp'), 'tel', true, 'tel', __('Avec l\'indicatif, par exemple +242')], ['email', __('Adresse e-mail'), 'email', false, 'email', __('Facultatif')]],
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
                                <input type="checkbox" name="accord" value="1" @checked(old('accord')) class="mt-0.5 h-4 w-4 flex-shrink-0 rounded-none border-gray-300 text-primary-600 focus:ring-primary-500">
                                <span>{{ __('J\'accepte d\'être recontacté par GEST’PARC au sujet de ma demande.') }} <a href="{{ route('site.confidentialite') }}" class="text-primary-700 hover:underline dark:text-primary-300">{{ __('Confidentialité') }}</a></span>
                            </label>
                            @error('accord')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <button type="submit" class="{{ \App\Support\Site::BOUTON }} w-full">{{ __('Envoyer ma demande') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></button>
                        <p class="text-center text-xs text-gray-500 dark:text-gray-400">{{ __('Les champs marqués d\'une étoile sont obligatoires.') }}</p>
                    </form>
                @endif
            </div>
        </div>
    </section>
@endsection
