import React, { useEffect, useRef, useState } from 'react';
import { Head } from '@inertiajs/react';
import {
    Activity,
    ArrowRight,
    Bell,
    Building2,
    Calculator,
    CalendarClock,
    CalendarX2,
    Check,
    ChevronDown,
    Clock,
    Coins,
    DatabaseBackup,
    FileText,
    FlaskConical,
    GitBranch,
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
    Stethoscope,
    TrendingUp,
    Usb,
    User,
    Users,
    Wallet,
    X,
} from 'lucide-react';
import BrandLogo, { BrandMark, Wordmark } from '../../Components/Marketing/BrandLogo';
import { __ } from '../../i18n';

/* ------------------------------------------------------------------ */
/* Content (from design/marketing brochure, trifold and slides)        */
/* ------------------------------------------------------------------ */

const NAV = [
    { href: '#product', label: __("Product") },
    { href: '#modules', label: __("Modules") },
    { href: '#scale', label: __("Clinics & groups") },
    { href: '#pricing', label: __("Plans") },
    { href: '#security', label: __("Security") },
    { href: '#faq', label: __("FAQ") },
];

const PROBLEMS = [
    { icon: NotebookPen, title: __("Lost paper charts"), text: __("Tooth history sits in folders nobody can find mid-treatment.") },
    { icon: CalendarX2, title: __("Double bookings"), text: __("Two patients, one chair. No-shows that nobody follows up.") },
    { icon: Wallet, title: __("Money slips away"), text: __("Unpaid balances and desk cash tracked in a notebook.") },
    { icon: FlaskConical, title: __("Lab chasing"), text: __("Which crown is late? Someone has to call the lab to find out.") },
];

const REASONS = [
    { icon: Smile, title: __("Built for dentists"), text: __("A real FDI dental chart with five surfaces and a six-site gum chart.") },
    { icon: Receipt, title: __("No double entry"), text: __("Finished procedures turn into invoices automatically.") },
    { icon: MessageCircle, title: __("Fewer no-shows"), text: __("WhatsApp reminders and confirmations for every patient.") },
    { icon: TrendingUp, title: __("Know your numbers"), text: __("Production, collections and profit — live, not at month end.") },
    { icon: Languages, title: __("Arabic & English"), text: __("Your team works in the language they prefer, right-to-left included.") },
    { icon: ShieldCheck, title: __("Your data stays safe"), text: __("Role-based access, clinic-level isolation and encrypted backups.") },
];

/** "See it in action" rows — copy from the brochure (page 2). */
const SHOWCASE = [
    {
        id: 'chart',
        tone: 'text-brand-blue',
        eyebrow: __("Clinical"),
        title: __("Chart every tooth in seconds"),
        points: [
            __("Tap a tooth, pick the condition and surface"),
            __("Findings, diagnosis and history for every tooth"),
            __("Adult and children’s teeth, plus a 6-site gum chart"),
            __("One-click PDF for the patient"),
        ],
        img: { src: '/images/marketing/dental-chart.jpg', width: 1110, height: 516, alt: __("DOXamigo dental chart showing the FDI tooth map, tooth findings and a patient summary") },
    },
    {
        id: 'money',
        tone: 'text-brand-teal-ink',
        eyebrow: __("Finance"),
        title: __("Know where every pound goes"),
        points: [
            __("Completed procedures become invoices automatically"),
            __("Cash, InstaPay, POS, insurance and installments"),
            __("Live production, expenses and net profit"),
            __("Doctor commissions and payroll built in"),
        ],
        img: { src: '/images/marketing/billing.jpg', width: 1014, height: 465, alt: __("DOXamigo billing hub showing gross production, collections, receivables, expenses and profit") },
    },
    {
        id: 'labs',
        tone: 'text-brand-red',
        eyebrow: __("Labs"),
        title: __("Never chase a lab case by phone again"),
        points: [
            __("Track every case from sent to fitted"),
            __("Shade, material, due date and fitting in one place"),
            __("Late cases and redos flagged for you"),
            __("Lab costs flow straight into your profit"),
        ],
        img: { src: '/images/marketing/lab-cases.jpg', width: 1400, height: 474, alt: __("DOXamigo lab cases screen showing cases in production, ready to seat, overdue and redos") },
    },
];

/** "Built for every role in your clinic" — brochure page 2. */
const ROLES = [
    { icon: Building2, title: __("Owner"), text: __("Production, collections and profit for every branch, live.") },
    { icon: Stethoscope, title: __("Doctors"), text: __("A fast chart, treatment plans and your own commission report.") },
    { icon: User, title: __("Reception"), text: __("A live queue from booked to in chair, with WhatsApp reminders.") },
    { icon: Calculator, title: __("Accountant"), text: __("Invoices, payments, expenses and payroll without spreadsheets.") },
    { icon: Package, title: __("Lab & stock"), text: __("Lab cases, due dates and low-stock alerts before you run out.") },
];

const HIGHLIGHTS = [
    { icon: Languages, label: __("Arabic & English") },
    { icon: Wallet, label: __("EGP · SAR · AED · USD") },
    { icon: GitBranch, label: __("Multi-branch ready") },
];

const MODULES = [
    { icon: Smile, title: __("Dental chart & 3D model"), text: __("Adult and children’s teeth, surfaces, findings, diagnosis and full history per tooth.") },
    { icon: CalendarClock, title: __("Appointments & chairs"), text: __("Multi-chair calendar with a live reception queue: booked, arrived, in chair, done.") },
    { icon: FileText, title: __("Treatment plans"), text: __("Phase treatment, quote it, and track every procedure from plan to completion.") },
    { icon: Wallet, title: __("Billing & installments"), text: __("Cash, InstaPay, POS, bank transfer, TPA and installment schedules in EGP, SAR, AED or USD.") },
    { icon: ShieldCheck, title: __("Insurance claims"), text: __("Patient policies, claims and TPA payments that update the invoice balance for you.") },
    { icon: FlaskConical, title: __("Dental labs"), text: __("Lab orders, due dates and lab costs deducted from the right procedure.") },
    { icon: Package, title: __("Inventory"), text: __("Batches, consumption per procedure and low-stock alerts before you run out.") },
    { icon: Users, title: __("Staff & commissions"), text: __("Gross, net or tiered doctor splits flowing straight into payroll slips.") },
    { icon: Mic, title: __("AI voice notes"), text: __("Dictate chairside notes and keep both hands on the patient.") },
    { icon: FileText, title: __("Prescriptions & printouts"), text: __("Branded prescriptions, dental charts and invoices ready to print or send as PDF.") },
    { icon: TrendingUp, title: __("Analytics & branch reports"), text: __("Production, collections, receivables and patients for the whole group or one branch.") },
    { icon: Bell, title: __("Live notifications"), text: __("Appointment, invoice, procedure and low-stock alerts pushed straight to your browser.") },
];

/** One patient visit, end to end — mirrors the real appointment and finance flow. */
const VISIT_FLOW = [
    { icon: MessageCircle, title: __("Booked"), text: __("By WhatsApp or at the desk, with a confirmation") },
    { icon: User, title: __("Arrived"), text: __("Reception checks the patient into the live queue") },
    { icon: Stethoscope, title: __("In chair"), text: __("The doctor charts findings and the treatment plan") },
    { icon: Receipt, title: __("Invoiced"), text: __("Completed procedures land on the invoice by themselves") },
    { icon: Wallet, title: __("Paid"), text: __("Cash, card, InstaPay, insurance or installments") },
    { icon: Coins, title: __("Commission"), text: __("The doctor’s share is calculated for payroll") },
];

/** Clinic sizes DOXamigo is positioned for. */
const SCALE = [
    {
        icon: Smile,
        title: __("Solo clinic"),
        text: __("One or two chairs and a small team that needs to move off paper fast."),
        points: [__("Dental chart, appointments and billing"), __("Patient files and printouts"), __("Up and running in your first month")],
    },
    {
        icon: Users,
        title: __("Multi-chair practice"),
        text: __("Several doctors, a busy reception and real numbers to manage."),
        points: [__("Chair and room scheduling with no double booking"), __("Doctor commissions and payroll"), __("Insurance, labs and inventory")],
    },
    {
        icon: Building2,
        title: __("Multi-branch group"),
        text: __("Clinics across cities or countries, run from one owner’s view."),
        points: [__("Reports for every branch or the whole group"), __("Role-based access for every staff member"), __("EGP, SAR, AED and USD")],
    },
];

const FACTS = [
    { value: '12', label: __("connected modules") },
    { value: '6', label: __("staff roles with their own access") },
    { value: '4', label: __("currencies: EGP, SAR, AED, USD") },
    { value: '2', label: __("languages, with full right-to-left Arabic") },
];

const PLANS = [
    {
        name: 'amigo',
        tone: 'teal',
        fit: __("For a solo clinic getting started"),
        chairs: __("Up to 2"),
        xray: '—',
        features: { '3D model': false, Finance: false, Insurance: true, Inventory: false, 'Online Doc': true, Staff: true, WhatsApp: false, 'AI integration': false },
    },
    {
        name: 'amigo Pro',
        tone: 'blue',
        fit: __("For a growing clinic with a full team"),
        chairs: __("3, expandable"),
        xray: '1',
        featured: true,
        features: { '3D model': false, Finance: true, Insurance: true, Inventory: false, 'Online Doc': true, Staff: true, WhatsApp: true, 'AI integration': false },
    },
    {
        name: 'amigo Ultra',
        tone: 'red',
        fit: __("For advanced multi-chair clinics"),
        chairs: __("5, expandable"),
        xray: __("3, expandable"),
        features: { '3D model': true, Finance: true, Insurance: true, Inventory: true, 'Online Doc': true, Staff: true, WhatsApp: true, 'AI integration': true },
    },
];

const TONES = {
    teal: { bar: 'bg-brand-teal-ink', ring: 'ring-brand-teal/30', text: 'text-brand-teal-ink' },
    blue: { bar: 'bg-brand-blue', ring: 'ring-brand-blue/40', text: 'text-brand-blue' },
    red: { bar: 'bg-brand-red', ring: 'ring-brand-red/30', text: 'text-brand-red' },
};

const SECURITY = [
    { icon: Lock, title: __("Clinic-level isolation"), text: __("Every record is scoped to its practice. One clinic can never read another’s data.") },
    { icon: KeyRound, title: __("Role-based access"), text: __("Managers, consultants, associates, reception and accountants each see only their part.") },
    { icon: DatabaseBackup, title: __("Encrypted backups"), text: __("Scheduled, encrypted backups you can restore — your data stays in your hands.") },
    { icon: Activity, title: __("Hardened by default"), text: __("Strict security headers and CSRF protection on every request.") },
];

const REQUIREMENTS = [
    { icon: Router, title: __("Router"), text: __("Plus a repeater if needed") },
    { icon: Monitor, title: __("Server PC"), text: __("Can be one of the doctors’ PCs") },
    { icon: HardDrive, title: __("Server specs"), text: __("8 GB RAM, 7th-gen CPU or newer, 256 GB storage + 256 GB mirror drive") },
    { icon: Usb, title: __("USB drive"), text: __("32 GB") },
];

const STEPS = [
    { n: '1', title: __("Try it for a month"), text: __("Start on the demo version — no installation needed.") },
    { n: '2', title: __("Install & train"), text: __("We install DOXamigo at your clinic and train your whole team.") },
    { n: '3', title: __("Run the clinic"), text: __("Chair to cash desk on one screen, with follow-up support from our team.") },
];

const FAQ = [
    { q: __("Can I see DOXamigo before I pay anything?"), a: __("Yes. Book a free demo on WhatsApp and we’ll walk you through DOXamigo with sample clinic data, using the screens your team would use every day.") },
    { q: __("How much does DOXamigo cost?"), a: __("It depends on your plan, how many chairs and X-ray PCs you run, and how many branches you have. Message us on WhatsApp with your clinic’s size and we’ll send you a quote.") },
    { q: __("How does the first month work?"), a: __("You start on a demo version of your chosen plan for one month, with no installation needed. After that we install DOXamigo at your clinic and train your team.") },
    { q: __("Can DOXamigo run several branches?"), a: __("Yes. Each branch has its own chairs, rooms and appointments, and owners can see reports for one branch or the whole group. Tell us about your group and we’ll plan the rollout with you.") },
    { q: __("Is training included?"), a: __("Yes. After the first month we install DOXamigo at your clinic and train your whole team — doctors, reception and accounts — with follow-up support from the DOXamigo team.") },
    { q: __("Does it work in Arabic?"), a: __("Yes. Every screen is available in Arabic and English, with full right-to-left layout. Each team member can choose their own language.") },
    { q: __("Where is my clinic’s data stored?"), a: __("On a server inside your clinic, protected by encrypted backups and a mirrored drive. You stay in control of your patient data.") },
    { q: __("Can I add more chairs later?"), a: __("Yes. Pro and Ultra clinics can add chairs at any time, and Ultra clinics can add more X-ray PCs. We’ll include them in your quote.") },
    { q: __("Which payment methods can I record?"), a: __("Cash, InstaPay, POS card, bank transfer, insurance / TPA and installment plans, in EGP, SAR, AED or USD.") },
];

/* ------------------------------------------------------------------ */
/* Helpers                                                              */
/* ------------------------------------------------------------------ */

const LOGIN_HREF = '/admin/login';

function demoHref(contact, plan = null) {
    if (contact?.whatsapp) {
        const text = encodeURIComponent(
            plan
                ? `Hello DOXamigo, I would like a demo and a quote for the ${plan} plan for my clinic.`
                : 'Hello DOXamigo, I would like to book a free demo for my clinic.',
        );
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
        <div data-reveal className={`max-w-2xl ${center ? 'mx-auto text-center' : ''}`}>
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

/**
 * Reveal [data-reveal] elements as they scroll into view. The hidden starting
 * state only applies when the visitor has not asked for reduced motion (see app.css).
 */
function useScrollReveal() {
    useEffect(() => {
        const els = Array.from(document.querySelectorAll('[data-reveal]'));
        if (!('IntersectionObserver' in window)) {
            els.forEach((el) => el.classList.add('is-visible'));
            return undefined;
        }
        const io = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        io.unobserve(entry.target);
                    }
                });
            },
            { rootMargin: '0px 0px -8% 0px', threshold: 0.12 },
        );
        els.forEach((el) => io.observe(el));
        return () => io.disconnect();
    }, []);
}

/* ------------------------------------------------------------------ */
/* Sections                                                             */
/* ------------------------------------------------------------------ */

function Header({ demo }) {
    const [open, setOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);
    const progressRef = useRef(null);

    useEffect(() => {
        const onScroll = () => {
            setScrolled(window.scrollY > 8);
            const max = document.documentElement.scrollHeight - window.innerHeight;
            if (progressRef.current) {
                progressRef.current.style.transform = `scaleX(${max > 0 ? Math.min(window.scrollY / max, 1) : 0})`;
            }
        };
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
            className={`sticky top-0 z-50 transition-colors duration-300 ${scrolled || open
                ? 'bg-white/80 shadow-[0_1px_0_rgba(15,27,51,0.08)] backdrop-blur-xl backdrop-saturate-150'
                : 'bg-transparent'
                }`}
        >
            <nav aria-label={__("Main")} className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                <a href="#top" className={`rounded-md ${focusRing}`} aria-label={__("DOXamigo home")}>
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
                        {__("Sign in")}
                    </a>
                    <ExtLink
                        {...demo}
                        className={`rounded-full bg-brand-red px-4 py-2 text-[0.95rem] font-semibold text-white shadow-sm transition hover:bg-[#c1271b] ${focusRing}`}
                    >
                        {__("Book a free demo")}
                    </ExtLink>
                </div>

                <button
                    type="button"
                    className={`inline-flex h-11 w-11 items-center justify-center rounded-full text-brand-ink md:hidden ${focusRing}`}
                    aria-expanded={open}
                    aria-controls="mobile-menu"
                    aria-label={open ? __("Close menu") : __("Open menu")}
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
                        {__("Sign in")}
                    </a>
                    <ExtLink {...demo} className={`rounded-full bg-brand-red px-4 py-3 text-center font-semibold text-white ${focusRing}`}>
                        {__("Book a free demo")}
                    </ExtLink>
                </div>
            </div>
            <div
                ref={progressRef}
                aria-hidden="true"
                className="absolute inset-x-0 bottom-0 h-0.5 origin-left scale-x-0 bg-gradient-to-l from-brand-blue to-brand-teal rtl:origin-right"
            />
        </header>
    );
}

function Hero({ demo }) {
    return (
        <section id="top" className="relative overflow-hidden">
            <CornerShapes position="top" />
            <div aria-hidden="true" className="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[38rem] bg-[radial-gradient(60%_50%_at_50%_0%,rgba(56,89,168,0.10),transparent_70%)]" />
            <div className="mx-auto max-w-6xl px-4 pb-16 pt-14 text-center sm:px-6 sm:pt-24">
                <p data-reveal className="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-sm font-medium text-slate-700 shadow-sm ring-1 ring-slate-900/10">
                    <BrandMark className="h-3.5 w-auto" />
                    {__("Dental Cloud · Clinic management software")}
                </p>
                <h1 data-reveal data-reveal-delay="1" className="mx-auto mt-6 max-w-4xl text-4xl font-bold tracking-tight text-brand-ink text-balance sm:text-6xl sm:leading-[1.05]">
                    {__("Run your whole dental clinic")}{' '}
                    <span className="bg-gradient-to-l from-brand-blue to-brand-teal bg-clip-text text-transparent">{__("from one screen")}</span>
                </h1>
                <p data-reveal data-reveal-delay="2" className="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-slate-600 text-pretty sm:text-xl">
                    {__("Dental charts, appointments, billing, labs and WhatsApp reminders in one secure system, built for clinics in Egypt and the Gulf.")}
                </p>
                <div data-reveal data-reveal-delay="3" className="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <ExtLink
                        {...demo}
                        className={`group inline-flex min-h-12 items-center gap-2 rounded-full bg-brand-red px-7 text-base font-semibold text-white shadow-lg shadow-brand-red/20 transition hover:bg-[#c1271b] ${focusRing}`}
                    >
                        <MessageCircle className="h-5 w-5" aria-hidden="true" />
                        {__("Book your free demo")}
                    </ExtLink>
                    <a
                        href="#pricing"
                        className={`group inline-flex min-h-12 items-center gap-1.5 rounded-full px-6 text-base font-semibold text-brand-blue hover:bg-brand-blue/5 ${focusRing}`}
                    >
                        {__("Compare plans")}
                        <ArrowRight className="h-4 w-4 transition-transform motion-safe:group-hover:translate-x-0.5 rtl:-scale-x-100" aria-hidden="true" />
                    </a>
                </div>
                <p data-reveal data-reveal-delay="3" className="mt-4 text-sm text-slate-600">{__("Free walkthrough on WhatsApp · From solo clinics to multi-branch groups · No installation needed to start")}</p>

                <div data-reveal="zoom" data-reveal-delay="4" className="relative mx-auto mt-16 max-w-5xl">
                    <div aria-hidden="true" className="absolute -inset-x-6 -bottom-6 top-10 -z-10 rounded-[2.5rem] bg-gradient-to-l from-brand-blue to-brand-teal opacity-90" />
                    <BrowserFrame
                        src="/images/marketing/dashboard.jpg"
                        alt={__("DOXamigo clinic dashboard showing today’s doctors on duty, follow-up requests, gross production, collections, net profit and unpaid balances")}
                        width={1400}
                        height={625}
                        priority
                    />
                </div>

                <ul data-reveal className="mx-auto mt-14 flex max-w-3xl flex-wrap justify-center gap-3">
                    {HIGHLIGHTS.map(({ icon: Icon, label }) => (
                        <li key={label} className="inline-flex items-center gap-2 rounded-full bg-brand-blue/[0.07] px-5 py-2.5 text-[0.95rem] font-semibold text-brand-blue">
                            <Icon className="h-5 w-5" aria-hidden="true" />
                            {label}
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}

function Problems() {
    return (
        <section className="bg-white py-20 sm:py-28" aria-labelledby="problems-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <div data-reveal className="max-w-2xl mx-auto text-center">
                    <Eyebrow>{__("The problem")}</Eyebrow>
                    <h2 id="problems-title" className="mt-3 text-3xl font-bold tracking-tight text-brand-ink text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        {__("Most clinics still run on paper, Excel and chat threads")}
                    </h2>
                </div>
                <ul className="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {PROBLEMS.map(({ icon: Icon, title, text }, i) => (
                        <li key={title} data-reveal data-reveal-delay={i % 4} className="rounded-3xl bg-slate-50 p-7 ring-1 ring-slate-900/5">
                            <span className="inline-flex h-12 w-12 items-center justify-center rounded-full bg-brand-red text-white">
                                <Icon className="h-6 w-6" aria-hidden="true" />
                            </span>
                            <h3 className="mt-5 text-lg font-semibold text-brand-ink">{title}</h3>
                            <p className="mt-2 leading-relaxed text-slate-600">{text}</p>
                        </li>
                    ))}
                </ul>
                <p data-reveal className="mt-12 text-center text-xl text-slate-700 text-balance">
                    <Wordmark className="text-xl" /> {__("puts the whole clinic on one screen, from the chair to the cash desk.")}
                </p>
            </div>
        </section>
    );
}

function Reasons() {
    return (
        <section className="py-20 sm:py-28" aria-labelledby="why-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <div data-reveal className="max-w-2xl">
                    <Eyebrow>{__("Why DOXamigo")}</Eyebrow>
                    <h2 id="why-title" className="mt-3 text-3xl font-bold tracking-tight text-brand-ink text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        {__("Built with dentists, for the way clinics really work")}
                    </h2>
                </div>
                <ul className="mt-14 grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                    {REASONS.map(({ icon: Icon, title, text }, i) => (
                        <li key={title} data-reveal data-reveal-delay={i % 4} className="flex gap-4">
                            <span
                                className={`inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl ${['bg-brand-blue/10 text-brand-blue', 'bg-brand-red/10 text-brand-red', 'bg-brand-teal/10 text-brand-teal-ink'][i % 3]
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

function Showcase({ demo }) {
    return (
        <section id="product" className="scroll-mt-20 bg-white py-20 sm:py-28" aria-labelledby="showcase-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <SectionHeading
                    eyebrow={__("See it in action")}
                    title={<span id="showcase-title">{__("Real DOXamigo screens, built for real clinic days")}</span>}
                    lead={__("Shown with sample clinic data. Every screen shares the same patient record, so nothing is typed twice.")}
                />
                <div className="mt-16 space-y-20 sm:space-y-28">
                    {SHOWCASE.map(({ id, tone, eyebrow, title, points, img }, i) => (
                        <article key={id} className="grid items-center gap-10 lg:grid-cols-[1fr_1.35fr] lg:gap-16">
                            <div data-reveal className={i % 2 === 1 ? 'lg:order-2' : ''}>
                                <Eyebrow>{eyebrow}</Eyebrow>
                                <h3 className={`mt-3 text-3xl font-bold tracking-tight text-balance sm:text-4xl sm:leading-[1.12] ${tone}`}>{title}</h3>
                                <ul className="mt-7 space-y-3.5">
                                    {points.map((p) => (
                                        <li key={p} className="flex gap-3 text-lg leading-snug text-slate-700">
                                            <Check className="mt-1 h-5 w-5 shrink-0 text-brand-teal-ink" aria-hidden="true" />
                                            {p}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                            <div data-reveal="zoom" data-reveal-delay="1" className={i % 2 === 1 ? 'lg:order-1' : ''}>
                                <BrowserFrame {...img} />
                            </div>
                        </article>
                    ))}
                </div>
                <div data-reveal className="mt-20 flex flex-col items-center gap-3 text-center">
                    <p className="text-xl font-semibold text-brand-ink text-balance">{__("Want to see it with your own clinic’s workflow?")}</p>
                    <ExtLink
                        {...demo}
                        className={`inline-flex min-h-12 items-center gap-2 rounded-full bg-brand-red px-7 text-base font-semibold text-white shadow-lg shadow-brand-red/20 transition hover:bg-[#c1271b] ${focusRing}`}
                    >
                        <MessageCircle className="h-5 w-5" aria-hidden="true" />
                        {__("Book your free demo")}
                    </ExtLink>
                </div>
            </div>
        </section>
    );
}

function Roles() {
    return (
        <section className="py-20 sm:py-28" aria-labelledby="roles-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <SectionHeading
                    eyebrow={__("For your whole team")}
                    title={<span id="roles-title">{__("Built for every role in your clinic")}</span>}
                    lead={__("Everyone signs in to the same system and sees only what their job needs.")}
                />
                <ul className="mt-14 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    {ROLES.map(({ icon: Icon, title, text }, i) => (
                        <li key={title} data-reveal data-reveal-delay={i % 4} className="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-900/10">
                            <span className="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-teal/10 text-brand-teal-ink">
                                <Icon className="h-6 w-6" aria-hidden="true" />
                            </span>
                            <h3 className="mt-4 text-lg font-semibold text-brand-ink">{title}</h3>
                            <p className="mt-1.5 leading-relaxed text-slate-600">{text}</p>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}

/** Mobile-only sticky CTA, shown once the hero CTA has scrolled away. */
function MobileCta({ demo }) {
    const [show, setShow] = useState(false);
    useEffect(() => {
        const onScroll = () => setShow(window.scrollY > 700);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        return () => window.removeEventListener('scroll', onScroll);
    }, []);
    return (
        <div
            className={`fixed inset-x-0 bottom-0 z-40 border-t border-slate-900/10 bg-white/90 p-3 backdrop-blur-xl transition-transform duration-300 md:hidden ${show ? 'translate-y-0' : 'translate-y-full'}`}
            aria-hidden={!show}
        >
            <ExtLink
                {...demo}
                tabIndex={show ? 0 : -1}
                className={`flex min-h-12 items-center justify-center gap-2 rounded-full bg-brand-red text-base font-semibold text-white ${focusRing}`}
            >
                <MessageCircle className="h-5 w-5" aria-hidden="true" />
                {__("Book your free demo")}
            </ExtLink>
        </div>
    );
}

function Modules() {
    return (
        <section id="modules" className="scroll-mt-20 py-20 sm:py-28" aria-labelledby="modules-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <div data-reveal className="mx-auto max-w-2xl text-center">
                    <Eyebrow>{__("Everything in one place")}</Eyebrow>
                    <h2 id="modules-title" className="mt-3 text-3xl font-bold tracking-tight text-brand-ink text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        {__("One system, from the chair to the cash desk")}
                    </h2>
                    <p className="mt-4 text-lg leading-relaxed text-slate-600">{__("Switch on the modules your clinic needs. Each one shares the same patient record.")}</p>
                </div>
                <ul className="mt-14 grid gap-px overflow-hidden rounded-3xl bg-slate-900/10 ring-1 ring-slate-900/10 sm:grid-cols-2 lg:grid-cols-3">
                    {MODULES.map(({ icon: Icon, title, text }, i) => (
                        <li key={title} data-reveal data-reveal-delay={i % 4} className="bg-white p-7 sm:p-8">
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
                <div data-reveal className="max-w-2xl">
                    <p className="text-sm font-semibold uppercase tracking-[0.18em] text-[#5fd3bd]">{__("Getting started")}</p>
                    <h2 id="how-title" className="mt-3 text-3xl font-bold tracking-tight text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        {__("Live in your clinic in three steps")}
                    </h2>
                </div>
                <ol className="mt-14 grid gap-6 md:grid-cols-3">
                    {STEPS.map((s) => (
                        <li key={s.n} data-reveal data-reveal-delay={Number(s.n) - 1} className="rounded-3xl bg-white/[0.06] p-8 ring-1 ring-white/10">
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

function VisitFlow() {
    return (
        <section className="py-20 sm:py-28" aria-labelledby="flow-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <SectionHeading
                    eyebrow={__("One visit, start to finish")}
                    title={<span id="flow-title">{__("From the first message to the doctor’s commission")}</span>}
                    lead={__("Every step of a patient visit is connected, so your team never re-types what the last person already entered.")}
                />
                <ol className="relative mt-14 grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
                    {VISIT_FLOW.map(({ icon: Icon, title, text }, i) => (
                        <li key={title} data-reveal data-reveal-delay={i % 4} className="relative rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-900/10">
                            <div className="flex items-center gap-3">
                                <span className="inline-flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-l from-brand-blue to-brand-teal text-white">
                                    <Icon className="h-5 w-5" aria-hidden="true" />
                                </span>
                                <span className="text-sm font-semibold text-slate-500">{String(i + 1).padStart(2, '0')}</span>
                            </div>
                            <h3 className="mt-4 text-lg font-semibold text-brand-ink">{title}</h3>
                            <p className="mt-1.5 text-[0.95rem] leading-relaxed text-slate-600">{text}</p>
                        </li>
                    ))}
                </ol>
            </div>
        </section>
    );
}

function Scale({ demo }) {
    return (
        <section id="scale" className="scroll-mt-20 bg-brand-ink py-20 text-white sm:py-28" aria-labelledby="scale-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <div data-reveal className="max-w-3xl">
                    <p className="text-sm font-semibold uppercase tracking-[0.18em] text-[#5fd3bd]">{__("Built to scale")}</p>
                    <h2 id="scale-title" className="mt-3 text-3xl font-bold tracking-tight text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        {__("From a single chair to a dental group across the region")}
                    </h2>
                    <p className="mt-4 text-lg leading-relaxed text-slate-300">
                        {__("Start with one clinic and add chairs, doctors and branches as you grow. Your patients, history and numbers move with you.")}
                    </p>
                </div>
                <ul className="mt-14 grid gap-6 md:grid-cols-3">
                    {SCALE.map(({ icon: Icon, title, text, points }, i) => (
                        <li key={title} data-reveal data-reveal-delay={i} className="flex flex-col rounded-3xl bg-white/[0.06] p-8 ring-1 ring-white/10">
                            <span className="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white/10">
                                <Icon className="h-6 w-6" aria-hidden="true" />
                            </span>
                            <h3 className="mt-5 text-xl font-semibold">{title}</h3>
                            <p className="mt-2 leading-relaxed text-slate-300">{text}</p>
                            <ul className="mt-6 space-y-3 border-t border-white/10 pt-6">
                                {points.map((p) => (
                                    <li key={p} className="flex gap-2.5 text-[0.95rem] text-white/90">
                                        <Check className="mt-0.5 h-5 w-5 shrink-0 text-[#5fd3bd]" aria-hidden="true" />
                                        {p}
                                    </li>
                                ))}
                            </ul>
                        </li>
                    ))}
                </ul>
                <dl className="mt-16 grid gap-8 border-t border-white/10 pt-12 sm:grid-cols-2 lg:grid-cols-4">
                    {FACTS.map(({ value, label }) => (
                        <div key={label} data-reveal>
                            <dt className="sr-only">{label}</dt>
                            <dd>
                                <span className="block bg-gradient-to-l from-[#7f9be0] to-[#5fd3bd] bg-clip-text text-5xl font-bold tracking-tight text-transparent">{value}</span>
                                <span className="mt-2 block text-slate-300">{label}</span>
                            </dd>
                        </div>
                    ))}
                </dl>
                <div data-reveal className="mt-14 flex flex-col items-start gap-4 rounded-3xl bg-gradient-to-l from-brand-blue to-brand-teal p-8 sm:flex-row sm:items-center sm:justify-between sm:p-10">
                    <div>
                        <h3 className="text-2xl font-bold text-balance">{__("Running a dental group or chain?")}</h3>
                        <p className="mt-2 max-w-xl text-white/90">{__("Talk to the DOXamigo owners directly. We’ll plan the rollout, training and pricing around your branches.")}</p>
                    </div>
                    <ExtLink
                        {...demo}
                        className="inline-flex min-h-12 shrink-0 items-center gap-2 rounded-full bg-white px-7 text-base font-semibold text-brand-blue shadow-lg transition hover:bg-white/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                    >
                        <MessageCircle className="h-5 w-5" aria-hidden="true" />
                        {__("Talk to the owners")}
                    </ExtLink>
                </div>
            </div>
        </section>
    );
}

function Pricing({ contact }) {
    return (
        <section id="pricing" className="scroll-mt-20 py-20 sm:py-28" aria-labelledby="pricing-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <div data-reveal className="mx-auto max-w-2xl text-center">
                    <Eyebrow>{__("Plans")}</Eyebrow>
                    <h2 id="pricing-title" className="mt-3 text-3xl font-bold tracking-tight text-brand-ink text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        {__("A plan for every size of clinic")}
                    </h2>
                    <p className="mt-4 text-lg leading-relaxed text-slate-600">
                        {__("Every clinic is different, so we price each one around its chairs, X-ray PCs and branches. Pick the plan that sounds like you and we’ll send a quote.")}
                    </p>
                </div>

                <ul className="mt-14 grid items-start gap-6 lg:grid-cols-3">
                    {PLANS.map((plan, i) => {
                        const t = TONES[plan.tone];
                        return (
                            <li
                                key={plan.name}
                                data-reveal
                                data-reveal-delay={i}
                                className={`relative overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ${plan.featured ? `ring-2 ${t.ring} lg:-mt-4 shadow-xl` : 'ring-slate-900/10'}`}
                            >
                                <div className={`${t.bar} flex items-center justify-between px-7 py-5 text-white`}>
                                    <h3 className="font-brand text-2xl font-bold" translate="no">{plan.name}</h3>
                                    {plan.featured && <span className="rounded-full bg-white/20 px-3 py-1 text-xs font-semibold">{__("Most popular")}</span>}
                                </div>
                                <div className="p-7">
                                    <p className="text-lg font-semibold text-brand-ink">{plan.fit}</p>

                                    <dl className="mt-5 grid grid-cols-2 gap-3 border-t border-slate-200 pt-5 text-sm">
                                        <div>
                                            <dt className="text-slate-600">{__("Chairs")}</dt>
                                            <dd className="font-semibold text-brand-ink">{plan.chairs}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-slate-600">{__("X-ray PCs")}</dt>
                                            <dd className="font-semibold text-brand-ink">{plan.xray === '—' ? <span aria-label={__("None")}>—</span> : plan.xray}</dd>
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
                                                    <span className="sr-only">{on ? __(" — included") : __(" — not included")}</span>
                                                </span>
                                            </li>
                                        ))}
                                    </ul>

                                    <ExtLink
                                        {...demoHref(contact, plan.name)}
                                        className={`mt-7 flex min-h-12 items-center justify-center gap-2 rounded-full text-base font-semibold transition ${focusRing} ${plan.featured ? 'bg-brand-blue text-white hover:bg-[#2f4c90]' : 'bg-slate-900/5 text-brand-ink hover:bg-slate-900/10'
                                            }`}
                                    >
                                        <MessageCircle className="h-5 w-5" aria-hidden="true" />
                                        {__("Get a quote")}
                                    </ExtLink>
                                </div>
                            </li>
                        );
                    })}
                </ul>

                <p data-reveal className="mx-auto mt-10 max-w-2xl text-center text-slate-600">
                    {__("Every plan starts with a one-month demo version — no installation needed. After that we install DOXamigo at your clinic and train your team.")}
                </p>
            </div>
        </section>
    );
}

function Security() {
    return (
        <section id="security" className="scroll-mt-20 bg-white py-20 sm:py-28" aria-labelledby="security-title">
            <div className="mx-auto grid max-w-6xl gap-14 px-4 sm:px-6 lg:grid-cols-2">
                <div>
                    <Eyebrow>{__("Security & requirements")}</Eyebrow>
                    <h2 id="security-title" className="mt-3 text-3xl font-bold tracking-tight text-brand-ink text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                        {__("Patient data deserves serious protection")}
                    </h2>
                    <ul className="mt-10 space-y-7">
                        {SECURITY.map(({ icon: Icon, title, text }, i) => (
                            <li key={title} data-reveal data-reveal-delay={i % 4} className="flex gap-4">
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
                <div data-reveal data-reveal-delay="1" className="rounded-3xl bg-slate-50 p-8 ring-1 ring-slate-900/5 sm:p-10">
                    <h3 className="text-xl font-semibold text-brand-ink">{__("What your clinic needs")}</h3>
                    <p className="mt-2 text-slate-600">{__("DOXamigo runs on a server inside your clinic. Here’s the hardware we install on.")}</p>
                    <ul className="mt-8 space-y-6">
                        {REQUIREMENTS.map(({ icon: Icon, title, text }, i) => (
                            <li key={title} data-reveal data-reveal-delay={i % 4} className="flex gap-4">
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
                <SectionHeading eyebrow={__("FAQ")} title={__("Questions clinics ask us")} />
                <div className="mt-12 divide-y divide-slate-200 border-y border-slate-200">
                    {FAQ.map(({ q, a }) => (
                        <details key={q} data-reveal className="group py-2">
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
            label: __("WhatsApp"),
            value: `+${contact.whatsapp}`,
            href: `https://wa.me/${contact.whatsapp}`,
            external: true,
        },
        contact?.phone && { icon: Phone, label: __("Phone"), value: contact.phone, href: contact.phoneHref },
        contact?.email && { icon: Mail, label: __("Email"), value: contact.email, href: `mailto:${contact.email}` },
        contact?.hours && { icon: Clock, label: __("Working hours"), value: contact.hours },
    ].filter(Boolean);

    return (
        <section id="contact" className="scroll-mt-20 px-4 pb-20 sm:px-6 sm:pb-28" aria-labelledby="contact-title">
            <div data-reveal="zoom" className="relative mx-auto max-w-6xl overflow-hidden rounded-[2rem] bg-gradient-to-l from-brand-blue to-[#00806a] px-6 py-14 text-white sm:px-14 sm:py-16">
                <BrandMark className="pointer-events-none absolute -end-16 -top-10 h-64 w-auto opacity-15 [&_path]:fill-white" />
                <div className="relative grid gap-12 lg:grid-cols-[1.3fr_1fr] lg:items-center">
                    <div>
                        <div className="flex items-center gap-3">
                            <Headphones className="h-7 w-7" aria-hidden="true" />
                            <p className="text-sm font-semibold uppercase tracking-[0.18em] text-white/85">{__("Support")}</p>
                        </div>
                        <h2 id="contact-title" className="mt-4 text-3xl font-bold tracking-tight text-balance sm:text-[2.6rem] sm:leading-[1.1]">
                            {__("See DOXamigo running in your clinic")}
                        </h2>
                        <p className="mt-4 max-w-xl text-lg leading-relaxed text-white/90">
                            {__("Message us on WhatsApp and we’ll walk you through DOXamigo for free. When you’re ready, we handle installation, team training and follow-up.")}
                        </p>
                        <ExtLink
                            {...demo}
                            className="mt-8 inline-flex min-h-12 items-center gap-2 rounded-full bg-white px-7 text-base font-semibold text-brand-red shadow-lg transition hover:bg-white/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                        >
                            <MessageCircle className="h-5 w-5" aria-hidden="true" />
                            {__("Book your free demo")}
                        </ExtLink>
                        <p className="mt-3 text-sm text-white/85">{__("No commitment · Quotes for single clinics and groups · Arabic & English support")}</p>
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

function SiteFooter({ contact }) {
    const year = new Date().getFullYear();
    return (
        <footer className="relative overflow-hidden bg-white pb-28 pt-14 sm:pb-32">
            <div className="mx-auto flex max-w-6xl flex-col items-center gap-6 px-4 text-center sm:px-6">
                <BrandLogo />
                <p className="text-sm font-semibold uppercase tracking-[0.3em] text-brand-teal-ink">{__("Dental Cloud")}</p>
                <nav aria-label={__("Footer")}>
                    <ul className="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm text-slate-600">
                        {NAV.map((n) => (
                            <li key={n.href}>
                                <a href={n.href} className={`rounded hover:text-brand-ink ${focusRing}`}>{n.label}</a>
                            </li>
                        ))}
                        <li>
                            <a href={LOGIN_HREF} className={`rounded hover:text-brand-ink ${focusRing}`}>{__("Sign in")}</a>
                        </li>
                    </ul>
                </nav>
                {(contact?.email || contact?.phone) && (
                    <address className="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm not-italic text-slate-700">
                        {contact.phone && (
                            <a href={contact.phoneHref} className={`inline-flex items-center gap-1.5 rounded hover:text-brand-blue ${focusRing}`}>
                                <Phone className="h-4 w-4" aria-hidden="true" />
                                <span dir="ltr">{contact.phone}</span>
                            </a>
                        )}
                        {contact.email && (
                            <a href={`mailto:${contact.email}`} className={`inline-flex items-center gap-1.5 rounded hover:text-brand-blue ${focusRing}`}>
                                <Mail className="h-4 w-4" aria-hidden="true" />
                                {contact.email}
                            </a>
                        )}
                    </address>
                )}
                <p className="text-sm text-slate-500">© {year} {__("DOXamigo. All rights reserved.")}</p>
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
    useScrollReveal();
    return (
        <>
            <Head title={__("DOXamigo — Dental clinic management software")} />

            <div className="min-h-screen bg-[#f6f8fc] font-brand text-brand-ink antialiased selection:bg-brand-blue selection:text-white">
                <a
                    href="#main"
                    className="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-[60] focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:font-semibold focus:shadow-lg"
                >
                    {__("Skip to content")}
                </a>
                <Header demo={demo} />
                <main id="main">
                    <Hero demo={demo} />
                    <Problems />
                    <Reasons />
                    <VisitFlow />
                    <Showcase demo={demo} />
                    <Roles />
                    <Scale demo={demo} />
                    <Modules />
                    <HowItWorks />
                    <Pricing contact={contact} />
                    <Security />
                    <Faq />
                    <Contact contact={contact} demo={demo} />
                </main>
                <SiteFooter contact={contact} />
                <MobileCta demo={demo} />
            </div>
        </>
    );
}
