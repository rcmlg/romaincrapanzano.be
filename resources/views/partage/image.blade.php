@php($story = $format === 'story')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<style>
    @foreach ([500, 600, 700] as $graisse)
    @font-face {
        font-family: 'Poppins';
        font-weight: {{ $graisse }};
        src: url(data:font/woff2;base64,{{ base64_encode(file_get_contents(resource_path("fonts/poppins-{$graisse}.woff2"))) }}) format('woff2');
    }
    @endforeach

    * { margin: 0; padding: 0; box-sizing: border-box; }
    html, body { width: {{ $largeur }}px; height: {{ $hauteur }}px; }
    body {
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        color: #141414;
        background: #fff;
        overflow: hidden;
        display: flex;
        flex-direction: {{ $story ? 'column' : 'row' }};
    }
    .visuel {
        position: relative;
        flex: none;
        width: {{ $story ? $largeur : 600 }}px;
        height: {{ $story ? 800 : $hauteur }}px;
        background: #efefef;
        overflow: hidden;
    }
    .visuel img { width: 100%; height: 100%; object-fit: contain; display: block; }
    .visuel .vide { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; }
    .visuel .disque { position: absolute; top: -18%; right: -14%; width: 58%; aspect-ratio: 1; border-radius: 50%; background: #FDDA24; }
    .texte {
        flex: 1;
        display: flex; flex-direction: column;
        padding: {{ $story ? '56px 72px 64px' : '48px 56px' }};
        min-width: 0;
    }
    .logo { height: {{ $story ? 84 : 48 }}px; width: auto; align-self: flex-start; }
    .surtitre {
        margin-top: {{ $story ? 48 : 36 }}px;
        font-weight: 600; text-transform: uppercase; letter-spacing: .16em;
        font-size: {{ $story ? 28 : 16 }}px; color: #7a7a7a;
    }
    .titre {
        margin-top: {{ $story ? 18 : 12 }}px;
        font-weight: 600; text-transform: uppercase; letter-spacing: .06em; line-height: 1;
        font-size: {{ $story ? 84 : 50 }}px;
        display: -webkit-box; -webkit-line-clamp: {{ $story ? 3 : 2 }}; -webkit-box-orient: vertical; overflow: hidden;
    }
    .note { margin-top: {{ $story ? 40 : 28 }}px; display: flex; align-items: center; gap: {{ $story ? 32 : 20 }}px; }
    .note .niveau { font-weight: 700; text-transform: uppercase; letter-spacing: .1em; font-size: {{ $story ? 52 : 28 }}px; line-height: 1.05; }
    .note .sur { font-size: {{ $story ? 28 : 16 }}px; color: #7a7a7a; margin-top: 6px; }
    .accroche {
        margin-top: {{ $story ? 44 : 24 }}px;
        font-size: {{ $story ? 40 : 22 }}px; line-height: 1.35;
        display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
    }
    .pied {
        margin-top: auto;
        display: flex; align-items: center; justify-content: space-between;
        border-top: {{ $story ? 4 : 2 }}px solid #141414;
        padding-top: {{ $story ? 28 : 16 }}px;
        font-weight: 600; text-transform: uppercase; letter-spacing: .14em;
        font-size: {{ $story ? 26 : 14 }}px;
    }
    .pied .points { display: flex; gap: 8px; }
    .pied .points span { width: {{ $story ? 18 : 10 }}px; height: {{ $story ? 18 : 10 }}px; display: block; }
</style>
</head>
<body>
    <div class="visuel">
        @if ($photo)
            <img src="{{ $photo }}" alt="">
        @else
            <div class="disque"></div>
            <div class="vide"><x-jauge :note="$avancement" :taille="$story ? 440 : 340" /></div>
        @endif
    </div>

    <div class="texte">
        <img class="logo" src="{{ $logo }}" alt="">
        <p class="surtitre">{{ $surtitre }}</p>
        <h1 class="titre">{{ $nom }}</h1>
        <div class="note">
            <x-jauge :note="$avancement" :taille="$story ? 180 : 104" />
            <div>
                <p class="niveau">{{ $niveau }}</p>
                <p class="sur">{{ trans('site.commun.niveau_sur', ['niveau' => $avancement, 'max' => config('avancement.max')]) }}{{ $etat ? ' · '.$etat : '' }}</p>
            </div>
        </div>
        <p class="accroche">{{ $accroche }}</p>
        <div class="pied">
            <span>{{ $story ? trans('site.partage.projet_complet').' ' : '' }}{{ $domaine }}</span>
            <span class="points"><span style="background:#141414"></span><span style="background:#FDDA24"></span><span style="background:#EF3340"></span></span>
        </div>
    </div>
</body>
</html>
