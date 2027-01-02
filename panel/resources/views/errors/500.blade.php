@php $isDe = str_starts_with(strtolower((string) app()->getLocale()), 'de'); @endphp
@extends('errors.layout', [
    'code' => '500',
    'title' => $isDe ? 'Interner Serverfehler' : 'Internal Server Error',
    'message' => $isDe
        ? 'Beim Verarbeiten der Anfrage ist ein unerwarteter Fehler aufgetreten. Details wurden im Server-Log protokolliert.'
        : 'An unexpected error occurred while handling your request. Technical details have been recorded in the server log.',
    'accent' => '#ef4444',
    'accentSoft' => 'rgba(239, 68, 68, 0.14)',
    'accentGlow' => 'rgba(239, 68, 68, 0.34)',
])
@section('icon')
    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="8" x="2" y="2" rx="2" ry="2"/><rect width="20" height="8" x="2" y="14" rx="2" ry="2"/><line x1="6" x2="6.01" y1="6" y2="6"/><line x1="6" x2="6.01" y1="18" y2="18"/></svg>
@endsection
