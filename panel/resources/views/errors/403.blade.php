@php $isDe = str_starts_with(strtolower((string) app()->getLocale()), 'de'); @endphp
@extends('errors.layout', [
    'code' => '403',
    'title' => $isDe ? 'Zugriff verweigert' : 'Access Forbidden',
    'message' => $isDe
        ? 'Du besitzt nicht die erforderlichen Berechtigungen für diese Seite oder Aktion.'
        : 'You do not have the required permissions to view this page or perform this action.',
    'accent' => '#ef4444',
    'accentSoft' => 'rgba(239, 68, 68, 0.14)',
    'accentGlow' => 'rgba(239, 68, 68, 0.34)',
])
@section('icon')
    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m14.5 9.5-5 5"/><path d="m9.5 9.5 5 5"/></svg>
@endsection
