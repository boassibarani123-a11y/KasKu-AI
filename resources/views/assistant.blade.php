<x-app-layout title="Asisten AI">
    <section class="bg-ai-surface border border-ai-border rounded-lg p-3xl flex flex-col items-center text-center gap-md">
        <x-icon name="auto_awesome" fill class="text-[40px] text-ai-accent" />
        <h2 class="text-headline-md text-on-ai-surface">Asisten AI segera hadir</h2>
        <p class="text-body-md text-on-ai-surface max-w-md">
            Nanti kamu bisa bertanya seperti "Bulan ini paling boros di mana?" dan mendapat jawaban dari ringkasan datamu sendiri.
            Semua fitur pencatatan tetap bisa dipakai tanpa AI.
        </p>
        <a href="{{ route('transactions.create') }}" class="btn-primary">Catat transaksi dulu</a>
    </section>
</x-app-layout>
