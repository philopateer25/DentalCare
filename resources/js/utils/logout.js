/**
 * Ends the session with a real form POST (not an Inertia visit) so the browser follows
 * the redirect to the Filament login page with a full page load.
 */
export function logout() {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '/logout';
    form.style.display = 'none';

    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = '_token';
    input.value = token;
    form.appendChild(input);

    document.body.appendChild(form);
    form.submit();
}
