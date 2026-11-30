<section>
    <header>
        <h2 class="text-lg font-medium text-barvelio-ivory">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-barvelio-muted">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label tone="dark" for="name" :value="__('Name')" />
            <x-text-input tone="dark" id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
        </div>

        <div>
            <x-input-label tone="dark" for="email" :value="__('Email')" />
            <x-text-input tone="dark" id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-barvelio-ivory">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-barvelio-muted hover:text-barvelio-ivory rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-barvelio-gold">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

        </div>
    </form>
</section>
