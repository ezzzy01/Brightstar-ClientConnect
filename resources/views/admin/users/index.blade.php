<x-app-layout>
    <x-slot name="title">Users</x-slot>
    <x-slot name="header">
        <x-page-header eyebrow="Manage" heading="Users and access">
            <p class="mt-1 text-sm text-muted">Approve new sign-ups, choose each person's role, and turn access off when someone leaves.</p>
        </x-page-header>
    </x-slot>

    @php($field = 'rounded-md border-line-strong text-sm shadow-sm focus:border-brand focus:ring-brand')
    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <section class="card p-6">
                <h2 class="font-semibold text-ink">Waiting for approval <span class="font-normal text-muted">({{ $pending->count() }})</span></h2>
                <x-input-error :messages="$errors->get('approve')" class="mt-2" />
                @forelse ($pending as $user)
                    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="mt-4 flex flex-wrap items-center gap-3 rounded-md border border-warn/30 bg-warn-soft p-3 text-sm">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="access" value="approve">
                        <div class="flex-1 min-w-[12rem]">
                            <div class="font-medium">{{ $user->name }}</div>
                            <div class="text-muted">{{ $user->email }} · signed up {{ $user->created_at->diffForHumans() }}</div>
                            @unless ($user->hasVerifiedEmail())
                                <div class="mt-1 text-xs font-medium text-bad">Email not verified yet: can't be approved</div>
                            @endunless
                        </div>
                        <label for="role-{{ $user->id }}" class="text-muted">Role</label>
                        <select id="role-{{ $user->id }}" name="role" class="{{ $field }}">
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                        <x-primary-button :disabled="! $user->hasVerifiedEmail()" class="disabled:opacity-40">Approve</x-primary-button>
                    </form>
                @empty
                    <p class="mt-2 text-sm text-muted">Nobody is waiting.</p>
                @endforelse
            </section>

            <section class="card overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-sm">
                    <thead class="table-head">
                        <tr>
                            <th scope="col" class="px-4 py-3">Name</th>
                            <th scope="col" class="px-4 py-3">Email</th>
                            <th scope="col" class="px-4 py-3">Open tickets</th>
                            <th scope="col" class="px-4 py-3">Role and access</th>
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Delete</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($users as $user)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $user->name }} @if ($user->is(auth()->user()))<span class="text-muted font-normal">(you)</span>@endif</td>
                                <td class="px-4 py-3">{{ $user->email }}</td>
                                <td class="px-4 py-3">{{ $user->assigned_tickets_count }}</td>
                                <td class="px-4 py-3">
                                    @can('update', $user)
                                        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <label for="urole-{{ $user->id }}" class="sr-only">Role for {{ $user->name }}</label>
                                            <select id="urole-{{ $user->id }}" name="role" class="{{ $field }}">
                                                @foreach ($roles as $role)
                                                    <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                                @endforeach
                                            </select>
                                            <label for="access-{{ $user->id }}" class="sr-only">Access for {{ $user->name }}</label>
                                            <select id="access-{{ $user->id }}" name="access" class="{{ $field }}">
                                                <option value="keep">Has access</option>
                                                <option value="revoke">Revoke access</option>
                                            </select>
                                            <x-secondary-button type="submit">Save</x-secondary-button>
                                        </form>
                                    @else
                                        <span class="rounded-full bg-brand-soft px-2 py-0.5 text-xs font-medium text-brand-text">{{ $user->role->label() }}</span>
                                    @endcan
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @can('delete', $user)
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Delete {{ $user->name }}'s account? The customers, notes and tickets they added are kept." data-confirm-button="Delete user">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-sm font-medium text-bad hover:underline">Delete</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
