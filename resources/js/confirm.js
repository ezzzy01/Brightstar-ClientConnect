/**
 * "Are you sure?" before a form does something that can't be undone.
 *
 * A form opts in with data-confirm="Delete Tan Hah Nam? ..." (and data-confirm-button="Delete customer").
 * The question is ordinary attribute text that Blade escapes like any other text, so a name such as
 * O'Neil needs no special JavaScript escaping, and the views need no inline onsubmit="..." handlers
 * (which a Content-Security-Policy would have to allow).
 *
 * One <dialog> (components/confirm-dialog) asks. showModal() makes the rest of the page inert, keeps the
 * focus inside, and closes on Escape.
 */
export function initConfirm() {
    const dialog = document.getElementById('confirm-dialog');
    if (! dialog) {
        return;
    }
    const message = dialog.querySelector('[data-confirm-message]');
    const yes = dialog.querySelector('[data-confirm-yes]');
    let waiting = null;   // the form (and the button that sent it) while the question is open
    let confirmed = null; // the form the person said yes to: its next submit goes through

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (! (form instanceof HTMLFormElement) || ! form.dataset.confirm || form === confirmed) {
            return;
        }
        event.preventDefault();
        waiting = { form, submitter: event.submitter };
        message.textContent = form.dataset.confirm;
        yes.textContent = form.dataset.confirmButton || 'Delete';
        dialog.returnValue = ''; // it keeps the last answer otherwise
        dialog.showModal();
    });

    // <form method="dialog"> closes the dialog with returnValue = the value of the button pressed.
    dialog.addEventListener('close', () => {
        const answer = waiting;
        waiting = null;
        if (dialog.returnValue !== 'yes' || ! answer) {
            return;
        }
        // requestSubmit() sends the submit event again (synchronously), so the listener above lets it pass.
        confirmed = answer.form;
        if (answer.submitter) {
            answer.form.requestSubmit(answer.submitter);
        } else {
            answer.form.requestSubmit();
        }
        confirmed = null;
    });
}
