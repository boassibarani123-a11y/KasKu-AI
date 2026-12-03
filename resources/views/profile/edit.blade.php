<x-app-layout title="Profil & keamanan">
    <div class="max-w-3xl w-full mx-auto flex flex-col gap-lg">
        <section class="card">@include('profile.partials.update-profile-information-form')</section>
        <section class="card">@include('profile.partials.update-password-form')</section>
        <section class="card">@include('profile.partials.delete-user-form')</section>
    </div>
</x-app-layout>
