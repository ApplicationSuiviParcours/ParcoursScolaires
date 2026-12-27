{{-- Couleur de l'école et thème, avant tout affichage pour éviter un éclair blanc --}}
@php $ecoleCourante = \App\Models\Etablissement::courant(); @endphp
<style>{!! \App\Support\Palette::css($ecoleCourante->couleurPrincipale()) !!}</style>
<meta name="theme-color" content="{{ \App\Support\Palette::hex($ecoleCourante->couleurPrincipale(), 600) }}">
<script>
    // Thème choisi par l'utilisateur sur cet appareil : « light », « dark », ou rien pour suivre l'appareil.
    (function () {
        var choix = localStorage.getItem('color-theme');
        var sombre = choix === 'dark' || (choix !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', sombre);
    })();
</script>
