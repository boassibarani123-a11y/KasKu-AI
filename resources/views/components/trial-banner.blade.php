@php($user = auth()->user())
@if ($user && $user->onTrial())
    @php($sisa = now()->diff($user->trial_ends_at))
    <div class="bg-violet-50 border-b border-violet-200 text-violet-900 text-sm" role="status">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap items-center justify-between gap-2">
            <span>
                Masa trial tersisa
                <strong class="tabular-nums">
                    @if ($sisa->days > 0) {{ $sisa->days }} hari @endif
                    {{ $sisa->h }} jam
                </strong>
                (berakhir {{ $user->trial_ends_at->timezone(config('app.timezone'))->translatedFormat('d M Y, H:i') }}).
            </span>
            <a href="{{ route('upgrade') }}" class="font-semibold underline underline-offset-2 hover:text-violet-700">
                Upgrade seumur hidup
            </a>
        </div>
    </div>
@endif
