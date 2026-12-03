@php
    $initial = $messages->map(fn ($m) => ['id' => $m->id, 'role' => $m->role, 'content' => $m->content, 'status' => $m->status, 'draft' => $m->draft()])->values();
    $suggestions = ['Kenapa bulan ini boros?', 'Kategori mana yang paling naik?', 'Apakah anggaranku aman?', 'Catat makan siang 25rb'];
@endphp
<x-app-layout title="Asisten AI">
    <div class="max-w-3xl w-full mx-auto flex flex-col gap-lg pb-[96px]"
         x-data="assistantChat(@js($initial), @js(route('assistant.ask')), @js(route('assistant.messages')), {{ $remaining }}, {{ $enabled ? 'true' : 'false' }})"
         x-init="init()">

        <div class="flex flex-wrap items-center justify-between gap-sm">
            <span class="badge bg-ai-surface border border-ai-border text-on-ai-surface">
                <x-icon name="auto_awesome" fill class="text-[14px] text-ai-accent mr-xs" />
                <span x-text="enabled ? `Sisa ${remaining} dari {{ $limit }} aksi AI hari ini` : 'AI tidak aktif'"></span>
            </span>
            @if ($messages->isNotEmpty())
                <form method="POST" action="{{ route('assistant.clear') }}" x-data @submit.prevent="if (confirm('Hapus seluruh percakapan?')) $el.submit()">
                    @csrf @method('DELETE')
                    <button class="text-label-sm text-muted hover:text-expense min-h-[44px]">Hapus percakapan</button>
                </form>
            @endif
        </div>

        <p class="text-label-sm text-muted">
            Asisten hanya melihat ringkasan angka per kategori di workspace-mu (tanpa catatan, nama dompet, atau identitas).
            Jawaban AI bisa keliru, jadi cek ulang sebelum mengambil keputusan.
        </p>

        {{-- Saran pertanyaan --}}
        <div class="flex flex-wrap gap-sm" x-show="enabled && remaining > 0">
            @foreach ($suggestions as $s)
                <button type="button" @click="send(@js($s))" :disabled="busy"
                        class="chip bg-ai-surface text-on-ai-surface border-ai-border hover:bg-ai-surface">
                    <x-icon name="auto_awesome" fill class="text-[16px] text-ai-accent" />{{ $s }}
                </button>
            @endforeach
        </div>

        {{-- Percakapan --}}
        <div class="flex flex-col gap-lg" aria-live="polite">
            <template x-if="messages.length === 0">
                <div class="card flex flex-col items-center text-center gap-sm p-3xl">
                    <x-icon name="forum" class="text-[32px] text-muted" />
                    <p class="text-body-md text-muted">Tanyakan apa saja tentang pengeluaranmu, misalnya "Bulan ini paling boros di mana?"</p>
                </div>
            </template>
            <template x-for="m in messages" :key="m.id">
                <div :class="m.role === 'user' ? 'self-end max-w-[85%] bg-primary text-on-primary rounded-lg px-lg py-md' : 'self-start max-w-[92%] card p-lg flex flex-col gap-sm'">
                    <template x-if="m.role === 'assistant'">
                        <div class="flex items-center gap-xs">
                            <x-icon name="auto_awesome" fill class="text-[18px] text-ai-accent" />
                            <span class="text-label-md text-on-ai-surface">Analisis KasKu AI</span>
                        </div>
                    </template>
                    <p class="text-body-md whitespace-pre-line" :class="m.status === 'failed' ? 'text-muted italic' : ''"
                       x-text="m.status === 'pending' ? (m.content ? m.content + ' ▍' : 'Sedang menganalisis…') : m.content"></p>
                    <template x-if="m.draft">
                        <div class="rounded-md border border-border bg-surface-subtle p-md flex flex-col gap-sm">
                            <div class="flex items-center justify-between gap-sm">
                                <span class="badge" :class="m.draft.type === 'income' ? 'bg-income-soft text-on-income-soft' : 'bg-expense-soft text-on-expense-soft'"
                                      x-text="m.draft.type === 'income' ? 'Pemasukan' : 'Pengeluaran'"></span>
                                <span class="text-title-md amount text-on-surface" x-text="'Rp ' + Number(m.draft.amount).toLocaleString('id-ID')"></span>
                            </div>
                            <p class="text-body-md text-on-surface" x-text="m.draft.note"></p>
                            <p class="text-label-sm text-muted" x-text="[m.draft.category_name || 'Kategori belum dipilih', m.draft.wallet, m.draft.transaction_date].filter(Boolean).join(' · ')"></p>
                            <a :href="m.draft.url" class="btn-primary self-start min-h-[40px] text-label-md">
                                <x-icon name="edit_note" class="text-[18px]" />Buka formulir &amp; simpan
                            </a>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        {{-- Kuota habis --}}
        <div x-show="enabled && remaining <= 0" x-cloak class="bg-ai-surface border border-ai-border rounded-lg p-xl flex flex-col gap-sm">
            <div class="flex items-center gap-xs">
                <x-icon name="hourglass_disabled" fill class="text-[20px] text-ai-accent" />
                <h2 class="text-title-md text-on-ai-surface">Kuota AI hari ini sudah habis</h2>
            </div>
            <p class="text-body-md text-on-ai-surface">Kuota direset otomatis besok pukul 00.00 WIB. Sementara itu kamu tetap bisa melihat ringkasan di Beranda dan Anggaran.</p>
        </div>

        <div x-show="!enabled" x-cloak class="bg-ai-surface border border-ai-border rounded-lg p-xl">
            <p class="text-body-md text-on-ai-surface">Asisten AI sedang tidak aktif di server ini. Semua fitur pencatatan, anggaran, dan laporan tetap berjalan normal.</p>
        </div>

        <p x-show="error" x-cloak x-text="error" class="field-error" role="alert"></p>

        {{-- Input --}}
        <form @submit.prevent="send()" class="fixed bottom-[72px] lg:bottom-0 inset-x-0 lg:left-[240px] z-20 bg-surface border-t border-border p-md neu-raised">
            <div class="max-w-3xl mx-auto flex items-center gap-sm">
                <label for="ai-input" class="sr-only">Pertanyaan</label>
                <input id="ai-input" x-model="draft" maxlength="500" :disabled="!enabled || remaining <= 0"
                       placeholder="Tanya, atau ketik: catat makan 25rb" class="field flex-1">
                <button type="submit" class="btn-primary w-[44px] px-0" aria-label="Kirim pertanyaan"
                        :disabled="busy || !enabled || remaining <= 0 || draft.trim().length < 3">
                    <x-icon name="send" class="text-[20px]" />
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            function assistantChat(initial, askUrl, pollUrl, remaining, enabled) {
                return {
                    messages: initial, draft: '', busy: false, error: '', remaining, enabled,
                    init() { this.poll(); },
                    async send(text) {
                        const question = (text ?? this.draft).trim();
                        if (question.length < 3 || this.busy) return;
                        this.busy = true; this.error = '';
                        try {
                            const res = await fetch(askUrl, {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json',
                                           'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                                body: JSON.stringify({ question }),
                            });
                            const data = await res.json();
                            if (!res.ok) { this.error = data.message || 'Gagal mengirim pertanyaan.'; if (data.remaining === 0) this.remaining = 0; return; }
                            this.messages.push(...data.messages);
                            this.remaining = data.remaining;
                            this.draft = '';
                            this.poll();
                        } catch (e) { this.error = 'Koneksi bermasalah. Coba lagi.'; }
                        finally { this.busy = false; }
                    },
                    polling: false,
                    async poll() {
                        if (this.polling) return; // satu loop polling saja
                        this.polling = true;
                        while (true) {
                            const pending = this.messages.filter((m) => m.status === 'pending').map((m) => m.id);
                            if (!pending.length) break;
                            try {
                                const res = await fetch(`${pollUrl}?ids=${pending.join(',')}`, { headers: { Accept: 'application/json' } });
                                const data = await res.json();
                                data.messages.forEach((u) => { const i = this.messages.findIndex((m) => m.id === u.id); if (i >= 0) this.messages[i] = u; });
                                this.remaining = data.remaining;
                                this.$nextTick(() => window.scrollTo({ top: document.body.scrollHeight }));
                            } catch (e) {}
                            await new Promise((r) => setTimeout(r, 800));
                        }
                        this.polling = false;
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
