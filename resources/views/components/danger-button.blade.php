<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded-lg bg-bad px-4 py-2 text-sm font-semibold text-white dark:text-page shadow-card hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-bad focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:opacity-50 transition']) }}>
    {{ $slot }}
</button>
