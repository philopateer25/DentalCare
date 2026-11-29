/**
 * Global translator shared by Inertia pages and the React islands mounted inside Filament.
 * Messages are injected once per page load by resources/views/partials/i18n-script.blade.php
 * (keys are the English source strings, values come from lang/{locale}.json).
 */
function store() {
    return (typeof window !== 'undefined' && window.__DOX_I18N__) || { locale: 'en', dir: 'ltr', messages: {} };
}

export function __(key, replacements = {}, fallback = '') {
    if (key === null || key === undefined) return '';
    const messages = store().messages || {};
    let value = messages[key] ?? (fallback || key);
    if (replacements && typeof value === 'string') {
        for (const [name, replacement] of Object.entries(replacements)) {
            value = value.split(`:${name}`).join(String(replacement));
        }
    }
    return value;
}

export const currentLocale = () => store().locale || 'en';
export const isRtl = () => (store().dir || 'ltr') === 'rtl';

export default __;
