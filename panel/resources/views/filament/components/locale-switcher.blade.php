@php
    $currentLocale = app()->getLocale();
    $languages = \App\Filament\Pages\UserProfile::availableLanguages();
@endphp
<form method="POST" action="{{ route('rivocp.locale.update') }}" class="flex items-center mr-2">
    @csrf
    <select
        name="locale"
        onchange="this.form.submit()"
        aria-label="Language"
        class="rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-2.5 py-1 text-xs font-medium text-gray-700 dark:text-gray-200 shadow-sm focus:border-sky-500 focus:ring-sky-500 cursor-pointer"
    >
        @foreach($languages as $code => $label)
            <option value="{{ $code }}" @selected($currentLocale === $code)>{{ strtoupper($code) }} · {{ $label }}</option>
        @endforeach
    </select>
</form>
