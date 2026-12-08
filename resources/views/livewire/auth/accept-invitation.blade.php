<div class="flex flex-col gap-6">
    <x-auth-header
        :title="__('Activate your NK Studio invite')"
        :description="$invalidReason ? __('Unable to use this invitation link.') : __('Create your password to provision your isolated personal workspace.')"
    />

    @if ($invalidReason)
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/50 dark:text-red-300">
            {{ $invalidReason }}
        </div>

        <div class="text-center">
            <flux:link :href="route('login')" wire:navigate>{{ __('Return to Log in') }}</flux:link>
        </div>
    @else
        <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-xs text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300">
            <p><span class="font-medium">{{ __('Invited email:') }}</span> {{ $invitedEmail }}</p>
            <p class="mt-0.5"><span class="font-medium">{{ __('Assigned role:') }}</span> {{ $invitedRoleLabel }} &middot; {{ __('Email verification required') }}</p>
        </div>

        <form wire:submit="accept" class="flex flex-col gap-5">
            <flux:input
                wire:model="name"
                :label="__('Full name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Your name')"
            />

            <flux:input
                wire:model="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                viewable
            />

            <flux:input
                wire:model="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                viewable
            />

            <flux:button variant="primary" type="submit" class="w-full">
                {{ __('Create Account & Verify Email') }}
            </flux:button>
        </form>
    @endif
</div>
