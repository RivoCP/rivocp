<style>
    /* =========================================================================
       RivoCP × Shadcn/UI Aesthetic Polish for Filament 5 (Light & Dark Mode)
       Paired with openplain/filament-shadcn-theme (Color::Default + Zinc gray)
       ========================================================================= */

    /* 1. Crisp Shadcn surfaces, subtle hairline borders, softer elevation */
    .fi-section,
    .fi-ta-ctn,
    .fi-wi-stats-overview-stat,
    .fi-simple-main {
        border-radius: 0.625rem !important;
        box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.04) !important;
    }

    .fi-sidebar {
        border-inline-end: 1px solid rgb(228 228 231 / 0.85);
        background-color: rgb(250 250 250);
    }

    .dark .fi-sidebar {
        border-inline-end: 1px solid rgb(39 39 42 / 0.9);
        background-color: rgb(9 9 11);
    }

    .fi-topbar > nav {
        backdrop-filter: blur(10px);
        background-color: rgb(255 255 255 / 0.82);
        border-bottom: 1px solid rgb(228 228 231 / 0.85);
        box-shadow: none !important;
    }

    .dark .fi-topbar > nav {
        background-color: rgb(9 9 11 / 0.82);
        border-bottom: 1px solid rgb(39 39 42 / 0.9);
    }

    /* 2. Refined Sidebar Navigation items & active state */
    .fi-sidebar-item-btn {
        border-radius: 0.45rem;
        padding-block: 0.45rem;
        transition: background-color 120ms ease, color 120ms ease;
    }

    .fi-sidebar-group-label {
        font-size: 0.7rem;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        opacity: 0.65;
    }

    /* 3. Crisp inputs, buttons & badges */
    .fi-input-wrp,
    .fi-btn {
        border-radius: 0.45rem;
    }

    /* 4. Full-width Dashboard & Tables, centered 64rem Create/Edit/View & Settings forms */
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

    /* 5. Crisp brand alignment with RivoCP logo */
    .fi-logo {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }
</style>

