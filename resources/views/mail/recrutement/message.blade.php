<x-courriel>
# {{ __('recrutement.mails.message.titre') }}

{{ __('recrutement.mails.bonjour', ['nom' => $candidature->candidat->nom]) }}

{{ __('recrutement.mails.message.texte', ['offre' => $candidature->offre->tr('titre', $candidature->langue)]) }}

<x-mail::button :url="$url" color="primary">
{{ __('recrutement.mails.message.bouton') }}
</x-mail::button>

{{ __('recrutement.mails.code_rappel') }}
</x-courriel>
