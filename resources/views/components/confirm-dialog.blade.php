{{-- The app's "Are you sure?" box, once per page (layouts/app). A form with data-confirm="Delete ...?" opens it
     before it submits (resources/js/confirm.js). The browser's own <dialog> keeps the focus inside, closes on
     Escape and dims the page behind, so it needs no library. Cancel has the focus first: Enter is the safe answer. --}}
<dialog id="confirm-dialog" aria-labelledby="confirm-title" aria-describedby="confirm-message"
        class="w-[calc(100%-2rem)] max-w-md rounded-lg bg-surface p-0 text-ink shadow-xl ring-1 ring-line backdrop:bg-black/50">
    <form method="dialog" class="p-6">
        <div class="flex items-start gap-4">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-bad-soft text-bad"><x-icon name="alert" /></span>
            <div class="min-w-0">
                <h2 id="confirm-title" class="text-base font-semibold text-ink">Are you sure?</h2>
                <p id="confirm-message" data-confirm-message class="mt-1 text-sm leading-6 text-muted [overflow-wrap:anywhere]"></p>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-2">
            <button value="cancel" class="btn btn-secondary" autofocus>Cancel</button>
            <button value="yes" data-confirm-yes class="btn btn-danger">Delete</button>
        </div>
    </form>
</dialog>
