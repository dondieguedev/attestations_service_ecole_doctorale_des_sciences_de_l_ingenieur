<x-guest-layout>
    <div class="grid min-h-screen lg:grid-cols-[minmax(320px,0.82fr)_minmax(480px,1.18fr)]">
        <section class="relative hidden overflow-hidden bg-[#2E8B22] lg:flex lg:flex-col lg:justify-between px-12 py-10 text-white">
            <div class="absolute inset-0 opacity-10" aria-hidden="true">
                <div class="absolute -left-24 top-20 h-72 w-72 rounded-full border-[44px] border-white"></div>
                <div class="absolute -bottom-28 right-[-70px] h-80 w-80 rounded-full border-[44px] border-white"></div>
            </div>

            <div class="relative flex items-center gap-4">
                <img src="{{ asset('logo-edsi.png') }}" alt="Logo ED-SDI" class="h-20 w-20 rounded-lg bg-white object-contain p-1 shadow-lg">
                <div>
                    <p class="text-xs font-semibold uppercase">Université d’Abomey-Calavi</p>
                    <p class="mt-1 text-lg font-semibold leading-tight">Ecole Doctorale des Sciences de l'Ingénieur</p>
                </div>
            </div>

            <div class="relative max-w-md">
                <p class="mb-4 text-sm font-semibold uppercase text-white/70">Portail numérique</p>
                <h1 class="text-5xl font-semibold leading-tight">Attestation<br>Service</h1>
                <p class="mt-6 max-w-sm text-base leading-7 text-white/85">
                    Accédez à votre espace pour consulter, gérer et suivre vos attestations.
                </p>
            </div>

            <p class="relative text-sm text-white/70">© {{ date('Y') }} ED-SDI</p>
        </section>

        <section class="flex min-h-screen items-center justify-center px-5 py-10 sm:px-10 lg:px-16">
            <div class="w-full max-w-md">
                <div class="mb-8 text-center lg:hidden">
                    <img src="{{ asset('logo-edsi.png') }}" alt="Logo ED-SDI" class="mx-auto h-24 w-24 rounded-lg bg-white object-contain p-1 shadow-md">
                    <p class="mt-4 text-sm font-semibold text-[#388E24]">Université d’Abomey-Calavi</p>
                    <p class="mt-1 text-xs font-semibold text-gray-600">Ecole Doctorale des Sciences de l'Ingénieur</p>
                </div>

                <div class="rounded-lg border border-[#dfe8dc] bg-white px-6 py-8 shadow-[0_16px_50px_rgba(46,139,34,0.10)] sm:px-9">
                    <div class="mb-7">
                        <p class="text-sm font-semibold text-[#388E24]">Plateforme</p>
                        <h2 class="mt-1 text-3xl font-semibold text-gray-950">Attestation Service</h2>
                        <p class="mt-2 text-sm text-gray-500">Connectez-vous à votre espace professionnel.</p>
                    </div>

                    @if (session('errors') && session('errors')->has('email'))
                        <div class="mb-5 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            {{ session('errors')->first('email') }}
                        </div>
                    @else
                        <x-auth-session-status class="mb-5" :status="session('status')" />
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="space-y-5">
                        @csrf

                        <div>
                            <label for="email" class="mb-2 block text-sm font-semibold text-gray-700">Adresse e-mail</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                                class="block w-full rounded-md border border-gray-300 bg-white px-3.5 py-3 text-sm text-gray-950 shadow-sm outline-none transition placeholder:text-gray-400 focus:border-[#388E24] focus:ring-2 focus:ring-[#388E24]/20"
                                placeholder="nom@exemple.com">
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>

                        <div>
                            <label for="password" class="mb-2 block text-sm font-semibold text-gray-700">Mot de passe</label>
                            <input id="password" type="password" name="password" required autocomplete="current-password"
                                class="block w-full rounded-md border border-gray-300 bg-white px-3.5 py-3 text-sm text-gray-950 shadow-sm outline-none transition placeholder:text-gray-400 focus:border-[#388E24] focus:ring-2 focus:ring-[#388E24]/20"
                                placeholder="Votre mot de passe">
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>

                        <div class="flex items-center justify-between gap-4">
                            <label for="remember_me" class="inline-flex cursor-pointer items-center">
                                <input id="remember_me" type="checkbox" name="remember"
                                    class="h-4 w-4 rounded border-gray-300 text-[#388E24] focus:ring-[#388E24]">
                                <span class="ml-2 text-sm text-gray-600">Se souvenir de moi</span>
                            </label>

                            <div class="flex flex-col items-end gap-1">
                                @if (Route::has('account.activate'))
                                    <a href="{{ route('account.activate') }}" class="text-sm font-semibold text-[#388E24] hover:text-[#2E8B22]">
                                        Activer mon compte
                                    </a>
                                @endif
                                @if (Route::has('password.request'))
                                    <a href="{{ route('password.request') }}" class="text-sm font-semibold text-gray-600 hover:text-[#388E24]">
                                        Mot de passe oublié ?
                                    </a>
                                @endif
                            </div>
                        </div>

                        <button type="submit"
                            class="flex w-full items-center justify-center rounded-md bg-[#388E24] px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#2E8B22] focus:outline-none focus:ring-2 focus:ring-[#388E24] focus:ring-offset-2">
                            Se connecter
                        </button>
                    </form>
                </div>

                <p class="mt-5 text-center text-xs text-gray-500 lg:hidden">
                    Université d’Abomey-Calavi - Ecole Doctorale des Sciences de l'Ingénieur
                </p>
            </div>
        </section>
    </div>
</x-guest-layout>
