<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{ $slot }}

<x-slot:footer>
<x-mail::footer>
{{ __('recrutement.mails.pied') }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
