// "← Back to …" links (components/back-link). The link's address is the page you came from,
// so when the previous entry in this tab's history is that same page, step back in history:
// the browser restores the scroll position and the filters exactly as you left them.
// Otherwise (opened in a new tab, or after a reload), it stays an ordinary link.
export function initBackLinks() {
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-back]');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return; // Ctrl/middle-click opens the list in a new tab as usual.
        }
        if (document.referrer === link.href && window.history.length > 1) {
            event.preventDefault();
            window.history.back();
        }
    });
}
