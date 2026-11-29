import React, { useEffect, useState } from 'react';
import { Head } from '@inertiajs/react';
import {
    Activity,
    ArrowRight,
    CalendarClock,
    CalendarX2,
    Check,
    ChevronDown,
    Clock,
    DatabaseBackup,
    FileText,
    FlaskConical,
    HardDrive,
    Headphones,
    KeyRound,
    Languages,
    Lock,
    Mail,
    Menu,
    MessageCircle,
    Mic,
    Monitor,
    NotebookPen,
    Package,
    Phone,
    Receipt,
    Router,
    ShieldCheck,
    Smile,
    TrendingUp,
    Usb,
    Users,
    Wallet,
    X,
} from 'lucide-react';
import BrandLogo, { BrandMark, Wordmark } from '../../Components/Marketing/BrandLogo';

/* ------------------------------------------------------------------ */
/* Content (from design/marketing brochure, trifold and slides)        */
/* ------------------------------------------------------------------ */

const NAV = [
    { href: '#product', label: 'Product' },
    { href: '#modules', label: 'Modules' },
    { href: '#pricing', label: 'Pricing' },
    { href: '#security', label: 'Security' },
    { href: '#faq', label: 'FAQ' },
];

const PROBLEMS = [
    { icon: NotebookPen, title: 'Lost paper charts', text: 'Tooth history sits in folders nobody can find mid-treatment.' },
    { icon: CalendarX2, title: 'Double bookings', text: 'Two patients, one chair. No-shows that nobody follows up.' },
    { icon: Wallet, title: 'Money slips away', text: 'Unpaid balances and desk cash tracked in a notebook.' },
    { icon: FlaskConical, title: 'Lab chasing', text: 'Which crown is late? Someone has to call the lab to find out.' },
];

const REASONS = [
    { icon: Smile, title: 'Built for dentists', text: 'A real FDI dental chart with five surfaces and a six-site gum chart.' },
    { icon: Receipt, title: 'No double entry', text: 'Finished procedures turn into invoices automatically.' },
    { icon: MessageCircle, title: 'Fewer no-shows', text: 'WhatsApp reminders and confirmations for every patient.' },
    { icon: TrendingUp, title: 'Know your numbers', text: 'Production, collections and profit — live, not at month end.' },
    { icon: Languages, title: 'Arabic & English', text: 'Your team works in the language they prefer, right-to-left included.' },
    { icon: ShieldCheck, title: 'Your data stays safe', text: 'Role-based access, clinic-level isolation and encrypted backups.' },
];

const MODULES = [
    { icon: Smile, title: 'Dental chart & 3D model', text: 'Adult and children’s teeth, surfaces, findings, diagnosis and full history per tooth.' },
    { icon: CalendarClock, title: 'Appointments & chairs', text: 'Multi-chair calendar with a live reception queue: booked, arrived, in chair, done.' },
    { icon: FileText, title: 'Treatment plans', text: 'Phase treatment, quote it, and track every procedure from plan to completion.' },
    { icon: Wallet, title: 'Billing & installments', text: 'Cash, InstaPay, POS, bank transfer, TPA and installment schedules in EGP, SAR, AED or USD.' },
    { icon: ShieldCheck, title: 'Insurance claims', text: 'Patient policies, claims and TPA payments that update the invoice balance for you.' },
    { icon: FlaskConical, title: 'Dental labs', text: 'Lab orders, due dates and lab costs deducted from the right procedure.' },
    { icon: Package, title: 'Inventory', text: 'Batches, consumption per procedure and low-stock alerts before you run out.' },
    { icon: Users, title: 'Staff & commissions', text: 'Gross, net or tiered doctor splits flowing straight into payroll slips.' },
    { icon: Mic, title: 'AI voice notes', text: 'Dictate chairside notes and keep both hands on the patient.' },
];

const PLANS = [
    {
        name: 'amigo',
        tone: 'teal',
        monthly: 40,
        yearly: 450,
        demo: 7,
        chairs: '2',
        xray: '—',
        features: { '3D model': false, Finance: false, Insurance: true, Inventory: false, 'Online Doc': true, Staff: true, WhatsApp: false, 'AI integration': false },
    },
    {
        name: 'amigo Pro',
        tone: 'blue',
        monthly: 55,
        yearly: 550,
        demo: 10,
        chairs: '3 (+1: $15)',
        xray: '1',
        featured: true,
        features: { '3D model': false, Finance: true, Insurance: true, Inventory: false, 'Online Doc': true, Staff: true, WhatsApp: true, 'AI integration': false },
    },
    {
        name: 'amigo Ultra',
        tone: 'red',
        monthly: 60,
        yearly: 600,
        demo: 10,
        chairs: '5 (+1: $20)',
        xray: '3 (+1: $10)',
        features: { '3D model': true, Finance: true, Insurance: true, Inventory: true, 'Online Doc': true, Staff: true, WhatsApp: true, 'AI integration': true },
    },
];

const TONES = {
    teal: { bar: 'bg-brand-teal-ink', ring: 'ring-brand-teal/30', text: 'text-brand-teal-ink' },
    blue: { bar: 'bg-brand-blue', ring: 'ring-brand-blue/40', text: 'text-brand-blue' },
    red: { bar: 'bg-brand-red', ring: 'ring-brand-red/30', text: 'text-brand-red' },
};

const SECURITY = [
    { icon: Lock, title: 'Clinic-level isolation', text: 'Every record is scoped to its practice. One clinic can never read another’s data.' },
    { icon: KeyRound, title: 'Role-based access', text: 'Managers, consultants, associates, reception and accountants each see only their part.' },
    { icon: DatabaseBackup, title: 'Encrypted backups', text: 'Scheduled, encrypted backups you can restore — your data stays in your hands.' },
    { icon: Activity, title: 'Hardened by default', text: 'Strict security headers and CSRF protection on every request.' },
];

const REQUIREMENTS = [
    { icon: Router, title: 'Router', text: 'Plus a repeater if needed' },
    { icon: Monitor, title: 'Server PC', text: 'Can be one of the doctors’ PCs' },
    { icon: HardDrive, title: 'Server specs', text: '8 GB RAM, 7th-gen CPU or newer, 256 GB storage + 256 GB mirror drive' },
    { icon: Usb, title: 'USB drive', text: '32 GB' },
];

const STEPS = [
    { n: '1', title: 'Try it for a month', text: 'Start on the demo version — no installation needed.' },
    { n: '2', title: 'Install & train', text: 'We install DOXamigo at your clinic and train your whole team.' },
    { n: '3', title: 'Run the clinic', text: 'Chair to cash desk on one screen, with follow-up support from our team.' },
];

const FAQ = [
    { q: 'How does the first month work?', a: 'The first month is a low-cost demo of your chosen plan with no installation needed. After that you pay the package price plus a one-time installation fee and team training.' },
    { q: 'Does it work in Arabic?', a: 'Yes. Every screen is available in Arabic and English, with full right-to-left layout. Each team member can choose their own language.' },
    { q: 'Where is my clinic’s data stored?', a: 'On a server inside your clinic, protected by encrypted backups and a mirrored drive. You stay in control of your patient data.' },
    { q: 'Can I add more chairs later?', a: 'Yes. Pro clinics can add chairs for $15 each per month, and Ultra clinics for $20 each. Ultra can also add X-ray PCs for $10 each.' },
    { q: 'Which payment methods can I record?', a: 'Cash, InstaPay, POS card, bank transfer, insurance / TPA and installment plans, in EGP, SAR, AED or USD.' },
];

/* ------------------------------------------------------------------ */
/* Helpers                                                              */
/* ------------------------------------------------------------------ */

const LOGIN_HREF = '/admin/login';

function demoHref(contact) {
    if (contact?.whatsapp) {
        const text = encodeURIComponent('Hello DOXamigo, I would like to book a demo for my clinic.');
        return { href: `https://wa.me/${contact.whatsapp}?text=${text}`, external: true };
    }
    if (contact?.email) {
        return { href: `mailto:${contact.email}?subject=${encodeURIComponent('DOXamigo demo request')}`, external: false };
    }
    return { href: '#contact', external: false };
}

function ExtLink({ href, external, className, children, ...rest }) {
    return (
        <a
            href={href}
            className={className}
            {...(external ? { target: '_blank', rel: 'noopener noreferrer' } : {})}
            {...rest}
        >
            {children}
        </a>
    );
}

const focusRing = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-blue';

function Eyebrow({ children, className = '' }) {
    return (
        <p className={`text-sm font-semibold uppercase tracking-[0.18em] text-brand-teal-ink ${className}`}>{children}</p>
    );
}

function SectionHeading({ eyebrow, title, lead, center = true }) {
    return (
        <div className={`max-w-2xl ${center ? 'mx-auto text-center' : ''}`}>
            {eyebrow && <Eyebrow>{eyebrow}</Eyebrow>}
            <h2 className="mt-3 text-3xl font-bold tracking-tight text-brand-ink text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                {title}
            </h2>
            {lead && <p className="mt-4 text-lg leading-relaxed text-slate-600 text-pretty">{lead}</p>}
        </div>
    );
}

function BrowserFrame({ src, alt, width, height, priority = false }) {
    return (
        <figure className="overflow-hidden rounded-2xl bg-white shadow-[0_30px_80px_-30px_rgba(15,27,51,0.35)] ring-1 ring-slate-900/10">
            <img
                src={src}
                alt={alt}
                width={width}
                height={height}
                loading={priority ? 'eager' : 'lazy'}
                decoding="async"
                fetchPriority={priority ? 'high' : 'auto'}
                className="block h-auto w-full"
            />
        </figure>
    );
}

/** Angled colour blocks from the brand kit header/footer. Purely decorative. */
function CornerShapes({ position = 'top' }) {
    if (position === 'top') {
        return (
            <svg aria-hidden="true" viewBox="0 0 400 160" className="pointer-events-none absolute -top-px end-0 hidden h-28 w-auto md:block lg:h-36 rtl:-scale-x-100" preserveAspectRatio="xMaxYMin meet">
                <polygon points="60,0 150,0 95,70 5,70" fill="#d82c1e" />
                <polygon points="150,0 400,0 400,105 100,100" fill="#003da5" />
                <polygon points="190,100 400,105 400,160 150,160" fill="#0a8f87" />
            </svg>
        );
    }
    return (
        <svg aria-hidden="true" viewBox="0 0 360 110" className="pointer-events-none absolute bottom-0 start-0 h-16 w-auto sm:h-24 rtl:-scale-x-100" preserveAspectRatio="xMinYMax meet">
            <polygon points="0,10 130,10 105,110 0,110" fill="#d82c1e" />
            <polygon points="120,55 200,55 180,110 98,110" fill="#0a8f87" />
            <polygon points="200,55 290,55 265,110 175,110" fill="#003da5" />
            <polygon points="290,55 360,110 262,110" fill="#3859a8" />
        </svg>
    );
}

/* ------------------------------------------------------------------ */
/* Sections                                                             */
/* ------------------------------------------------------------------ */

function Header({ demo }) {
    const [open, setOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);

    useEffect(() => {
        const onScroll = () => setScrolled(window.scrollY > 8);
        const onKey = (e) => e.key === 'Escape' && setOpen(false);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('keydown', onKey);
        return () => {
            window.removeEventListener('scroll', onScroll);
            window.removeEventListener('keydown', onKey);
        };
    }, []);

    return (
        <header
            className={`sticky top-0 z-50 transition-colors duration-300 ${
                scrolled || open
                    ? 'bg-white/80 shadow-[0_1px_0_rgba(15,27,51,0.08)] backdrop-blur-xl backdrop-saturate-150'
                    : 'bg-transparent'
            }`}
        >
            <nav aria-label="Main" className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                <a href="#top" className={`rounded-md ${focusRing}`} aria-label="DOXamigo home">
                    <BrandLogo compact />
                </a>

                <ul className="hidden items-center gap-1 md:flex">
                    {NAV.map((item) => (
                        <li key={item.href}>
                            <a
                                href={item.href}
                                className={`rounded-full px-3.5 py-2 text-[0.95rem] font-medium text-slate-700 transition-colors hover:text-brand-ink ${focusRing}`}
                            >
                                {item.label}
                            </a>
                        </li>
                    ))}
                </ul>

                <div className="hidden items-center gap-2 md:flex">
                    <a href={LOGIN_HREF} className={`rounded-full px-4 py-2 text-[0.95rem] font-medium text-brand-blue hover:bg-brand-blue/5 ${focusRing}`}>
                        Sign in
                    </a>
                    <ExtLink
                        {...demo}
                        className={`rounded-full bg-brand-red px-4 py-2 text-[0.95rem] font-semibold text-white shadow-sm transition hover:bg-[#c1271b] ${focusRing}`}
                    >
                        Book a demo
                    </ExtLink>
                </div>

                <button
                    type="button"
                    className={`inline-flex h-11 w-11 items-center justify-center rounded-full text-brand-ink md:hidden ${focusRing}`}
                    aria-expanded={open}
                    aria-controls="mobile-menu"
                    aria-label={open ? 'Close menu' : 'Open menu'}
                    onClick={() => setOpen((v) => !v)}
                >
                    {open ? <X className="h-6 w-6" aria-hidden="true" /> : <Menu className="h-6 w-6" aria-hidden="true" />}
                </button>
            </nav>

            <div id="mobile-menu" hidden={!open} className="border-t border-slate-900/5 px-4 pb-6 md:hidden">
                <ul className="flex flex-col py-2">
                    {NAV.map((item) => (
                        <li key={item.href}>
                            <a
                                href={item.href}
                                onClick={() => setOpen(false)}
                                className={`block rounded-lg px-2 py-3 text-lg font-medium text-brand-ink ${focusRing}`}
                            >
                                {item.label}
                            </a>
                        </li>
                    ))}
                </ul>
                <div className="grid grid-cols-2 gap-3">
                    <a href={LOGIN_HREF} className={`rounded-full border border-brand-blue/30 px-4 py-3 text-center font-semibold text-brand-blue ${focusRing}`}>
                        Sign in
                    </a>
                    <ExtLink {...demo} className={`rounded-full bg-brand-red px-4 py-3 text-center font-semibold text-white ${focusRing}`}>
                        Book a demo
                    </ExtLink>
                </div>
            </div>
        </header>
    );
}

function Hero({ demo }) {
    return (
        <section id="top" className="relative overflow-hidden">
            <CornerShapes position="top" />
            <div aria-hidden="true" className="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[38rem] bg-[radial-gradient(60%_50%_at_50%_0%,rgba(56,89,168,0.10),transparent_70%)]" />
            <div className="mx-auto max-w-6xl px-4 pb-16 pt-14 text-center sm:px-6 sm:pt-24">
                <p className="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-sm font-medium text-slate-700 shadow-sm ring-1 ring-slate-900/10">
                    <BrandMark className="h-3.5 w-auto" />
                    Dental Cloud · Built with Egyptian dentists
                </p>
                <h1 className="mx-auto mt-6 max-w-4xl text-4xl font-bold tracking-tight text-brand-ink text-balance sm:text-6xl sm:leading-[1.05]">
                    Run your whole dental clinic{' '}
                    <span className="bg-gradient-to-l from-brand-blue to-brand-teal bg-clip-text text-transparent">from one screen</span>
                </h1>
                <p className="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-slate-600 text-pretty sm:text-xl">
                    Charting, appointments, billing, insurance, labs and inventory — connected from the chair to the cash desk,
                    in Arabic and English.
                </p>
                <div className="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <ExtLink
                        {...demo}
                        className={`group inline-flex min-h-12 items-center gap-2 rounded-full bg-brand-red px-7 text-base font-semibold text-white shadow-lg shadow-brand-red/20 transition hover:bg-[#c1271b] ${focusRing}`}
                    >
                        <MessageCircle className="h-5 w-5" aria-hidden="true" />
                        Book your demo
                    </ExtLink>
                    <a
                        href="#pricing"
                        className={`group inline-flex min-h-12 items-center gap-1.5 rounded-full px-6 text-base font-semibold text-brand-blue hover:bg-brand-blue/5 ${focusRing}`}
                    >
                        See plans from $40/month
                        <ArrowRight className="h-4 w-4 transition-transform motion-safe:group-hover:translate-x-0.5 rtl:-scale-x-100" aria-hidden="true" />
                    </a>
                </div>
                <p className="mt-4 text-sm text-slate-500">First month from $7 · No installation needed to start</p>

                <div id="product" className="relative mx-auto mt-16 max-w-5xl scroll-mt-24">
                    <div aria-hidden="true" className="absolute -inset-x-6 -bottom-6 top-10 -z-10 rounded-[2.5rem] bg-gradient-to-l from-brand-blue to-brand-teal opacity-90" />
                    <BrowserFrame
                        src="/images/marketing/dental-chart.jpg"
                        alt="DOXamigo dental chart screen showing the FDI tooth map, tooth findings and a patient summary"
                        width={1110}
                        height={516}
                        priority
                    />
                </div>
            </div>
        </section>
    );
}

function Problems() {
    return (
        <section className="bg-white py-20 sm:py-28" aria-labelledby="problems-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <div className="max-w-2xl mx-auto text-center">
                    <Eyebrow>The problem</Eyebrow>
                    <h2 id="problems-title" className="mt-3 text-3xl font-bold tracking-tight text-brand-ink text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        Most clinics still run on paper, Excel and chat threads
                    </h2>
                </div>
                <ul className="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {PROBLEMS.map(({ icon: Icon, title, text }) => (
                        <li key={title} className="rounded-3xl bg-slate-50 p-7 ring-1 ring-slate-900/5">
                            <span className="inline-flex h-12 w-12 items-center justify-center rounded-full bg-brand-red text-white">
                                <Icon className="h-6 w-6" aria-hidden="true" />
                            </span>
                            <h3 className="mt-5 text-lg font-semibold text-brand-ink">{title}</h3>
                            <p className="mt-2 leading-relaxed text-slate-600">{text}</p>
                        </li>
                    ))}
                </ul>
                <p className="mt-12 text-center text-xl text-slate-700 text-balance">
                    <Wordmark className="text-xl" /> puts the whole clinic on one screen, from the chair to the cash desk.
                </p>
            </div>
        </section>
    );
}

function Reasons() {
    return (
        <section className="py-20 sm:py-28" aria-labelledby="why-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <div className="max-w-2xl">
                    <Eyebrow>Why DOXamigo</Eyebrow>
                    <h2 id="why-title" className="mt-3 text-3xl font-bold tracking-tight text-brand-ink text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        Built with dentists, for the way clinics really work
                    </h2>
                </div>
                <ul className="mt-14 grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                    {REASONS.map(({ icon: Icon, title, text }, i) => (
                        <li key={title} className="flex gap-4">
                            <span
                                className={`inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl ${
                                    ['bg-brand-blue/10 text-brand-blue', 'bg-brand-red/10 text-brand-red', 'bg-brand-teal/10 text-brand-teal-ink'][i % 3]
                                }`}
                            >
                                <Icon className="h-6 w-6" aria-hidden="true" />
                            </span>
                            <div>
                                <h3 className="text-lg font-semibold text-brand-ink">{title}</h3>
                                <p className="mt-1.5 leading-relaxed text-slate-600">{text}</p>
                            </div>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}

function Billing() {
    const methods = ['Cash', 'InstaPay', 'POS card', 'Insurance / TPA', 'Bank transfer', 'Installments'];
    return (
        <section className="bg-white py-20 sm:py-28" aria-labelledby="billing-title">
            <div className="mx-auto grid max-w-6xl items-center gap-14 px-4 sm:px-6 lg:grid-cols-[1fr_1.25fr]">
                <div>
                    <Eyebrow>Chart to invoice</Eyebrow>
                    <h2 id="billing-title" className="mt-3 text-3xl font-bold tracking-tight text-brand-ink text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        Every completed procedure becomes an invoice
                    </h2>
                    <p className="mt-5 text-lg leading-relaxed text-slate-600">
                        When a doctor marks a procedure done, it lands on the patient’s invoice. Reception collects, and production,
                        collections and profit update on their own.
                    </p>
                    <h3 className="mt-8 text-base font-semibold text-brand-ink">Accept every way patients pay</h3>
                    <ul className="mt-4 flex flex-wrap gap-2.5">
                        {methods.map((m) => (
                            <li key={m} className="rounded-full bg-brand-teal/10 px-4 py-2 text-sm font-semibold text-brand-teal-ink">
                                {m}
                            </li>
                        ))}
                    </ul>
                    <p className="mt-6 text-sm text-slate-600">
                        Currencies: <span className="font-semibold text-brand-blue">EGP · SAR · AED · USD</span>
                    </p>
                </div>
                <BrowserFrame
                    src="/images/marketing/billing.jpg"
                    alt="DOXamigo invoices and billing hub showing gross production, collections, receivables, expenses and profit"
                    width={1014}
                    height={465}
                />
            </div>
        </section>
    );
}

function Modules() {
    return (
        <section id="modules" className="scroll-mt-20 py-20 sm:py-28" aria-labelledby="modules-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <div className="mx-auto max-w-2xl text-center">
                    <Eyebrow>Everything in one place</Eyebrow>
                    <h2 id="modules-title" className="mt-3 text-3xl font-bold tracking-tight text-brand-ink text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        One system, from the chair to the cash desk
                    </h2>
                    <p className="mt-4 text-lg leading-relaxed text-slate-600">Switch on the modules your clinic needs. Each one shares the same patient record.</p>
                </div>
                <ul className="mt-14 grid gap-px overflow-hidden rounded-3xl bg-slate-900/10 ring-1 ring-slate-900/10 sm:grid-cols-2 lg:grid-cols-3">
                    {MODULES.map(({ icon: Icon, title, text }) => (
                        <li key={title} className="bg-white p-7 sm:p-8">
                            <Icon className="h-7 w-7 text-brand-blue" aria-hidden="true" />
                            <h3 className="mt-4 text-lg font-semibold text-brand-ink">{title}</h3>
                            <p className="mt-2 leading-relaxed text-slate-600">{text}</p>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}

function HowItWorks() {
    return (
        <section className="bg-brand-ink py-20 text-white sm:py-28" aria-labelledby="how-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <div className="max-w-2xl">
                    <p className="text-sm font-semibold uppercase tracking-[0.18em] text-[#5fd3bd]">Getting started</p>
                    <h2 id="how-title" className="mt-3 text-3xl font-bold tracking-tight text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        Live in your clinic in three steps
                    </h2>
                </div>
                <ol className="mt-14 grid gap-6 md:grid-cols-3">
                    {STEPS.map((s) => (
                        <li key={s.n} className="rounded-3xl bg-white/[0.06] p-8 ring-1 ring-white/10">
                            <span className="inline-flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-l from-brand-blue to-brand-teal text-lg font-bold">
                                {s.n}
                            </span>
                            <h3 className="mt-5 text-xl font-semibold">{s.title}</h3>
                            <p className="mt-2 leading-relaxed text-slate-300">{s.text}</p>
                        </li>
                    ))}
                </ol>
            </div>
        </section>
    );
}

function Pricing({ demo }) {
    const [yearly, setYearly] = useState(false);
    return (
        <section id="pricing" className="scroll-mt-20 py-20 sm:py-28" aria-labelledby="pricing-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <div className="mx-auto max-w-2xl text-center">
                    <Eyebrow>Plans & pricing</Eyebrow>
                    <h2 id="pricing-title" className="mt-3 text-3xl font-bold tracking-tight text-brand-ink text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        Simple plans that grow with your clinic
                    </h2>
                    <p className="mt-4 text-lg leading-relaxed text-slate-600">
                        <strong className="font-semibold text-brand-blue">First month:</strong> demo version, no installation needed.{' '}
                        <strong className="font-semibold text-brand-blue">Then:</strong> package price + installation fee + training.
                    </p>
                </div>

                <div className="mt-10 flex justify-center">
                    <div role="group" aria-label="Billing period" className="inline-flex rounded-full bg-slate-900/5 p-1">
                        {[
                            { v: false, l: 'Monthly' },
                            { v: true, l: 'Yearly' },
                        ].map(({ v, l }) => (
                            <button
                                key={l}
                                type="button"
                                aria-pressed={yearly === v}
                                onClick={() => setYearly(v)}
                                className={`min-h-10 rounded-full px-5 text-sm font-semibold transition ${focusRing} ${
                                    yearly === v ? 'bg-white text-brand-ink shadow-sm' : 'text-slate-600 hover:text-brand-ink'
                                }`}
                            >
                                {l}
                            </button>
                        ))}
                    </div>
                </div>

                <ul className="mt-12 grid items-start gap-6 lg:grid-cols-3">
                    {PLANS.map((plan) => {
                        const t = TONES[plan.tone];
                        return (
                            <li
                                key={plan.name}
                                className={`relative overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ${plan.featured ? `ring-2 ${t.ring} lg:-mt-4 shadow-xl` : 'ring-slate-900/10'}`}
                            >
                                <div className={`${t.bar} flex items-center justify-between px-7 py-5 text-white`}>
                                    <h3 className="font-brand text-2xl font-bold" translate="no">{plan.name}</h3>
                                    {plan.featured && <span className="rounded-full bg-white/20 px-3 py-1 text-xs font-semibold">Most popular</span>}
                                </div>
                                <div className="p-7">
                                    <div className="flex items-end justify-between gap-4">
                                        <p>
                                            <span className="text-5xl font-bold tracking-tight text-brand-ink">${yearly ? plan.yearly : plan.monthly}</span>
                                            <span className="ms-1 text-slate-600">/{yearly ? 'year' : 'month'}</span>
                                        </p>
                                        <p className="rounded-2xl bg-brand-teal/10 px-3 py-2 text-end text-sm text-brand-teal-ink">
                                            First month
                                            <span className="block text-lg font-bold">${plan.demo} demo</span>
                                        </p>
                                    </div>
                                    <p className="mt-1 text-sm text-slate-600">
                                        {yearly ? `or $${plan.monthly}/month` : `or $${plan.yearly}/year`}
                                    </p>

                                    <dl className="mt-6 grid grid-cols-2 gap-3 border-t border-slate-200 pt-5 text-sm">
                                        <div>
                                            <dt className="text-slate-600">Chairs</dt>
                                            <dd className="font-semibold text-brand-ink">{plan.chairs}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-slate-600">X-ray PCs</dt>
                                            <dd className="font-semibold text-brand-ink">{plan.xray === '—' ? <span aria-label="None">—</span> : plan.xray}</dd>
                                        </div>
                                    </dl>

                                    <ul className="mt-5 grid grid-cols-2 gap-x-3 gap-y-3 text-sm">
                                        {Object.entries(plan.features).map(([f, on]) => (
                                            <li key={f} className={`flex items-center gap-2 ${on ? 'font-semibold text-brand-ink' : 'text-slate-500'}`}>
                                                {on ? (
                                                    <Check className="h-4 w-4 shrink-0 text-brand-teal-ink" aria-hidden="true" />
                                                ) : (
                                                    <X className="h-4 w-4 shrink-0 text-slate-400" aria-hidden="true" />
                                                )}
                                                <span>
                                                    {f}
                                                    <span className="sr-only">{on ? ' — included' : ' — not included'}</span>
                                                </span>
                                            </li>
                                        ))}
                                    </ul>

                                    <ExtLink
                                        {...demo}
                                        className={`mt-7 flex min-h-12 items-center justify-center rounded-full text-base font-semibold transition ${focusRing} ${
                                            plan.featured ? 'bg-brand-blue text-white hover:bg-[#2f4c90]' : 'bg-slate-900/5 text-brand-ink hover:bg-slate-900/10'
                                        }`}
                                    >
                                        Start with {plan.name}
                                    </ExtLink>
                                </div>
                            </li>
                        );
                    })}
                </ul>

                <div className="mx-auto mt-12 max-w-xl">
                    <h3 className="text-lg font-semibold text-brand-ink">Add-ons</h3>
                    <dl className="mt-3 divide-y divide-slate-200 text-[0.95rem]">
                        {[
                            ['Extra chair (Pro)', '$15'],
                            ['Extra chair (Ultra)', '$20'],
                            ['Extra X-ray PC (Ultra)', '$10'],
                        ].map(([k, v]) => (
                            <div key={k} className="flex justify-between py-3">
                                <dt className="text-slate-700">{k}</dt>
                                <dd className="font-semibold text-brand-blue">{v}<span className="font-normal text-slate-500">/month</span></dd>
                            </div>
                        ))}
                    </dl>
                    <p className="mt-3 text-sm text-slate-500">All prices in USD.</p>
                </div>
            </div>
        </section>
    );
}

function Security() {
    return (
        <section id="security" className="scroll-mt-20 bg-white py-20 sm:py-28" aria-labelledby="security-title">
            <div className="mx-auto grid max-w-6xl gap-14 px-4 sm:px-6 lg:grid-cols-2">
                <div>
                    <Eyebrow>Security & requirements</Eyebrow>
                    <h2 id="security-title" className="mt-3 text-3xl font-bold tracking-tight text-brand-ink text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        Patient data deserves serious protection
                    </h2>
                    <ul className="mt-10 space-y-7">
                        {SECURITY.map(({ icon: Icon, title, text }) => (
                            <li key={title} className="flex gap-4">
                                <span className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-brand-blue/10 text-brand-blue">
                                    <Icon className="h-5 w-5" aria-hidden="true" />
                                </span>
                                <div>
                                    <h3 className="font-semibold text-brand-ink">{title}</h3>
                                    <p className="mt-1 leading-relaxed text-slate-600">{text}</p>
                                </div>
                            </li>
                        ))}
                    </ul>
                </div>
                <div className="rounded-3xl bg-slate-50 p-8 ring-1 ring-slate-900/5 sm:p-10">
                    <h3 className="text-xl font-semibold text-brand-ink">What your clinic needs</h3>
                    <p className="mt-2 text-slate-600">DOXamigo runs on a server inside your clinic. Here’s the hardware we install on.</p>
                    <ul className="mt-8 space-y-6">
                        {REQUIREMENTS.map(({ icon: Icon, title, text }) => (
                            <li key={title} className="flex gap-4">
                                <span className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white text-brand-blue ring-1 ring-slate-900/10">
                                    <Icon className="h-5 w-5" aria-hidden="true" />
                                </span>
                                <div>
                                    <p className="font-semibold text-brand-ink">{title}</p>
                                    <p className="mt-0.5 text-slate-600">{text}</p>
                                </div>
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </section>
    );
}

function Faq() {
    return (
        <section id="faq" className="scroll-mt-20 py-20 sm:py-28" aria-labelledby="faq-title">
            <div className="mx-auto max-w-3xl px-4 sm:px-6">
                <SectionHeading eyebrow="FAQ" title="Questions clinics ask us" />
                <div className="mt-12 divide-y divide-slate-200 border-y border-slate-200">
                    {FAQ.map(({ q, a }) => (
                        <details key={q} className="group py-2">
                            <summary
                                className={`flex min-h-12 cursor-pointer list-none items-center justify-between gap-4 rounded-md py-3 text-start text-lg font-semibold text-brand-ink [&::-webkit-details-marker]:hidden ${focusRing}`}
                            >
                                {q}
                                <ChevronDown className="h-5 w-5 shrink-0 text-slate-500 transition-transform group-open:rotate-180" aria-hidden="true" />
                            </summary>
                            <p className="pb-5 pe-8 leading-relaxed text-slate-600">{a}</p>
                        </details>
                    ))}
                </div>
            </div>
        </section>
    );
}

function Contact({ contact, demo }) {
    const items = [
        contact?.whatsapp && {
            icon: MessageCircle,
            label: 'WhatsApp',
            value: `+${contact.whatsapp}`,
            href: `https://wa.me/${contact.whatsapp}`,
            external: true,
        },
        contact?.phone && { icon: Phone, label: 'Phone', value: contact.phone, href: contact.phoneHref },
        contact?.email && { icon: Mail, label: 'Email', value: contact.email, href: `mailto:${contact.email}` },
        contact?.hours && { icon: Clock, label: 'Working hours', value: contact.hours },
    ].filter(Boolean);

    return (
        <section id="contact" className="scroll-mt-20 px-4 pb-20 sm:px-6 sm:pb-28" aria-labelledby="contact-title">
            <div className="relative mx-auto max-w-6xl overflow-hidden rounded-[2rem] bg-gradient-to-l from-brand-blue to-[#00806a] px-6 py-14 text-white sm:px-14 sm:py-16">
                <BrandMark className="pointer-events-none absolute -end-16 -top-10 h-64 w-auto opacity-15 [&_path]:fill-white" />
                <div className="relative grid gap-12 lg:grid-cols-[1.3fr_1fr] lg:items-center">
                    <div>
                        <div className="flex items-center gap-3">
                            <Headphones className="h-7 w-7" aria-hidden="true" />
                            <p className="text-sm font-semibold uppercase tracking-[0.18em] text-white/85">Support</p>
                        </div>
                        <h2 id="contact-title" className="mt-4 text-3xl font-bold tracking-tight text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                            See DOXamigo running in your clinic
                        </h2>
                        <p className="mt-4 max-w-xl text-lg leading-relaxed text-white/90">
                            Installation, team training and follow-up from the DOXamigo team. Book a demo and we’ll walk you through it.
                        </p>
                        <ExtLink
                            {...demo}
                            className="mt-8 inline-flex min-h-12 items-center gap-2 rounded-full bg-white px-7 text-base font-semibold text-brand-red shadow-lg transition hover:bg-white/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                        >
                            <MessageCircle className="h-5 w-5" aria-hidden="true" />
                            Book your demo
                        </ExtLink>
                    </div>
                    {items.length > 0 && (
                        <ul className="space-y-3">
                            {items.map(({ icon: Icon, label, value, href, external }) => {
                                const inner = (
                                    <>
                                        <Icon className="h-5 w-5 shrink-0" aria-hidden="true" />
                                        <span className="text-sm text-white/80">{label}</span>
                                        <span className="ms-auto font-semibold" dir="ltr">{value}</span>
                                    </>
                                );
                                const cls = 'flex min-h-12 items-center gap-3 rounded-2xl bg-white/10 px-5 py-3 ring-1 ring-white/15';
                                return (
                                    <li key={label}>
                                        {href ? (
                                            <ExtLink href={href} external={external} className={`${cls} transition hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-white`}>
                                                {inner}
                                            </ExtLink>
                                        ) : (
                                            <div className={cls}>{inner}</div>
                                        )}
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </div>
            </div>
        </section>
    );
}

function SiteFooter() {
    const year = new Date().getFullYear();
    return (
        <footer className="relative overflow-hidden bg-white pb-28 pt-14 sm:pb-32">
            <div className="mx-auto flex max-w-6xl flex-col items-center gap-6 px-4 text-center sm:px-6">
                <BrandLogo />
                <p className="text-sm font-semibold uppercase tracking-[0.3em] text-brand-teal-ink">Dental Cloud</p>
                <nav aria-label="Footer">
                    <ul className="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm text-slate-600">
                        {NAV.map((n) => (
                            <li key={n.href}>
                                <a href={n.href} className={`rounded hover:text-brand-ink ${focusRing}`}>{n.label}</a>
                            </li>
                        ))}
                        <li>
                            <a href={LOGIN_HREF} className={`rounded hover:text-brand-ink ${focusRing}`}>Sign in</a>
                        </li>
                    </ul>
                </nav>
                <p className="text-sm text-slate-500">© {year} DOXamigo. All rights reserved.</p>
            </div>
            <CornerShapes position="bottom" />
            <div aria-hidden="true" className="absolute inset-x-0 bottom-0 grid h-2 grid-cols-3">
                <span className="bg-brand-blue" />
                <span className="bg-brand-teal" />
                <span className="bg-brand-red" />
            </div>
        </footer>
    );
}

/* ------------------------------------------------------------------ */

export default function Welcome({ contact = {} }) {
    const demo = demoHref(contact);
    const description =
        'DOXamigo is dental clinic management software: dental charting, appointments, billing, insurance, labs and inventory in Arabic and English.';

    return (
        <>
            <Head title="DOXamigo — Dental clinic management software">
                <meta head-key="description" name="description" content={description} />
                <meta head-key="og:title" property="og:title" content="DOXamigo — Run your whole dental clinic from one screen" />
                <meta head-key="og:description" property="og:description" content={description} />
                <meta head-key="og:type" property="og:type" content="website" />
                <meta head-key="theme-color" name="theme-color" content="#3859a8" />
            </Head>

            <div className="min-h-screen bg-[#f6f8fc] font-brand text-brand-ink antialiased selection:bg-brand-blue selection:text-white">
                <a
                    href="#main"
                    className="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-[60] focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:font-semibold focus:shadow-lg"
                >
                    Skip to content
                </a>
                <Header demo={demo} />
                <main id="main">
                    <Hero demo={demo} />
                    <Problems />
                    <Reasons />
                    <Billing />
                    <Modules />
                    <HowItWorks />
                    <Pricing demo={demo} />
                    <Security />
                    <Faq />
                    <Contact contact={contact} demo={demo} />
                </main>
                <SiteFooter />
            </div>
        </>
    );
}
