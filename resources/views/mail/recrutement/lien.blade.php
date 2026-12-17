<x-courriel>
# {{ __($confirmation ? 'recrutement.mails.lien.titre_confirmation' : 'recrutement.mails.lien.titre') }}

{{ __('recrutement.mails.bonjour', ['nom' => $candidat->nom]) }}

{{ __($confirmation ? 'recrutement.mails.lien.texte_confirmation' : 'recrutement.mails.lien.texte') }}

<x-mail::button :url="$url" color="primary">
{{ __('recrutement.mails.lien.bouton') }}
</x-mail::button>

{{ __('recrutement.mails.lien.prive') }}

{{ __('recrutement.mails.lien.remplace') }}
</x-courriel>
