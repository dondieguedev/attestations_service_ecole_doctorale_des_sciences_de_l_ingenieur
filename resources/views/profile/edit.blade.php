<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-[#388E24]">Mon compte</p>
            <h1 class="mt-1 text-2xl font-semibold text-gray-950">Profil utilisateur</h1>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <div class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="rounded-lg border border-red-200 bg-white p-5 shadow-sm sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
