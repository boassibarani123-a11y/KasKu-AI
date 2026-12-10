{{--
    Animasi pembuka saat aplikasi dibuka: dompet tergambar, panah tren naik keluar dari dompet, bintang berkilau,
    lalu layar terangkat dan aplikasi terlihat. Tampil sekali per sesi (aplikasi terpasang dibuka ulang = sesi baru).
    Ketuk untuk melewati. Pengguna dengan "kurangi gerakan" hanya melihat logo sebentar.
    Keputusan tampil/tidak dibuat oleh skrip di partials/head (kelas `kasku-splash` di <html>) agar tidak berkedip.
--}}
<style>
    #kasku-splash { display: none; }
    html.kasku-splash body { overflow: hidden; }
    html.kasku-splash #kasku-splash {
        position: fixed; inset: 0; z-index: 9999; display: flex; flex-direction: column;
        align-items: center; justify-content: center; gap: 22px; cursor: pointer;
        background: radial-gradient(120% 80% at 50% 38%, #7B6AE0 0%, #6D5BD0 45%, #5242B8 100%);
        color: #fff; font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        padding: env(safe-area-inset-top) 24px env(safe-area-inset-bottom);
    }
    #kasku-splash .ks-mark { width: 132px; height: 132px; overflow: visible; }
    #kasku-splash .ks-mark .ks-line { fill: none; stroke: #fff; stroke-width: 5; stroke-linecap: round; stroke-linejoin: round; }
    #kasku-splash .ks-wallet { stroke-dasharray: 260; stroke-dashoffset: 260; animation: ks-draw .55s cubic-bezier(.6,0,.3,1) .1s forwards; opacity: .55; }
    #kasku-splash .ks-clasp { stroke-dasharray: 80; stroke-dashoffset: 80; animation: ks-draw .35s ease-out .45s forwards; opacity: .55; }
    #kasku-splash .ks-trend { stroke-width: 6.5; stroke-dasharray: 120; stroke-dashoffset: 120; animation: ks-draw .5s cubic-bezier(.5,0,.1,1) .7s forwards; }
    #kasku-splash .ks-head { stroke-width: 6.5; opacity: 0; transform-origin: 94px 26px; transform: scale(.3); animation: ks-pop .3s cubic-bezier(.3,1.6,.5,1) 1.12s forwards; }
    #kasku-splash .ks-star { fill: #FFD66B; opacity: 0; transform-box: fill-box; transform-origin: center; transform: scale(0) rotate(-90deg); }
    #kasku-splash .ks-star-1 { animation: ks-star .45s cubic-bezier(.3,1.5,.5,1) 1.2s forwards, ks-twinkle 1.6s ease-in-out 1.7s infinite; }
    #kasku-splash .ks-star-2 { animation: ks-star .45s cubic-bezier(.3,1.5,.5,1) 1.32s forwards, ks-twinkle 1.6s ease-in-out 1.9s infinite; }
    #kasku-splash .ks-glow { fill: #fff; opacity: 0; transform-origin: 60px 62px; animation: ks-glow 1.1s ease-out 1.1s forwards; }
    #kasku-splash .ks-word { font-size: 34px; font-weight: 800; letter-spacing: -.02em; line-height: 1; opacity: 0; transform: translateY(10px); animation: ks-rise .5s cubic-bezier(.2,.8,.2,1) 1.25s forwards; }
    #kasku-splash .ks-word span { color: #FFD66B; }
    #kasku-splash .ks-tag { font-size: 15px; font-weight: 500; opacity: 0; animation: ks-fade .5s ease-out 1.5s forwards; color: rgba(255,255,255,.82); }
    #kasku-splash .ks-skip { position: absolute; bottom: calc(env(safe-area-inset-bottom) + 28px); font-size: 13px; color: rgba(255,255,255,.6); opacity: 0; animation: ks-fade .4s ease-out 1.8s forwards; }
    #kasku-splash.ks-leave { animation: ks-leave .6s cubic-bezier(.7,0,.25,1) forwards; }
    #kasku-splash.ks-leave .ks-inner { animation: ks-shrink .6s cubic-bezier(.7,0,.25,1) forwards; }
    #kasku-splash .ks-inner { display: flex; flex-direction: column; align-items: center; gap: 22px; }

    @keyframes ks-draw { to { stroke-dashoffset: 0; } }
    @keyframes ks-pop { to { opacity: 1; transform: scale(1); } }
    @keyframes ks-star { to { opacity: 1; transform: scale(1) rotate(0); } }
    @keyframes ks-twinkle { 0%, 100% { transform: scale(1); } 50% { transform: scale(.72); } }
    @keyframes ks-glow { 0% { opacity: .35; transform: scale(.4); } 100% { opacity: 0; transform: scale(2.4); } }
    @keyframes ks-rise { to { opacity: 1; transform: none; } }
    @keyframes ks-fade { to { opacity: 1; } }
    @keyframes ks-leave { to { transform: translateY(-100%); border-radius: 0 0 50% 50% / 0 0 18% 18%; } }
    @keyframes ks-shrink { to { transform: translateY(40px) scale(.9); opacity: 0; } }

    @media (prefers-reduced-motion: reduce) {
        #kasku-splash *, #kasku-splash { animation-duration: .01s !important; animation-delay: 0s !important; animation-iteration-count: 1 !important; }
        #kasku-splash.ks-leave { animation: ks-fade-out .25s linear forwards !important; }
        @keyframes ks-fade-out { to { opacity: 0; } }
    }
</style>
<div id="kasku-splash" aria-hidden="true">
    <div class="ks-inner">
        <svg class="ks-mark" viewBox="0 0 120 120" role="presentation">
            <circle class="ks-glow" cx="60" cy="62" r="40"/>
            <rect class="ks-line ks-wallet" x="16" y="38" width="80" height="60" rx="13"/>
            <rect class="ks-line ks-clasp" x="74" y="58" width="28" height="20" rx="7"/>
            <polyline class="ks-line ks-trend" points="26,84 46,64 60,73 94,28"/>
            <polyline class="ks-line ks-head" points="78,26 94,26 94,42"/>
            <path class="ks-star ks-star-1" d="M34 10 L37 21 L48 24 L37 27 L34 38 L31 27 L20 24 L31 21 Z"/>
            <path class="ks-star ks-star-2" d="M108 50 L110 57 L117 59 L110 61 L108 68 L106 61 L99 59 L106 57 Z"/>
        </svg>
        <div class="ks-word">KasKu <span>AI</span></div>
        <div class="ks-tag">Catat uang lebih tenang.</div>
    </div>
    <div class="ks-skip">Ketuk untuk lewati</div>
</div>
<script>
    (function () {
        var root = document.documentElement, el = document.getElementById('kasku-splash');
        if (!el || !root.classList.contains('kasku-splash')) { el && el.remove(); return; }
        var done = false, reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        function leave() {
            if (done) return; done = true;
            el.classList.add('ks-leave');
            setTimeout(function () { root.classList.remove('kasku-splash'); el.remove(); }, reduce ? 260 : 620);
        }
        el.addEventListener('click', leave);
        setTimeout(leave, reduce ? 500 : 2300);
    })();
</script>
