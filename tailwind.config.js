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

    // dark: classes apply when <html> has the "dark" class. components/theme-script.blade.php sets it
    // before the page draws: from the person's choice, or on "auto" from the computer's setting.
    darkMode: 'selector',

    theme: {
        extend: {
            fontFamily: {
                // Inter, bundled in resources/fonts (see app.css); system fonts while it loads.
                sans: ['Inter', 'system-ui', '-apple-system', '"Segoe UI"', 'Roboto', '"Helvetica Neue"', 'Arial', ...defaultTheme.fontFamily.sans],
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
                side: token('side'),
                // Fixed, not a token: red text on the always-dark sign-in panel (5:1 contrast on the sidebar black).
                'star-on-dark': '#ff4d52',
            },
            boxShadow: {
                card: '0 1px 2px rgb(16 24 40 / 0.06)',
            },
        },
    },

    plugins: [forms],
};
