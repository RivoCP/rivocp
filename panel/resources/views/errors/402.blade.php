@php $isDe = str_starts_with(strtolower((string) app()->getLocale()), 'de'); @endphp
@extends('errors.layout', [
    'code' => '402',
    'title' => $isDe ? 'Kontingent oder Zahlung erforderlich' : 'Payment Required',
    'message' => $isDe
        ? 'Diese Funktion erfordert ein aktives Paket oder erweitertes Kontingent.'
        : 'This action requires an active plan or additional quota.',
    'accent' => '#8b5cf6',
    'accentSoft' => 'rgba(139, 92, 246, 0.14)',
    'accentGlow' => 'rgba(139, 92, 246, 0.34)',
])
@section('icon')
    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
@endsection
