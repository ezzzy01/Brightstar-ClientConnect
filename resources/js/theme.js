/**
 * Light / dark / auto.
 * The choice lives in localStorage under "theme": "light" or "dark"; nothing saved means auto,
 * which follows the computer. components/theme-script.blade.php applies it before the page draws;
 * this file keeps it right afterwards: the switch in the top bar, the computer changing mode while
 * on auto, and another tab changing the choice.
 * Anything drawn with JavaScript (the dashboard charts) listens for the "themechange" event.
 */
const media = window.matchMedia('(prefers-color-scheme: dark)');

function savedChoice() {
    try {
        const value = localStorage.getItem('theme');
        return value === 'light' || value === 'dark' ? value : 'auto';
    } catch {
        return 'auto'; // storage blocked (some private modes)
    }
}

function apply(choice = savedChoice()) {
    const dark = choice === 'dark' || (choice === 'auto' && media.matches);
    const root = document.documentElement;
    if (root.classList.contains('dark') !== dark) {
        root.classList.toggle('dark', dark);
        document.dispatchEvent(new CustomEvent('themechange', { detail: { dark } }));
    }
}

export function initTheme(Alpine) {
    media.addEventListener('change', () => apply());                              // the computer switched
    window.addEventListener('storage', (event) => event.key === 'theme' && apply()); // another tab switched

    // The switch in the top bar (layouts/theme-switch.blade.php).
    Alpine.data('themeSwitch', () => ({
        open: false,
        choice: savedChoice(),

        choose(value) {
            this.choice = value;
            this.open = false;
            try {
                if (value === 'auto') {
                    localStorage.removeItem('theme');
                } else {
                    localStorage.setItem('theme', value);
                }
            } catch {
                // Storage blocked: the choice still applies until the page is closed.
            }
            apply(value);
        },
    }));
}
