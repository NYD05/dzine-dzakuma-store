/*
 * AI Contribution: 80%
 * Independent Contribution: 20%
 * Estimates for this file. See README.md for the basis.
 *
 * AI-assisted sections:
 * - Added hover and keyboard hints, password confirmation feedback and photo previews.
 *
 * Student input (requirements and testing, separate from coding):
 * - I specified what customers should see when they hover over buttons and submit forms.
 */
// Every action has a native title when JavaScript is unavailable.
const hint = document.createElement('div');
hint.id = 'hint';
hint.setAttribute('role', 'tooltip');
hint.hidden = true;
document.body.append(hint);
document.querySelectorAll('[title]').forEach(control => {
    const message = control.title;
    control.removeAttribute('title');
    if (!control.hasAttribute('aria-label')) control.setAttribute('aria-description', message);
    function show() {
        hint.textContent = message;
        hint.hidden = false;
        const rect = control.getBoundingClientRect();
        hint.style.left = Math.max(8, Math.min(rect.left, innerWidth - hint.offsetWidth - 8)) + 'px';
        hint.style.top = (rect.bottom + hint.offsetHeight + 12 < innerHeight ?
            rect.bottom + 7 : Math.max(4, rect.top - hint.offsetHeight - 7)) + 'px';
    }
    control.addEventListener('mouseenter', show);
    control.addEventListener('focusin', show);
    for (const event of ['mouseleave','focusout','click']) {
        control.addEventListener(event, () => hint.hidden = true);
    }
});
window.addEventListener('scroll', () => hint.hidden = true);
window.addEventListener('keydown', event => {
    if (event.key === 'Escape') hint.hidden = true;
});
const confirmField = document.querySelector('[name=confirm]');
if (confirmField) {
    const password = confirmField.form.elements.password;
    confirmField.form.addEventListener('input', () => {
        confirmField.setCustomValidity(password.value === confirmField.value ? '' : 'Passwords must match.');
        password.setCustomValidity(/(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9\s])/.test(password.value) ?
            '' : 'Include uppercase, lowercase, a number and a symbol.');
    });
}
const photos = document.querySelector('select[name="photo"]');
if (photos) photos.addEventListener('change', () => {
    const photo = Number(photos.value);
    document.querySelector('.preview').src = photo >= 1000
        ? '?p=image&id=' + (photo - 1000) : 'collection/' + photo + '.png';
});
