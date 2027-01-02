@php $isDe = str_starts_with(strtolower((string) app()->getLocale()), 'de'); @endphp
@extends('errors.layout', [
    'code' => '419',
    'title' => $isDe ? 'Sitzung abgelaufen' : 'Session Expired',
    'message' => $isDe
        ? 'Dein Sicherheitstoken (CSRF) ist abgelaufen. Lade die Seite einfach neu und versuche es erneut.'
        : 'Your security token (CSRF) has expired. Simply reload the page and try again.',
    'accent' => '#f59e0b',
    'accentSoft' => 'rgba(245, 158, 11, 0.14)',
    'accentGlow' => 'rgba(245, 158, 11, 0.34)',
])
@section('icon')
    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
@endsection
