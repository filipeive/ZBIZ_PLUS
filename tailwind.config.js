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
                sans: ['"Plus Jakarta Sans"', 'Inter', ...defaultTheme.fontFamily.sans],
                heading: ['"Plus Jakarta Sans"', 'sans-serif'],
                body: ['Inter', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                brand: {
                    50: '#f0fdf4',
                    100: '#dcfce7',
                    200: '#bbf7d0',
                    300: '#86efac',
                    400: '#4ade80',
                    500: '#10b981',
                    600: '#059669',
                    700: '#047857',
                    800: '#065f46',
                    900: '#064e3b',
                    DEFAULT: '#166534',
                    dark: '#124D2A',
                    soft: '#E8F5EE'
                },
                // Tenant brand (see resources/css/tokens.css). Use for primary actions, selected
                // states, focus rings and brand accents. Never for status meaning.
                tenant: {
                    DEFAULT: 'rgb(var(--brand-primary-rgb) / <alpha-value>)',
                    hover: 'rgb(var(--brand-primary-hover-rgb) / <alpha-value>)',
                    contrast: 'rgb(var(--brand-on-primary-rgb) / <alpha-value>)',
                    ink: 'rgb(var(--brand-ink-rgb) / <alpha-value>)',
                },
                // Semantic status colours, independent of the tenant brand.
                status: {
                    success: 'rgb(var(--status-success-rgb) / <alpha-value>)',
                    warning: 'rgb(var(--status-warning-rgb) / <alpha-value>)',
                    danger: 'rgb(var(--status-danger-rgb) / <alpha-value>)',
                    info: 'rgb(var(--status-info-rgb) / <alpha-value>)',
                },
                ink: '#0F1A15',
                muted: '#5A6B62',
                line: '#E2E8E4',
                surface: {
                    DEFAULT: '#F7F8F6',
                    base: 'rgb(var(--color-surface-base) / <alpha-value>)',
                    card: 'rgb(var(--color-surface-card) / <alpha-value>)',
                    hover: 'rgb(var(--color-surface-hover) / <alpha-value>)',
                    active: 'rgb(var(--color-surface-active) / <alpha-value>)',
                },
                border: {
                    default: 'rgb(var(--color-border-default) / <alpha-value>)',
                },
                content: {
                    main: 'rgb(var(--color-content-main) / <alpha-value>)',
                    dimmed: 'rgb(var(--color-content-dimmed) / <alpha-value>)',
                },
                navy: {
                    800: '#0f172a',
                    900: '#091e3a',
                    950: '#071529',
                }
            },
            boxShadow: {
                'soft': '0 4px 24px -4px rgba(15, 26, 21, 0.07)',
                'card': '0 14px 40px -16px rgba(15, 26, 21, 0.12)',
                'receipt': '0 22px 50px -18px rgba(15, 26, 21, 0.16)'
            }
        },
    },

    plugins: [forms],
};
