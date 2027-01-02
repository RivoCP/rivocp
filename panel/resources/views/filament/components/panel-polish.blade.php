<style>
    /* Full-width Dashboard & Tables, centered 64rem Create/Edit/View & Settings forms */
    .fi-resource-create-record-page .fi-header,
    .fi-resource-edit-record-page .fi-header,
    .fi-resource-view-record-page .fi-header,
    .fi-page-create-record .fi-header,
    .fi-page-edit-record .fi-header,
    .fi-resource-create-record-page .fi-page-content,
    .fi-resource-edit-record-page .fi-page-content,
    .fi-resource-view-record-page .fi-page-content,
    .fi-page-create-record .fi-page-content,
    .fi-page-edit-record .fi-page-content {
        width: 100%;
        max-width: 64rem;
        margin-inline: auto;
    }

    .fi-page-content > form,
    .fi-sc-form {
        width: 100%;
        max-width: 64rem;
        margin-inline: auto;
    }

    /* Full comfortable width when a vertical-tabbed workspace (e.g. Website/Server/Panel Settings/Profile/WebFTP) is rendered */
    .fi-page:has(.rivo-website-tabs) .fi-header,
    .fi-page:has(.rivo-website-tabs) .fi-page-content,
    .fi-page:has(.rivo-website-tabs) .fi-page-content > form,
    .fi-page:has(.rivo-website-tabs) .fi-sc-form,
    .fi-resource-edit-record-page:has(.rivo-website-tabs) .fi-header,
    .fi-resource-edit-record-page:has(.rivo-website-tabs) .fi-page-content,
    .fi-resource-edit-record-page:has(.rivo-website-tabs) .fi-page-content > form,
    .fi-resource-edit-record-page:has(.rivo-website-tabs) .fi-sc-form,
    .fi-resource-create-record-page:has(.rivo-website-tabs) .fi-header,
    .fi-resource-create-record-page:has(.rivo-website-tabs) .fi-page-content,
    .fi-resource-create-record-page:has(.rivo-website-tabs) .fi-page-content > form,
    .fi-resource-create-record-page:has(.rivo-website-tabs) .fi-sc-form {
        max-width: 100%;
    }

    /* Modern crisp geometry: replace oversized pill capsules on form inputs, selects & buttons with clean 8px corners */
    .fi-input-wrp {
        border-radius: 0.5rem !important;
    }

    .fi-btn {
        border-radius: 0.5rem !important;
    }

    /* Global Sticky Save Bar across all Filament Resource Forms & Custom Settings Forms */
    .fi-form-actions,
    .fi-page-content form[wire\:submit="save"] > .flex.justify-end,
    .fi-page-content form[wire\:submit="save"] > div:last-child:has(button[type="submit"]) {
        position: sticky;
        bottom: 0.75rem;
        z-index: 30;
        padding: 0.75rem 1rem;
        border-radius: 0.75rem;
        border: 1px solid rgba(148, 163, 184, 0.28);
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(12px);
        box-shadow: 0 10px 28px -8px rgba(15, 23, 42, 0.18);
        margin-top: 1.25rem;
    }

    .dark .fi-form-actions,
    .dark .fi-page-content form[wire\:submit="save"] > .flex.justify-end,
    .dark .fi-page-content form[wire\:submit="save"] > div:last-child:has(button[type="submit"]) {
        background: rgba(15, 23, 42, 0.90);
        border-color: rgba(148, 163, 184, 0.22);
        box-shadow: 0 12px 30px -8px rgba(2, 6, 23, 0.55);
    }

    /* Polished Vertical Tabs Settings Layout (.rivo-website-tabs) */
    .rivo-website-tabs.fi-sc-tabs.fi-vertical {
        border-radius: 0.75rem !important;
        overflow: hidden;
        border: 1px solid rgba(148, 163, 184, 0.24);
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    }

    .rivo-website-tabs .fi-tabs {
        min-width: 250px;
        width: 265px;
        flex-shrink: 0;
        background: #f8fafc;
        border-radius: 0 !important;
        border-right: 1px solid rgba(148, 163, 184, 0.22);
        padding: 0.75rem 0.625rem !important;
        gap: 0.25rem !important;
        box-shadow: none !important;
    }

    .dark .rivo-website-tabs .fi-tabs {
        background: rgba(15, 23, 42, 0.55);
        border-right-color: rgba(148, 163, 184, 0.16);
    }

    .rivo-website-tabs .fi-tabs-item {
        width: 100%;
        border-radius: 0.5rem !important;
        padding: 0.55rem 0.75rem !important;
        font-weight: 500;
        justify-content: flex-start;
        white-space: nowrap;
        transition: background-color 140ms ease, color 140ms ease;
    }

    .rivo-website-tabs .fi-tabs-item .fi-badge {
        margin-left: auto;
    }

    .rivo-website-tabs .fi-tabs-item.fi-active {
        background: rgba(16, 185, 129, 0.12) !important;
        color: #047857 !important;
        font-weight: 600;
        box-shadow: inset 3px 0 0 #10b981;
    }

    .dark .rivo-website-tabs .fi-tabs-item.fi-active {
        background: rgba(16, 185, 129, 0.18) !important;
        color: #6ee7b7 !important;
        box-shadow: inset 3px 0 0 #10b981;
    }

    .rivo-website-tabs .fi-tabs-item.fi-active .fi-icon,
    .rivo-website-tabs .fi-tabs-item.fi-active svg {
        color: #059669 !important;
    }

    .dark .rivo-website-tabs .fi-tabs-item.fi-active .fi-icon,
    .dark .rivo-website-tabs .fi-tabs-item.fi-active svg {
        color: #34d399 !important;
    }

    .rivo-website-tabs .fi-sc-tabs-tab {
        padding: 1.25rem 1.25rem !important;
        min-width: 0;
        flex: 1 1 0%;
    }

    /* Compact table cell padding inside Website Manager tabs so embedded DNS/DB/FTP tables fit without horizontal scrollbars */
    .rivo-website-tabs .fi-ta-cell,
    .rivo-website-tabs .fi-ta-header-cell {
        padding-inline: 0.65rem !important;
    }

    /* Clean subtle nested sections inside vertical tabs */
    .rivo-website-tabs .fi-section {
        border-radius: 0.625rem !important;
        box-shadow: none !important;
        border: 1px solid rgba(148, 163, 184, 0.22) !important;
    }

    /* Crisp brand alignment with RivoCP logo */
    .fi-logo {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    /* Self-hosted FontAwesome status badges & feature chips */
    .rivo-fa-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 9px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.4;
        white-space: nowrap;
        border: 1px solid transparent;
    }

    .rivo-fa-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 1px 7px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        line-height: 1.5;
        white-space: nowrap;
        border: 1px solid transparent;
    }

    .rivo-tone-emerald { background: rgba(16, 185, 129, 0.12); color: #047857; border-color: rgba(16, 185, 129, 0.28); }
    .rivo-tone-sky     { background: rgba(14, 165, 233, 0.12); color: #0369a1; border-color: rgba(14, 165, 233, 0.28); }
    .rivo-tone-violet  { background: rgba(139, 92, 246, 0.12); color: #6d28d9; border-color: rgba(139, 92, 246, 0.28); }
    .rivo-tone-indigo  { background: rgba(99, 102, 241, 0.12); color: #4338ca; border-color: rgba(99, 102, 241, 0.28); }
    .rivo-tone-teal    { background: rgba(20, 184, 166, 0.12); color: #0f766e; border-color: rgba(20, 184, 166, 0.28); }
    .rivo-tone-cyan    { background: rgba(6, 182, 212, 0.12);  color: #0e7490; border-color: rgba(6, 182, 212, 0.28); }
    .rivo-tone-amber   { background: rgba(245, 158, 11, 0.14); color: #b45309; border-color: rgba(245, 158, 11, 0.30); }
    .rivo-tone-red     { background: rgba(239, 68, 68, 0.12);  color: #b91c1c; border-color: rgba(239, 68, 68, 0.28); }
    .rivo-tone-gray,
    .rivo-tone-slate   { background: rgba(100, 116, 139, 0.10); color: #475569; border-color: rgba(100, 116, 139, 0.22); }

    .dark .rivo-tone-emerald { background: rgba(16, 185, 129, 0.18); color: #6ee7b7; border-color: rgba(16, 185, 129, 0.35); }
    .dark .rivo-tone-sky     { background: rgba(14, 165, 233, 0.18); color: #7dd3fc; border-color: rgba(14, 165, 233, 0.35); }
    .dark .rivo-tone-violet  { background: rgba(139, 92, 246, 0.18); color: #c4b5fd; border-color: rgba(139, 92, 246, 0.35); }
    .dark .rivo-tone-indigo  { background: rgba(99, 102, 241, 0.18); color: #a5b4fc; border-color: rgba(99, 102, 241, 0.35); }
    .dark .rivo-tone-teal    { background: rgba(20, 184, 166, 0.18); color: #5eead4; border-color: rgba(20, 184, 166, 0.35); }
    .dark .rivo-tone-cyan    { background: rgba(6, 182, 212, 0.18);  color: #67e8f9; border-color: rgba(6, 182, 212, 0.35); }
    .dark .rivo-tone-amber   { background: rgba(245, 158, 11, 0.18); color: #fcd34d; border-color: rgba(245, 158, 11, 0.35); }
    .dark .rivo-tone-red     { background: rgba(239, 68, 68, 0.18);  color: #fca5a5; border-color: rgba(239, 68, 68, 0.35); }
    .dark .rivo-tone-gray,
    .dark .rivo-tone-slate   { background: rgba(148, 163, 184, 0.14); color: #cbd5e1; border-color: rgba(148, 163, 184, 0.28); }

    /* Modern RivoCP Sidebar: slim auto-hiding scrollbar, smooth hover-slide, left accent bar & active elevation */
    .fi-sidebar-nav {
        scrollbar-width: thin;
        scrollbar-color: transparent transparent;
        transition: scrollbar-color 200ms ease;
    }

    .fi-sidebar-nav:hover {
        scrollbar-color: rgba(148, 163, 184, 0.42) transparent;
    }

    .fi-sidebar-nav::-webkit-scrollbar {
        width: 5px;
    }

    .fi-sidebar-nav::-webkit-scrollbar-track {
        background: transparent;
    }

    .fi-sidebar-nav::-webkit-scrollbar-thumb {
        background: transparent;
        border-radius: 9999px;
        transition: background-color 200ms ease;
    }

    .fi-sidebar-nav:hover::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.42);
    }

    .dark .fi-sidebar-nav:hover::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.28);
    }

    .fi-sidebar-item-btn {
        position: relative;
        overflow: hidden;
        border-radius: 0.55rem !important;
        transition:
            transform 170ms cubic-bezier(0.22, 1, 0.36, 1),
            background-color 170ms ease,
            box-shadow 190ms ease,
            color 170ms ease !important;
    }

    .fi-sidebar-item-btn::before {
        content: "";
        position: absolute;
        left: 0;
        top: 22%;
        bottom: 22%;
        width: 3px;
        border-radius: 0 9999px 9999px 0;
        background: currentColor;
        opacity: 0;
        transform: scaleY(0.35);
        transition: transform 190ms cubic-bezier(0.22, 1, 0.36, 1), opacity 170ms ease;
    }

    .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover {
        transform: translateX(3px);
        background-color: rgba(15, 23, 42, 0.055) !important;
    }

    .dark .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover {
        background-color: rgba(255, 255, 255, 0.065) !important;
    }

    .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover::before {
        opacity: 0.45;
        transform: scaleY(1);
    }

    .fi-sidebar-item-btn .fi-sidebar-item-icon {
        transition: transform 180ms cubic-bezier(0.22, 1, 0.36, 1), color 170ms ease;
    }

    .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover .fi-sidebar-item-icon {
        transform: scale(1.08);
    }

    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        box-shadow: 0 6px 16px -6px rgba(15, 23, 42, 0.32), 0 2px 6px -2px rgba(15, 23, 42, 0.14);
    }

    .dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        box-shadow: 0 6px 18px -6px rgba(0, 0, 0, 0.55), inset 0 1px 0 rgba(255, 255, 255, 0.08);
    }

    .fi-sidebar-item-label {
        white-space: nowrap;
        text-overflow: ellipsis;
    }

    .fi-sidebar-group-btn {
        transition: color 150ms ease, opacity 150ms ease;
    }

    .fi-sidebar-group-btn svg {
        transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
    }
</style>
<script>
    (() => {
        if (window.__rivoInfoModalUnloadGuard) return;
        window.__rivoInfoModalUnloadGuard = true;

        // Track actual user-initiated edits so Filament's unsavedChangesAlerts() ONLY prompts
        // when the user genuinely modified a form field (never on hydration, autofill, or read-only pages/modals).
        let hasRealUserEdits = false;
        let isSubmitting = false;

        const isEditableTarget = (el) => {
            if (!el || !(el instanceof Element)) return false;
            if (el.closest('[data-no-unsaved-guard]')) return false;
            if (el.matches('input:not([type="hidden"]):not([type="search"]), select, textarea, [contenteditable="true"]')) {
                return !el.disabled && !el.readOnly;
            }
            if (el.closest('[role="switch"], .fi-fo-toggle, .fi-fo-checkbox-list, .fi-fo-radio, .fi-fo-rich-editor, .fi-fo-markdown-editor')) {
                return true;
            }
            return false;
        };

        const markDirty = (e) => {
            if (!e.isTrusted) return;
            if (isEditableTarget(e.target)) {
                hasRealUserEdits = true;
            }
        };

        document.addEventListener('input', markDirty, true);
        document.addEventListener('change', markDirty, true);
        document.addEventListener('click', (e) => {
            if (!e.isTrusted) return;
            if (e.target?.closest?.('button[type="submit"], [wire\\:click*="save"], [wire\\:click*="create"]')) {
                isSubmitting = true;
                hasRealUserEdits = false;
                setTimeout(() => { isSubmitting = false; }, 3000);
                return;
            }
            if (e.target?.closest?.('[role="switch"], .fi-fo-toggle')) {
                hasRealUserEdits = true;
            }
        }, true);

        document.addEventListener('submit', () => {
            isSubmitting = true;
            hasRealUserEdits = false;
            setTimeout(() => { isSubmitting = false; }, 3000);
        }, true);

        document.addEventListener('livewire:navigated', () => {
            hasRealUserEdits = false;
            isSubmitting = false;
        });

        window.addEventListener('beforeunload', (e) => {
            if (isSubmitting || !hasRealUserEdits) {
                e.stopImmediatePropagation();
            }
        }, true);
    })();
</script>
