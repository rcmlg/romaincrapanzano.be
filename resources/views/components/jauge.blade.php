@props(['note' => 0, 'surNoir' => false, 'taille' => 200])
@php
    $encre = $surNoir ? '#FFFFFF' : '#141414';
    $vide = $surNoir ? '#3D3D3D' : '#E4E4E4';
    $couleurs = [$encre, '#FDDA24', '#EF3340'];
    $segments = [
        'M202.85,419.58 A172.0,172.0 0 0 1 124.24,366.56',
        'M314.83,417.63 A172.0,172.0 0 0 1 220.24,424.24',
        'M401.86,347.15 A172.0,172.0 0 0 1 331.40,410.59',
    ];
    $id = 'j'.uniqid();
@endphp
<svg xmlns="http://www.w3.org/2000/svg" viewBox="56 56 400 400" width="{{ $taille }}" height="{{ $taille }}">
    <defs>
        <clipPath id="{{ $id }}-d"><circle cx="256" cy="256" r="200"/></clipPath>
        <mask id="{{ $id }}-m" maskUnits="userSpaceOnUse" x="0" y="0" width="512" height="512">
            <rect width="512" height="512" fill="#fff"/>
            <path d="M120.46,361.89 A172.0,172.0 0 1 1 407.87,175.25" stroke="#000" stroke-width="84" fill="none"/>
            <path d="M214.39,422.89 A172.0,172.0 0 0 1 116.85,357.10" stroke="#000" stroke-width="84" fill="none"/>
            <path d="M325.96,413.13 A172.0,172.0 0 0 1 208.59,421.34" stroke="#000" stroke-width="84" fill="none"/>
            <path d="M407.87,336.75 A172.0,172.0 0 0 1 320.43,415.48" stroke="#000" stroke-width="84" fill="none"/>
        </mask>
    </defs>
    <g clip-path="url(#{{ $id }}-d)">
        <path d="M172.00,430.00 L172.00,158.00 L316.00,262.00 L460.00,158.00 L460.00,430.00 L404.00,430.00 L404.00,267.52 L316.00,331.08 L228.00,267.52 L228.00,430.00 Z" fill="{{ $encre }}" mask="url(#{{ $id }}-m)"/>
    </g>
    <path d="M113.41,352.18 A172.0,172.0 0 1 1 401.86,164.85" stroke="{{ $encre }}" stroke-width="56" fill="none"/>
    @foreach ($segments as $i => $d)
        <path d="{{ $d }}" stroke="{{ $i < $note ? $couleurs[$i] : $vide }}" stroke-width="56" fill="none"/>
    @endforeach
</svg>
