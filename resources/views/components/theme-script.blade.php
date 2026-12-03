{{-- Light or dark, decided in <head> before the page draws, so it never flashes the wrong colours.
     localStorage "theme" holds the person's choice: "light" or "dark". Nothing saved means auto,
     which follows the computer's setting. resources/js/theme.js runs the switch and live changes. --}}
<script>
    (() => {
        let choice = null;
        try { choice = localStorage.getItem('theme'); } catch (e) { /* storage blocked: auto */ }
        const dark = choice === 'dark' || (choice !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    })();
</script>
