<x-courriel>
# {{ __('recrutement.mails.decision.titre') }}

{{ __('recrutement.mails.bonjour', ['nom' => $candidature->candidat->nom]) }}

{{ __('recrutement.mails.decision.'.$candidature->statut->value, ['offre' => $candidature->offre->tr('titre', $candidature->langue)]) }}

@if ($mot)
<x-mail::panel>
{{ $mot }}
</x-mail::panel>
@endif

<x-mail::button :url="$url" color="primary">
{{ __('recrutement.mails.decision.bouton') }}
</x-mail::button>

{{ __('recrutement.mails.decision.conservation', ['mois' => config('site.candidat.conservation_mois')]) }}
</x-courriel>
