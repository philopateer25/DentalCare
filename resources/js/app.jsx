import '../css/app.css';
import React from 'react';
import { createRoot } from 'react-dom/client';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';

import { LocaleProvider } from './Contexts/LocaleContext';
import { ThemeProvider } from './Contexts/ThemeContext';

const appName = import.meta.env.VITE_APP_NAME || 'DentalCare';

createInertiaApp({
  title: (title) => (title?.includes('DOXamigo') ? title : `${title ? `${title} - ` : ''}${appName}`),
  resolve: (name) => {
    const pages = import.meta.glob('./Pages/**/*.{jsx,tsx}');
    return resolvePageComponent(`./Pages/${name}.tsx`, pages)
      .catch(() => resolvePageComponent(`./Pages/${name}.jsx`, pages))
      .then((module) => {
        const page = module.default;
        const originalLayout = page.layout;
        page.layout = (pageElement) => (
          <ThemeProvider>
            <LocaleProvider>
              {originalLayout ? originalLayout(pageElement) : pageElement}
            </LocaleProvider>
          </ThemeProvider>
        );
        return page;
      });
  },
  setup({ el, App, props }) {
    const root = createRoot(el);
    root.render(<App {...props} />);
  },
  progress: {
    color: '#10B981',
  },
});
