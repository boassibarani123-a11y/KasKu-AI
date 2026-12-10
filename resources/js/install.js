// Tombol "Pasang aplikasi" (PWA).
// - Android/Chrome/Edge: memakai event beforeinstallprompt (ditangkap sedini mungkin di partials/head) -> dialog instal asli.
// - iPhone/iPad: Apple tidak menyediakan dialog instal, jadi tampilkan petunjuk Safari "Bagikan -> Tambah ke Layar Utama".
// - Browser lain / prompt belum tersedia: petunjuk lewat menu browser.
// Semua tombol & tawaran disembunyikan bila aplikasi sudah dibuka sebagai aplikasi terpasang.

const DISMISS_KEY = 'kasku.install.dismissed';
const DISMISS_DAYS = 14;

function detectPlatform() {
    const ua = navigator.userAgent;
    const ios = /iphone|ipad|ipod/i.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
    if (ios) {
        return /CriOS|FxiOS|EdgiOS|OPiOS/.test(ua) ? 'ios-other' : 'ios-safari';
    }
    if (/android/i.test(ua)) {
        return 'android';
    }
    return 'desktop';
}

function isInstalled() {
    return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
}

export function initInstall(Alpine) {
    Alpine.store('install', {
        installed: isInstalled(),
        platform: detectPlatform(),
        hasPrompt: Boolean(window.__kaskuInstallPrompt),
        sheet: false,
        dismissed: (() => {
            try {
                const at = Number(localStorage.getItem(DISMISS_KEY) || 0);
                return Date.now() - at < DISMISS_DAYS * 86400000;
            } catch (e) {
                return false;
            }
        })(),

        get available() {
            return !this.installed;
        },

        // Tawaran di Beranda: hanya bila ada cara instal yang jelas (dialog asli atau Safari iPhone).
        get offer() {
            return !this.installed && !this.dismissed && (this.hasPrompt || this.platform === 'ios-safari');
        },

        async install() {
            const prompt = window.__kaskuInstallPrompt;
            if (!prompt) {
                this.sheet = true;
                return;
            }
            prompt.prompt();
            const { outcome } = await prompt.userChoice.catch(() => ({ outcome: 'dismissed' }));
            window.__kaskuInstallPrompt = null; // satu event hanya bisa dipakai sekali
            this.hasPrompt = false;
            if (outcome === 'accepted') {
                this.installed = true;
            }
        },

        dismiss() {
            this.dismissed = true;
            try {
                localStorage.setItem(DISMISS_KEY, String(Date.now()));
            } catch (e) {}
        },
    });

    window.addEventListener('kasku:installable', () => {
        Alpine.store('install').hasPrompt = true;
    });
    window.addEventListener('appinstalled', () => {
        const store = Alpine.store('install');
        store.installed = true;
        store.sheet = false;
        window.__kaskuInstallPrompt = null;
    });
}
