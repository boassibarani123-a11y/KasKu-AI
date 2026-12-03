/* Langganan Web Push untuk pengingat harian (halaman Pengaturan). */
function urlBase64ToUint8Array(base64) {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
}

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

export default (config) => ({
    supported: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
    subscribed: false,
    busy: false,
    message: '',
    devices: config.devices || 0,

    async init() {
        if (!this.supported) return;
        const reg = await navigator.serviceWorker.getRegistration();
        const sub = reg ? await reg.pushManager.getSubscription() : null;
        this.subscribed = !!sub;
    },

    async send(method, body) {
        const res = await fetch(config.endpoint, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
            body: JSON.stringify(body),
        });
        if (!res.ok) throw new Error('Server menolak (' + res.status + ')');
        this.devices = (await res.json()).devices;
    },

    async enable() {
        this.busy = true;
        this.message = '';
        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                this.message = 'Izin notifikasi ditolak. Buka pengaturan situs di browser untuk mengizinkannya.';
                return;
            }
            const reg = await navigator.serviceWorker.ready;
            const sub =
                (await reg.pushManager.getSubscription()) ||
                (await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlBase64ToUint8Array(config.key) }));
            await this.send('POST', sub.toJSON());
            this.subscribed = true;
            this.message = 'Perangkat ini akan menerima pengingat.';
        } catch (e) {
            this.message = 'Gagal mengaktifkan: ' + e.message;
        } finally {
            this.busy = false;
        }
    },

    async disable() {
        this.busy = true;
        try {
            const reg = await navigator.serviceWorker.getRegistration();
            const sub = reg ? await reg.pushManager.getSubscription() : null;
            if (sub) {
                await this.send('DELETE', { endpoint: sub.endpoint });
                await sub.unsubscribe();
            }
            this.subscribed = false;
            this.message = 'Pengingat di perangkat ini dimatikan.';
        } catch (e) {
            this.message = 'Gagal: ' + e.message;
        } finally {
            this.busy = false;
        }
    },
});
