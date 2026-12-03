@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-line-strong bg-surface text-ink placeholder:text-faint shadow-sm focus:border-brand focus:ring-brand disabled:bg-sunken disabled:text-muted']) }}>
