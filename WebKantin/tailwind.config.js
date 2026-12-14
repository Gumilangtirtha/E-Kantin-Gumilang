import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Quicksand', 'Inter', ...defaultTheme.fontFamily.sans],
                brand: ['Orbitron', 'Inter', ...defaultTheme.fontFamily.sans],
            },

            /* ══════════════════════════════════════════════════════════════
               E-KANTIN BRAND PALETTE — "EMERALD LUXE"
               Sinkron 1:1 dengan Android (Color.kt + Theme.kt).
               Setiap pemakaian warna WAJIB berpasangan light/dark, contoh:
                 bg-white        dark:bg-surface-900
                 text-surface-900 dark:text-white
                 border-surface-200 dark:border-surface-800
               ══════════════════════════════════════════════════════════════ */
            colors: {
                // Aksen standar (biru) — bukan hijau
                primary: {
                    50: '#EFF6FF',
                    100: '#DBEAFE',
                    200: '#BFDBFE',
                    300: '#93C5FD',
                    400: '#60A5FA',
                    500: '#3B82F6',
                    600: '#2563EB',
                    700: '#1D4ED8',
                    800: '#1E40AF',
                    900: '#1E3A8A',
                    950: '#172554',
                    DEFAULT: '#2563EB',
                },
                // Alias semantik agar kode baru lebih mudah dibaca
                brand: {
                    50: '#EFF6FF',
                    100: '#DBEAFE',
                    200: '#BFDBFE',
                    300: '#93C5FD',
                    400: '#60A5FA',
                    500: '#3B82F6',
                    600: '#2563EB',
                    700: '#1D4ED8',
                    800: '#1E40AF',
                    900: '#1E3A8A',
                    950: '#172554',
                    DEFAULT: '#2563EB',
                },
                // Aksen elegan (champagne gold) — = MaterialTheme tertiary
                secondary: {
                    50: '#FCF8EC',
                    100: '#F8F0D3',
                    200: '#F1E0A6',
                    300: '#E8CB74',
                    400: '#DCB44C',
                    500: '#C69E2E',
                    600: '#9D7A18',
                    700: '#7A5D12',
                    800: '#5B440E',
                    900: '#3D2D09',
                    DEFAULT: '#C69E2E',
                },
                // Netral murni (slate) untuk light/dark mode standar
                surface: {
                    0: '#FFFFFF',
                    50: '#F8FAFC',
                    100: '#F1F5F9',
                    200: '#E2E8F0',
                    300: '#CBD5E1',
                    400: '#94A3B8',
                    500: '#64748B',
                    600: '#475569',
                    700: '#334155',
                    800: '#1E293B',
                    900: '#0F172A',
                    950: '#020617',
                    DEFAULT: '#F8FAFC',
                },
                // Status semantik (foreground) + container lembut
                success: { DEFAULT: '#067F58', light: '#E6F6EF', dark: '#2FD3A0' },
                warning: { DEFAULT: '#B45309', light: '#FDF3E2', dark: '#F7B955' },
                info: { DEFAULT: '#1D4ED8', light: '#E8EFFD', dark: '#8FB0FF' },
                danger: { DEFAULT: '#B3261E', light: '#FBE3E1', dark: '#FFB4AB' },
                // Warna data-viz (grafik dashboard)
                chart: {
                    teal: '#2563EB',
                    mint: '#60A5FA',
                    gold: '#DCB44C',
                    slate: '#94A3B8',
                    danger: '#B3261E',
                },
            },

            borderRadius: {
                card: '1.25rem', // 20px — samakan dengan Shapes.kt (large)
                field: '1rem', // 16px — samakan dengan shapes.medium
                btn: '0.875rem',
                sheet: '1.75rem',
                pill: '9999px',
            },

            /* ──────────────────────────────────────────────────────────────
               SOFT-3D ELEVATION — otomatis menyesuaikan mode.
               Nilai sebenarnya ada di CSS variable (resources/css/app.css):
                 :root  → bayangan hangat & lembut (light)
                 .dark  → bayangan pekat + hairline terang (dark)
               Artinya cukup tulis `shadow-soft`, `hover:shadow-soft-lg`,
               tanpa perlu `dark:shadow-...` — variabelnya sudah berganti.
               ────────────────────────────────────────────────────────────── */
            boxShadow: {
                'soft-xs': 'var(--elev-xs, 0 1px 2px rgba(15,23,42,0.06))',
                'soft-sm': 'var(--elev-sm, 0 2px 6px -1px rgba(15,23,42,0.08), 0 1px 2px rgba(15,23,42,0.04))',
                soft: 'var(--elev, 0 8px 24px -12px rgba(15,23,42,0.18), 0 2px 6px -2px rgba(15,23,42,0.08))',
                'soft-md': 'var(--elev-md, 0 14px 32px -16px rgba(15,23,42,0.22), 0 4px 10px -4px rgba(15,23,42,0.10))',
                'soft-lg': 'var(--elev-lg, 0 24px 48px -24px rgba(15,23,42,0.28), 0 8px 18px -8px rgba(15,23,42,0.12))',
                'soft-xl': 'var(--elev-xl, 0 36px 64px -32px rgba(15,23,42,0.32), 0 12px 24px -12px rgba(15,23,42,0.14))',
                'soft-3d': 'var(--elev-3d, 0 12px 28px -14px rgba(15,23,42,0.30), 0 3px 8px -4px rgba(15,23,42,0.12))',
                // Varian eksplisit (untuk kasus khusus di atas latar tertentu)
                'soft-3d-dark':
                    'inset 0 1px 0 rgba(255,255,255,0.05), inset 0 -1px 0 rgba(0,0,0,0.45), 0 16px 36px -18px rgba(0,0,0,0.85), 0 4px 10px -6px rgba(0,0,0,0.70)',
                'inner-hair': 'var(--inset-hair, inset 0 0 0 1px rgba(15,23,42,0.05))',
                'glow-primary': '0 10px 30px -12px rgba(37,99,235,0.45)',
                'glow-gold': '0 10px 30px -12px rgba(198,158,46,0.50)',
                'focus-ring': '0 0 0 4px rgba(18,161,140,0.22)',
            },

            transitionTimingFunction: {
                luxe: 'cubic-bezier(.22,1,.36,1)',
            },

            backgroundImage: {
                'brand-gradient': 'linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #334155 100%)',
                'brand-gradient-soft': 'linear-gradient(135deg, #DBEAFE 0%, #F8FAFC 60%)',
                'gold-gradient': 'linear-gradient(135deg, #E8CB74 0%, #C69E2E 55%, #9D7A18 100%)',
                'mesh-brand':
                    'radial-gradient(at 12% 8%, rgba(37,99,235,0.10) 0px, transparent 55%), radial-gradient(at 88% 0%, rgba(148,163,184,0.14) 0px, transparent 50%), radial-gradient(at 70% 92%, rgba(30,64,175,0.10) 0px, transparent 55%)',
            },

            keyframes: {
                'fade-up': {
                    from: { opacity: '0', transform: 'translateY(12px)' },
                    to: { opacity: '1', transform: 'translateY(0)' },
                },
                shimmer: {
                    '0%': { backgroundPosition: '-200% 0' },
                    '100%': { backgroundPosition: '200% 0' },
                },
            },
            animation: {
                'fade-up': 'fade-up .4s cubic-bezier(.22,1,.36,1) both',
                shimmer: 'shimmer 2.4s linear infinite',
            },
        },
    },
    plugins: [forms],
};
