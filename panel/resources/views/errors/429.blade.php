@php $isDe = str_starts_with(strtolower((string) app()->getLocale()), 'de'); @endphp
@extends('errors.layout', [
    'code' => '429',
    'title' => $isDe ? 'Zu viele Anfragen' : 'Too Many Requests',
    'message' => $isDe
        ? 'Der Rate-Limiter hat vorübergehend gegriffen. Bitte warte einen kurzen Moment und lade dann neu.'
        : 'You have hit the temporary rate limit. Please wait a moment and try again.',
    'accent' => '#f97316',
    'accentSoft' => 'rgba(249, 115, 22, 0.14)',
    'accentGlow' => 'rgba(249, 115, 22, 0.34)',
])
@section('icon')
    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>
@endsection
