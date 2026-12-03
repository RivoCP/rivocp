@if(session()->has('rivocp_impersonator_id') && auth()->check())
    <form method="POST" action="{{ route('rivocp.impersonation.leave') }}" class="flex items-center gap-2 mr-3">
        @csrf
        <span class="inline-flex items-center gap-1.5 rounded-md bg-amber-500/15 px-2.5 py-1 text-xs font-medium text-amber-700 dark:text-amber-300 ring-1 ring-inset ring-amber-500/30">
            Impersonating: <strong>{{ auth()->user()->username }}</strong>
        </span>
        <button type="submit" class="inline-flex items-center rounded-md bg-amber-600 px-2.5 py-1 text-xs font-semibold text-white shadow-sm hover:bg-amber-500">
            Return to Admin
        </button>
    </form>
@endif
