/*
 |--------------------------------------------------------------------------
 | JOURNIFY — PHASE 2 authentication behaviours
 |--------------------------------------------------------------------------
 | Progressive enhancement only. Every form works without JavaScript; these
 | handlers add the affordances the design specifies but HTML alone cannot
 | express:
 |
 |   1. Password visibility toggle ("Icon Button / eye" in every password
 |      field of the auth frames).
 |   2. Submit-in-flight state — the design's `Button / {variant} / submitting`
 |      variant, which swaps the leading icon for a spinner and disables the
 |      control so a request cannot be sent twice.
 |
 | No credential value is read, stored, or transmitted here.
 */

const ICON_EYE = '<path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/>';
const ICON_EYE_OFF = '<path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.5 13.5 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="m2 2 20 20"/>';

function svg(paths, size) {
    return `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${paths}</svg>`;
}

function initPasswordToggles(root) {
    root.querySelectorAll('[data-password-toggle]').forEach((button) => {
        // Guard against double-binding when the DOM is re-scanned after a
        // validation round-trip renders the form again.
        if (button.dataset.bound === 'true') return;
        button.dataset.bound = 'true';

        button.addEventListener('click', () => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            if (!input) return;

            const revealed = input.type === 'text';
            input.type = revealed ? 'password' : 'text';

            // Keep the accessible name describing the resulting action, and
            // keep pressed state in sync for assistive technology.
            const label = revealed ? button.dataset.labelShow : button.dataset.labelHide;
            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);
            button.setAttribute('aria-pressed', revealed ? 'false' : 'true');
            button.innerHTML = svg(revealed ? ICON_EYE : ICON_EYE_OFF, button.dataset.iconSize || 18);
        });
    });
}

function initSubmitStates(root) {
    root.querySelectorAll('form[data-auth-form]').forEach((form) => {
        if (form.dataset.bound === 'true') return;
        form.dataset.bound = 'true';

        form.addEventListener('submit', () => {
            // Let the browser run constraint validation first; only reflect the
            // in-flight state once the submission is actually proceeding.
            if (!form.checkValidity()) return;

            const submit = form.querySelector('[data-submit]');
            if (!submit) return;

            submit.disabled = true;
            submit.setAttribute('aria-busy', 'true');

            const spinner = submit.querySelector('[data-submit-icon]');
            const label = submit.querySelector('[data-submit-label]');

            if (spinner) {
                spinner.dataset.original = spinner.dataset.original || spinner.innerHTML;
                spinner.innerHTML = svg('<path d="M21 12a9 9 0 1 1-6.219-8.56"/>', spinner.dataset.iconSize || 18);
                spinner.classList.add('animate-spin');
            }

            if (label && label.dataset.pending) {
                label.textContent = label.dataset.pending;
            }
        });
    });
}

function initAll() {
    initPasswordToggles(document);
    initSubmitStates(document);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
} else {
    initAll();
}

// Re-run after a soft navigation if the app ever adopts one.
document.addEventListener('journify:refresh', initAll);
