import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// "R G B" CSS variable -> Tailwind colour that still supports opacity (bg-brand/10).
const token = (name) => `rgb(var(--${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/Enums/**/*.php', // badge colours are defined in enums
    ],

    // dark: classes apply when the computer is in dark mode, on pages marked <html class="theme-auto">.
    darkMode: ['variant', '@media (prefers-color-scheme: dark) { &:where(.theme-auto, .theme-auto *) }'],

    theme: {
        extend: {
            fontFamily: {
                // System fonts, like Brightstar Insights: no font download, fast, familiar.
                sans: ['system-ui', '-apple-system', '"Segoe UI"', 'Roboto', '"Helvetica Neue"', 'Arial', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                page: token('page'),
                surface: token('surface'),
                sunken: token('sunken'),
                tint: token('tint'),
                line: { DEFAULT: token('line'), strong: token('line-strong') },
                ink: token('ink'),
                muted: token('muted'),
                faint: token('faint'),
                brand: { DEFAULT: token('brand'), hover: token('brand-hover'), soft: token('brand-soft'), text: token('brand-text') },
                'on-brand': token('on-brand'),
                star: token('star'),
                good: { DEFAULT: token('good'), soft: token('good-soft') },
                warn: { DEFAULT: token('warn'), soft: token('warn-soft') },
                bad: { DEFAULT: token('bad'), soft: token('bad-soft') },
            },
            boxShadow: {
                card: '0 1px 2px rgb(16 24 40 / 0.06)',
            },
        },
    },

    plugins: [forms],
};
