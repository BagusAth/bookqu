// Ties every error the server sent back to its field, so a screen reader reads it with the field, and moves focus to
// the first one (BQ-211). `x-owner.field-error` names the field; forms that already did this by hand stay as they are.
function fieldOf(error) {
    const name = error.dataset.fieldError.replace(/\.(\w+)/g, '[$1]').replace(/\[\*\]$/, '');
    const scope = error.closest('form') ?? document;
    const fields = [...scope.querySelectorAll(`[name="${CSS.escape(name)}"], [name="${CSS.escape(name)}[]"]`)];
    return fields.find((field) => field.type !== 'hidden' && !field.disabled) ?? null;
}

export function linkFieldErrors(root = document) {
    let first = null;
    root.querySelectorAll('[data-field-error]').forEach((error, index) => {
        if (error.getClientRects().length === 0 || error.textContent.trim() === '') return;
        const field = fieldOf(error);
        if (field === null) return;
        error.id ||= `field-error-${index}`;
        const described = (field.getAttribute('aria-describedby') ?? '').split(' ').filter(Boolean);
        if (!described.includes(error.id)) field.setAttribute('aria-describedby', [...described, error.id].join(' '));
        field.setAttribute('aria-invalid', 'true');
        if (first === null && field.getClientRects().length > 0) first = field;
    });
    first?.focus();
}
