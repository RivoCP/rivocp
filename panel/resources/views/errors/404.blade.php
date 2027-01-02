@php $isDe = str_starts_with(strtolower((string) app()->getLocale()), 'de'); @endphp
@extends('errors.layout', [
    'code' => '404',
    'title' => $isDe ? 'Seite nicht gefunden' : 'Page Not Found',
    'message' => $isDe
        ? 'Die angeforderte Ressource existiert nicht, wurde verschoben oder das zugehörige Modul ist deaktiviert.'
        : 'The requested resource does not exist, has been moved, or its module is currently disabled.',
    'accent' => '#0ea5e9',
    'accentSoft' => 'rgba(14, 165, 233, 0.14)',
    'accentGlow' => 'rgba(14, 165, 233, 0.34)',
])
@section('icon')
    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
@endsection
