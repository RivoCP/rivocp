@php
    $currentTheme = \App\Support\PanelTheme::resolve();
    $themes = \App\Support\PanelTheme::themes();
@endphp
<form method="POST" action="{{ route('rivocp.theme.update') }}" class="flex items-center mr-2">
    @csrf
    <select
        name="theme"
        onchange="this.form.submit()"
        aria-label="UI Theme"
        title="UI Theme"
        class="rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-2.5 py-1 text-xs font-medium text-gray-700 dark:text-gray-200 shadow-sm focus:border-primary-500 focus:ring-primary-500 cursor-pointer"
    >
        @foreach($themes as $key => $meta)
            <option value="{{ $key }}" @selected($currentTheme === $key)>Theme: {{ $meta['label'] }}</option>
        @endforeach
    </select>
</form>
