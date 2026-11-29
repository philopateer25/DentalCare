import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import { Lock, ExternalLink, ArrowRight, Menu, Sun, Moon } from 'lucide-react';
import { BrandMark, Wordmark } from './Marketing/BrandLogo';
import Button from './Button';
import Badge from './Badge';
import LanguageSelector from './LanguageSelector';
import NotificationCenter from './NotificationCenter';
import { useLocale } from '../Contexts/LocaleContext';
import { useTheme } from '../Contexts/ThemeContext';
import { __ } from '../i18n';

export default function Navbar({ auth, appName = 'DOXamigo', onMenuClick }) {
    const { t } = useLocale();
    const { theme, toggleTheme } = useTheme();
    const { props } = usePage();
    const features = props?.features || [];

    return (
        <header className="relative z-20 border-b border-neutral-200/80 dark:border-slate-800/80 bg-white/80 dark:bg-slate-950/70 backdrop-blur-xl sticky top-0 transition-colors">
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between">
                {/* Mobile Menu Trigger & Brand Logo */}
                <div className="flex items-center gap-3">
                    {onMenuClick && (
                        <button
                            type="button"
                            onClick={onMenuClick}
                            className="lg:hidden p-2 rounded-xl text-neutral-600 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-slate-800"
                            aria-label={__("Open sidebar menu")}
                        >
                            <Menu className="w-5 h-5" />
                        </button>
                    )}

                    <Link href="/" className="flex items-center gap-3 group">
                        <BrandMark className="h-7 sm:h-8 w-auto group-hover:scale-105 transition-transform" title="DOXamigo" />
                        <div>
                            <Wordmark className="text-lg sm:text-xl" />
                            <Badge variant="teal" className="hidden sm:inline-block ms-2 text-[10px] uppercase tracking-wider">
                                {t('Clinical Suite')}
                            </Badge>
                        </div>
                    </Link>
                </div>

                {/* Middle Nav Links */}
                <nav className="hidden md:flex items-center gap-8 text-sm font-medium text-neutral-600 dark:text-slate-400">
                    <Link href="/dashboard" className="hover:text-black dark:hover:text-teal-300 transition-colors">{t('Dashboard')}</Link>
                    <Link href="/patients" className="hover:text-black dark:hover:text-teal-300 transition-colors">{t('Patients')}</Link>
                    <Link href="/operations" className="hover:text-black dark:hover:text-teal-300 transition-colors">{t('Operations')}</Link>
                    {features.includes('finance') && (
                        <Link href="/finance" className="hover:text-black dark:hover:text-teal-300 transition-colors">{t('Finance')}</Link>
                    )}
                </nav>

                {/* Right Action Buttons */}
                <div className="flex items-center gap-2.5 sm:gap-3">
                    <button
                        type="button"
                        onClick={toggleTheme}
                        className="p-2 rounded-xl text-neutral-600 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-slate-800 transition-colors"
                        aria-label={theme === 'dark' ? __("Switch to Light Mode") : __("Switch to Dark Mode")}
                        title={theme === 'dark' ? __("Switch to Light Mode") : __("Switch to Dark Mode")}
                    >
                        {theme === 'dark' ? <Sun className="w-5 h-5" /> : <Moon className="w-5 h-5" />}
                    </button>
                    <NotificationCenter />
                    <LanguageSelector />

                    <a 
                        href="/admin" 
                        className="inline-flex items-center gap-2 px-3 sm:px-4 py-2 text-xs sm:text-sm font-semibold rounded-xl bg-neutral-100 dark:bg-slate-900 hover:bg-neutral-200 dark:hover:bg-slate-800 text-neutral-900 dark:text-teal-300 border border-neutral-300 dark:border-teal-500/30 shadow-sm transition-all"
                    >
                        <Lock className="w-3.5 h-3.5 sm:w-4 sm:h-4 text-teal-600 dark:text-teal-400" />
                        <span className="hidden sm:inline">{t('Filament Admin')}</span>
                        <ExternalLink className="w-3.5 h-3.5 text-neutral-400" />
                    </a>

                    <a href="/dashboard" className="hidden sm:inline-flex">
                        <Button variant="primary" size="sm" className="shadow-lg">
                            <span>{t('Open App')}</span>
                            <ArrowRight className="w-4 h-4 rtl:rotate-180" />
                        </Button>
                    </a>
                </div>
            </div>
        </header>
    );
}
