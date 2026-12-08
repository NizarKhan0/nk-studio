<div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Invitations') }}</h1>
        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
            {{ __('Public registration is disabled. Issue single-use expiring invite links; invited users must verify their email.') }}
        </p>
    </div>

    <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
        <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Issue New Invitation') }}</h2>

        <form wire:submit="issueInvitation" class="mt-4 grid gap-4 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <flux:input wire:model="email" type="email" :label="__('Invitee Email')" placeholder="creator@example.com" required />
            </div>

            <flux:select wire:model="role" :label="__('Role')">
                <option value="user">{{ __('Member') }}</option>
                <option value="admin">{{ __('Admin') }}</option>
            </flux:select>

            <flux:input wire:model="expiresInHours" type="number" min="1" max="720" :label="__('Expires (hours)')" required />

            <div class="flex justify-end sm:col-span-4">
                <flux:button type="submit" variant="primary">{{ __('Generate Invite Link') }}</flux:button>
            </div>
        </form>

        @if ($lastIssuedUrl)
            <div class="mt-4 rounded-xl border border-indigo-200 bg-indigo-50 p-4 dark:border-indigo-900 dark:bg-indigo-950/40">
                <p class="text-xs font-semibold text-indigo-800 dark:text-indigo-300">
                    {{ __('One-time invitation link for') }} {{ $lastIssuedEmail }} {{ __('(only shown once — token is hashed in DB):') }}
                </p>
                <code class="mt-2 block break-all rounded-lg bg-white px-3 py-2 text-xs text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">{{ $lastIssuedUrl }}</code>
            </div>
        @endif
    </section>

    <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
        <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Issued Invitations') }}</h2>

        @if ($this->invitations->isEmpty())
            <p class="mt-3 text-sm text-zinc-500 dark:text-zinc-400">{{ __('No invitations issued yet.') }}</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-zinc-200 text-zinc-500 uppercase dark:border-zinc-800 dark:text-zinc-400">
                        <tr>
                            <th class="py-2 pe-4">{{ __('Email') }}</th>
                            <th class="py-2 pe-4">{{ __('Role') }}</th>
                            <th class="py-2 pe-4">{{ __('Status') }}</th>
                            <th class="py-2 pe-4">{{ __('Expires') }}</th>
                            <th class="py-2 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($this->invitations as $invitation)
                            <tr>
                                <td class="py-3 pe-4 font-medium text-zinc-900 dark:text-zinc-100">{{ $invitation->email }}</td>
                                <td class="py-3 pe-4">{{ $invitation->role->label() }}</td>
                                <td class="py-3 pe-4">
                                    <flux:badge size="sm" :color="$invitation->isUsable() ? 'green' : ($invitation->isRedeemed() ? 'indigo' : 'zinc')">
                                        {{ $invitation->statusLabel() }}
                                    </flux:badge>
                                </td>
                                <td class="py-3 pe-4 text-zinc-500 dark:text-zinc-400">{{ $invitation->expires_at->diffForHumans() }}</td>
                                <td class="py-3 text-right">
                                    @if ($invitation->isUsable())
                                        <flux:button size="xs" variant="danger" wire:click="revokeInvitation({{ $invitation->id }})">
                                            {{ __('Revoke') }}
                                        </flux:button>
                                    @else
                                        <span class="text-zinc-400">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
