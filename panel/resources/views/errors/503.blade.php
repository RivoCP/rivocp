@php $isDe = str_starts_with(strtolower((string) app()->getLocale()), 'de'); @endphp
@extends('errors.layout', [
    'code' => '503',
    'title' => $isDe ? 'Wartungsmodus / Dienst nicht verfügbar' : 'Service Unavailable',
    'message' => $isDe
        ? 'RivoCP führt gerade ein Update oder eine Wartung durch. Die Oberfläche ist in wenigen Sekunden wieder erreichbar.'
        : 'RivoCP is currently performing an update or maintenance. The panel will be back online shortly.',
    'accent' => '#10b981',
    'accentSoft' => 'rgba(16, 185, 129, 0.14)',
    'accentGlow' => 'rgba(16, 185, 129, 0.34)',
])
@section('icon')
    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
@endsection
