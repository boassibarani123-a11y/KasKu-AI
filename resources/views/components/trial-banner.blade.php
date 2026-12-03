@php($user = auth()->user())
@if ($user && $user->onTrial())
    @php($sisa = now()->diff($user->trial_ends_at))
    <div class="bg-primary-soft border border-primary/20 rounded-lg px-lg py-md flex items-center justify-between gap-md" role="status">
        <div class="flex items-center gap-sm">
            <x-icon name="hourglass_top" class="text-[20px] text-primary shrink-0" />
            <span class="text-label-md text-on-primary-soft">
                Masa trial tersisa
                <strong class="amount">@if ($sisa->days > 0){{ $sisa->days }} hari @endif{{ $sisa->h }} jam</strong>
            </span>
        </div>
        <a href="{{ route('upgrade') }}" class="btn-primary text-label-md shrink-0">Upgrade {{ rupiah(config('billing.price')) }}</a>
    </div>
@endif
