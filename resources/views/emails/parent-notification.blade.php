<x-mail::message>
# {{ $title }}

{{ $greeting }}

@foreach ($lines as $line)
{{ $line }}

@endforeach

@if ($actionText && $actionUrl)
<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>
@endif

Thank you,<br>
{{ config('app.name', 'NeuroLearn') }}
</x-mail::message>
