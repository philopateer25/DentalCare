import React, { useEffect, useRef, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { Lock, ExternalLink, Menu, Sun, Moon, LogOut, ChevronDown } from 'lucide-react';
import { BrandMark, Wordmark } from './Marketing/BrandLogo';
import Badge from './Badge';
import LanguageSelector from './LanguageSelector';
import NotificationCenter from './NotificationCenter';
import { useLocale } from '../Contexts/LocaleContext';
import { useTheme } from '../Contexts/ThemeContext';
import { __ } from '../i18n';
import { logout } from '../utils/logout';

const iconBtn =
    'p-2 rounded-xl text-neutral-600 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-slate-800 transition-colors focus-visible:outline-2 focus-visible:outline-teal-500';

function UserMenu({ user }) {
    const [open, setOpen] = useState(false);
    const ref = useRef(null);
    const { theme, toggleTheme } = useTheme();

    useEffect(() => {
        if (!open) return undefined;
        const onDown = (e) => ref.current && !ref.current.contains(e.target) && setOpen(false);
        const onKey = (e) => e.key === 'Escape' && setOpen(false);
        document.addEventListener('mousedown', onDown);
        document.addEventListener('keydown', onKey);
        return () => {
            document.removeEventListener('mousedown', onDown);
            document.removeEventListener('keydown', onKey);
        };
    }, [open]);

    const name = user?.name || __('Account');
    const initials = name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((p) => p[0]?.toUpperCase())
        .join('');

    return (
        <div className="relative" ref={ref}>
            <button
                type="button"
                onClick={() => setOpen((o) => !o)}
                aria-haspopup="menu"
                aria-expanded={open}
                aria-label={__('Account menu')}
                className="flex items-center gap-2 p-1 sm:pe-2 rounded-xl hover:bg-neutral-100 dark:hover:bg-slate-800 transition-colors focus-visible:outline-2 focus-visible:outline-teal-500"
            >
                <span className="w-8 h-8 rounded-lg bg-teal-600 text-white text-xs font-bold flex items-center justify-center">
                    {initials || '?'}
                </span>
                <span className="hidden lg:block max-w-[10rem] truncate text-sm font-semibold text-neutral-800 dark:text-slate-200">
                    {name}
                </span>
                <ChevronDown className="hidden sm:block w-4 h-4 text-neutral-500 dark:text-slate-400" />
            </button>

            {open && (
                <div
                    role="menu"
                    className="absolute end-0 mt-2 w-64 max-w-[calc(100vw-1.5rem)] rounded-2xl bg-white dark:bg-slate-900 border border-neutral-200 dark:border-slate-800 shadow-2xl py-1.5 z-50"
                >
                    <div className="px-4 py-3 border-b border-neutral-100 dark:border-slate-800">
                        <p className="text-sm font-semibold text-neutral-900 dark:text-white truncate">{name}</p>
                        {user?.email && (
                            <p className="text-xs text-neutral-500 dark:text-slate-400 truncate">{user.email}</p>
                        )}
                    </div>
                    <button
                        type="button"
                        role="menuitem"
                        onClick={toggleTheme}
                        className="w-full flex items-center gap-3 px-4 py-2.5 text-sm text-neutral-700 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-slate-800"
                    >
                        {theme === 'dark' ? <Sun className="w-4 h-4 text-amber-400" /> : <Moon className="w-4 h-4" />}
                        {theme === 'dark' ? __('Light Mode') : __('Dark Mode')}
                    </button>
                    <a
                        href="/admin"
                        role="menuitem"
                        className="flex items-center gap-3 px-4 py-2.5 text-sm text-neutral-700 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-slate-800"
                    >
                        <Lock className="w-4 h-4 text-teal-600 dark:text-teal-400" />
                        {__('Filament Admin')}
                        <ExternalLink className="w-3.5 h-3.5 ms-auto text-neutral-400" />
                    </a>
                    <div className="my-1 border-t border-neutral-100 dark:border-slate-800" />
                    <button
                        type="button"
                        role="menuitem"
                        onClick={logout}
                        className="w-full flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10"
                    >
                        <LogOut className="w-4 h-4 rtl:-scale-x-100" />
                        {__('Log out')}
                    </button>
                </div>
            )}
        </div>
    );
}

export default function Navbar({ auth, onMenuClick }) {
    const { t } = useLocale();
    const { theme, toggleTheme } = useTheme();
    const { props } = usePage();
    const user = auth?.user ?? props?.auth?.user;

    return (
        <header className="sticky top-0 z-30 border-b border-neutral-200/80 dark:border-slate-800/80 bg-white/80 dark:bg-slate-950/70 backdrop-blur-xl transition-colors">
            <div className="px-3 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-2">
                <div className="flex items-center gap-2 sm:gap-3 min-w-0">
                    {onMenuClick && (
                        <button
                            type="button"
                            onClick={onMenuClick}
                            className={`lg:hidden ${iconBtn}`}
                            aria-label={__('Open sidebar menu')}
                        >
                            <Menu className="w-5 h-5" />
                        </button>
                    )}

                    {/* The sidebar carries the brand on desktop; show it here only when the sidebar is hidden. */}
                    <Link href="/dashboard" className="flex items-center gap-2 sm:gap-3 min-w-0 lg:hidden">
                        <BrandMark className="h-7 sm:h-8 w-auto shrink-0" title="DOXamigo" />
                        <Wordmark className="hidden min-[400px]:inline text-lg sm:text-xl" />
                    </Link>
                    <span className="hidden lg:inline-flex">
                        <Badge variant="teal" className="text-[10px] uppercase tracking-wider">
                            {t('Clinical Suite')}
                        </Badge>
                    </span>
                </div>

                <div className="flex items-center gap-1 sm:gap-2 shrink-0">
                    <button
                        type="button"
                        onClick={toggleTheme}
                        className={iconBtn}
                        aria-label={theme === 'dark' ? __('Switch to Light Mode') : __('Switch to Dark Mode')}
                        title={theme === 'dark' ? __('Switch to Light Mode') : __('Switch to Dark Mode')}
                    >
                        {theme === 'dark' ? <Sun className="w-5 h-5 text-amber-400" /> : <Moon className="w-5 h-5" />}
                    </button>
                    <NotificationCenter />
                    <LanguageSelector />
                    {user && <UserMenu user={user} />}
                </div>
            </div>
        </header>
    );
}
