<x-courriel>
# {{ __('recrutement.mails.code.titre') }}

{{ __('recrutement.mails.bonjour', ['nom' => $candidat->nom]) }}

{{ __('recrutement.mails.code.texte', ['minutes' => config('site.candidat.code_minutes')]) }}

<x-mail::panel>
<span style="font-size: 28px; font-weight: 700; letter-spacing: 6px;">{{ $code }}</span>
</x-mail::panel>

{{ __('recrutement.mails.code.ignorer') }}
</x-courriel>
