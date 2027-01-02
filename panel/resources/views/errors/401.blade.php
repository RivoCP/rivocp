@php $isDe = str_starts_with(strtolower((string) app()->getLocale()), 'de'); @endphp
@extends('errors.layout', [
    'code' => '401',
    'title' => $isDe ? 'Anmeldung erforderlich' : 'Authentication Required',
    'message' => $isDe
        ? 'Deine Sitzung ist nicht authentifiziert. Bitte melde dich erneut im RivoCP-Panel an.'
        : 'Your session is not authenticated. Please sign in to the RivoCP panel again.',
    'accent' => '#f59e0b',
    'accentSoft' => 'rgba(245, 158, 11, 0.14)',
    'accentGlow' => 'rgba(245, 158, 11, 0.34)',
])
@section('icon')
    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
@endsection
