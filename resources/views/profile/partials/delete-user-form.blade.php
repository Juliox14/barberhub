<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-barvelio-ivory">
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-1 text-sm text-barvelio-muted">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete Account') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="bg-barvelio-surface p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium text-barvelio-ivory">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-1 text-sm text-barvelio-muted">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>

            <div class="mt-6">
                <x-input-label tone="dark" for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-password-field id="password" tone="dark" class="mt-1 w-3/4">
                    <x-text-input tone="dark"
                        id="password"
                        name="password"
                        type="password" x-bind:type="passwordVisible ? 'text' : 'password'"
                        class="block w-full pr-12"
                        placeholder="{{ __('Password') }}"
                    />
                </x-password-field>

            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    {{ __('Delete Account') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
