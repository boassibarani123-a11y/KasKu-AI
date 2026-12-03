@php($moneyInput = "v = v.replace(/\\D/g, '') ? Number(v.replace(/\\D/g, '').slice(0, 12)).toLocaleString('id-ID') : ''")
<x-app-layout title="Target tabungan">
    @if ($goals->isNotEmpty())
        <article class="card flex flex-col gap-sm">
            <span class="text-label-md text-muted">Total terkumpul</span>
            <div class="flex items-baseline justify-between gap-md flex-wrap">
                <span class="text-metric-lg amount text-on-surface">{{ rupiah($totalSaved) }}</span>
                <span class="text-body-md text-muted amount">dari {{ rupiah($totalTarget) }}</span>
            </div>
        </article>
    @endif

    @if ($goals->isEmpty())
        <section class="card p-3xl flex flex-col items-center text-center gap-md">
            <x-icon name="flag" class="text-[32px] text-muted" />
            <p class="text-body-md text-muted max-w-sm">Belum ada target. Mulai dari yang kecil, misalnya dana darurat Rp 1.000.000 atau laptop untuk kuliah.</p>
        </section>
    @else
        <section class="grid grid-cols-1 md:grid-cols-2 gap-lg">
            @foreach ($goals as $goal)
                @php($done = $goal->achieved_at !== null)
                <article class="card flex flex-col gap-md {{ $done ? '!border-income' : '' }}" x-data="{ open: null, v: '' }">
                    <div class="flex items-center justify-between gap-sm">
                        <div class="flex items-center gap-sm min-w-0">
                            <span class="w-10 h-10 rounded-md inline-flex items-center justify-center shrink-0 {{ $done ? 'bg-income-soft text-on-income-soft' : 'bg-primary-soft text-on-primary-soft' }}">
                                <x-icon :name="$goal->icon" class="text-[20px]" />
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-title-md text-on-surface truncate">{{ $goal->name }}</h3>
                                <p class="text-label-sm text-muted">
                                    @if ($done) Tercapai {{ $goal->achieved_at->translatedFormat('d M Y') }}
                                    @elseif ($goal->deadline) Tenggat {{ $goal->deadline->translatedFormat('d M Y') }}
                                    @else Tanpa tenggat @endif
                                </p>
                            </div>
                        </div>
                        <span class="badge {{ $done ? 'bg-income-soft text-on-income-soft' : 'bg-primary-soft text-on-primary-soft' }}">{{ $goal->percent() }}%</span>
                    </div>

                    <div class="flex items-baseline justify-between gap-sm">
                        <span class="text-title-lg amount text-on-surface">{{ rupiah($goal->savedAmount()) }}</span>
                        <span class="text-label-sm text-muted amount">dari {{ rupiah($goal->target_amount) }}</span>
                    </div>
                    <div class="h-2.5 rounded-full bg-surface-subtle overflow-hidden" role="progressbar" aria-label="Progres {{ $goal->name }}"
                         aria-valuenow="{{ $goal->percent() }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full {{ $done ? 'bg-income' : 'bg-primary' }}" style="width: {{ $goal->percent() }}%"></div>
                    </div>

                    @if (! $done)
                        <p class="text-label-sm text-muted">
                            Kurang {{ rupiah($goal->remaining()) }}@if ($goal->monthlyNeeded()) · sisihkan sekitar <strong class="text-on-surface">{{ rupiah($goal->monthlyNeeded()) }}/bulan</strong> agar tepat waktu @endif
                        </p>
                    @endif

                    <div class="flex items-center gap-sm flex-wrap">
                        <button type="button" class="btn-primary min-h-[36px] text-label-md" @click="open = open === 'in' ? null : 'in'"><x-icon name="add" class="text-[18px]" />Setor</button>
                        @if ($goal->savedAmount() > 0)
                            <button type="button" class="btn-secondary min-h-[36px] text-label-md" @click="open = open === 'out' ? null : 'out'">Tarik</button>
                        @endif
                        <form method="POST" action="{{ route('goals.destroy', $goal) }}" class="ml-auto" x-data @submit.prevent="if (confirm('Hapus target {{ e($goal->name) }} beserta riwayatnya?')) $el.submit()">
                            @csrf @method('DELETE')
                            <button class="text-label-sm text-muted hover:text-expense min-h-[32px]">Hapus</button>
                        </form>
                    </div>

                    <form x-show="open" x-cloak method="POST" action="{{ route('goals.deposit', $goal) }}" class="flex flex-col gap-sm border-t border-border pt-md">
                        @csrf
                        <input type="hidden" name="direction" :value="open">
                        <label class="field-label" x-text="open === 'out' ? 'Nominal ditarik (Rp)' : 'Nominal disetor (Rp)'"></label>
                        <input name="amount" inputmode="numeric" required x-model="v" @input="{{ $moneyInput }}" placeholder="100.000" class="field amount">
                        <input name="note" maxlength="255" placeholder="Catatan (opsional)" class="field">
                        <button class="btn-primary" x-text="open === 'out' ? 'Catat penarikan' : 'Catat setoran'"></button>
                    </form>

                    @if ($goal->deposits->isNotEmpty())
                        <ul class="flex flex-col gap-xs border-t border-border pt-sm">
                            @foreach ($goal->deposits as $d)
                                <li class="flex items-center justify-between gap-sm text-label-sm">
                                    <span class="text-muted truncate">{{ $d->deposited_on->translatedFormat('d M') }}@if ($d->note) · {{ $d->note }}@endif</span>
                                    <span class="amount {{ $d->amount < 0 ? 'text-expense' : 'text-income' }}">{{ rupiah($d->amount, true) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @endforeach
        </section>
        <x-input-error :messages="$errors->get('amount')" />
    @endif

    <section class="card flex flex-col gap-md" x-data="{ v: '{{ old('target_amount') }}' }">
        <h2 class="text-title-lg text-on-surface">Buat target baru</h2>
        <form method="POST" action="{{ route('goals.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-md">
            @csrf
            <div class="flex flex-col gap-xs">
                <label for="goal_name" class="field-label">Nama target</label>
                <input id="goal_name" name="name" maxlength="80" required value="{{ old('name') }}" placeholder="Laptop kuliah" class="field">
                <x-input-error :messages="$errors->get('name')" />
            </div>
            <div class="flex flex-col gap-xs">
                <label for="goal_icon" class="field-label">Jenis</label>
                <select id="goal_icon" name="icon" class="field">
                    @foreach (\App\Models\SavingsGoal::ICONS as $icon => $label)<option value="{{ $icon }}" @selected(old('icon') === $icon)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="flex flex-col gap-xs">
                <label for="goal_target" class="field-label">Target (Rp)</label>
                <input id="goal_target" name="target_amount" inputmode="numeric" required x-model="v" @input="{{ $moneyInput }}" placeholder="8.000.000" class="field amount">
                <x-input-error :messages="$errors->get('target_amount')" />
            </div>
            <div class="flex flex-col gap-xs">
                <label for="goal_deadline" class="field-label">Tenggat (opsional)</label>
                <input id="goal_deadline" name="deadline" type="date" value="{{ old('deadline') }}" min="{{ now()->addDay()->toDateString() }}" class="field">
                <x-input-error :messages="$errors->get('deadline')" />
            </div>
            <button type="submit" class="btn-primary sm:col-span-2"><x-icon name="flag" class="text-[20px]" />Buat target</button>
        </form>
    </section>
</x-app-layout>
