<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title ?? null, 'splash' => true])
</head>
<body>
@include('partials.splash')
<main class="min-h-screen flex flex-col items-center justify-center px-lg py-2xl">
    <div class="w-full max-w-md flex flex-col gap-lg">
        <a href="{{ url('/') }}" class="inline-flex items-center justify-center min-h-[44px]"><x-brand size="lg" /></a>
        <section class="card p-2xl flex flex-col gap-lg">
            {{ $slot }}
        </section>
    </div>
</main>
</body>
</html>
