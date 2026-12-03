/**
 * PWA: registrasi service worker + antrean transaksi saat offline.
 *
 * - Saat offline, transaksi disimpan di localStorage perangkat ini (bukan di server).
 * - Setiap item diberi client_ref (UUID) dan id user pemiliknya; sinkron hanya dikirim jika user
 *   yang sedang login sama, dan server memakai client_ref agar item tidak tercatat dua kali.
 */
const QUEUE_KEY = 'kasku.offlineQueue.v1';
const UID_KEY = 'kasku.uid';

const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content || null;

function uuid() {
    if (window.crypto?.randomUUID) return crypto.randomUUID();
    const b = crypto.getRandomValues(new Uint8Array(16));
    b[6] = (b[6] & 0x0f) | 0x40;
    b[8] = (b[8] & 0x3f) | 0x80;
    const h = [...b].map((x) => x.toString(16).padStart(2, '0')).join('');
    return `${h.slice(0, 8)}-${h.slice(8, 12)}-${h.slice(12, 16)}-${h.slice(16, 20)}-${h.slice(20)}`;
}

export function readQueue() {
    try {
        const items = JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
        return Array.isArray(items) ? items : [];
    } catch {
        return [];
    }
}

function writeQueue(items) {
    localStorage.setItem(QUEUE_KEY, JSON.stringify(items.slice(-200)));
    window.dispatchEvent(new CustomEvent('kasku:queue-changed'));
}

export function knownUser() {
    return localStorage.getItem(UID_KEY);
}

export function queueTransaction(data) {
    const uid = meta('kasku-user') || knownUser();
    if (!uid) throw new Error('Masuk dulu saat online agar bisa mencatat offline di perangkat ini.');

    const item = {
        client_ref: uuid(),
        uid,
        type: data.type === 'income' ? 'income' : 'expense',
        amount: String(data.amount || '').replace(/\D/g, ''),
        note: (data.note || '').slice(0, 255),
        transaction_date: data.transaction_date,
        wallet: (data.wallet || 'Tunai').slice(0, 50),
        category_id: data.category_id || null,
        queued_at: new Date().toISOString(),
    };
    writeQueue([...readQueue(), item]);
    return item;
}

let syncing = false;

export async function syncQueue() {
    const uid = meta('kasku-user');
    const url = meta('kasku-sync-url');
    const csrf = meta('csrf-token');
    if (syncing || !uid || !url || !csrf || !navigator.onLine) return { synced: 0, rejected: 0 };

    syncing = true;
    let synced = 0;
    let rejected = 0;
    try {
        for (const item of readQueue().filter((i) => String(i.uid) === String(uid))) {
            const { uid: _ignored, queued_at: _q, failed: _f, ...payload } = item;
            let res;
            try {
                res = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify(payload),
                });
            } catch {
                break; // jaringan putus lagi: coba nanti
            }

            if (res.status === 200 || res.status === 201) {
                writeQueue(readQueue().filter((i) => i.client_ref !== item.client_ref));
                synced++;
            } else if (res.status === 422) {
                // Data tidak valid (mis. kategori sudah dihapus): tandai, jangan dikirim ulang terus-menerus.
                const body = await res.json().catch(() => ({}));
                writeQueue(readQueue().map((i) => (i.client_ref === item.client_ref ? { ...i, failed: body.message || 'Data tidak valid.' } : i)));
                rejected++;
            } else {
                break; // 401/402/419/429/5xx: berhenti, coba lagi nanti
            }
        }
    } finally {
        syncing = false;
    }
    return { synced, rejected };
}

export function discardFailed() {
    const uid = meta('kasku-user') || knownUser();
    writeQueue(readQueue().filter((i) => !(i.failed && String(i.uid) === String(uid))));
}

export function initOffline(Alpine) {
    window.KasKuOffline = { queueTransaction };

    // Registrasi service worker (hanya konteks aman: https atau localhost).
    if ('serviceWorker' in navigator && window.isSecureContext && meta('kasku-sw') === 'on') {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
    }

    const uid = meta('kasku-user');
    if (uid) localStorage.setItem(UID_KEY, uid);

    // Logout: lupakan user di perangkat ini (antrean miliknya tetap menunggu sampai ia masuk lagi).
    document.addEventListener('submit', (e) => {
        if (e.target instanceof HTMLFormElement && /\/logout$/.test(new URL(e.target.action, location.href).pathname)) {
            localStorage.removeItem(UID_KEY);
        }
    });

    const mine = () => readQueue().filter((i) => String(i.uid) === String(meta('kasku-user') || knownUser()));

    Alpine.store('offline', {
        online: navigator.onLine,
        pending: 0,
        failed: 0,
        justSynced: 0,
        refresh() {
            const items = mine();
            this.failed = items.filter((i) => i.failed).length;
            this.pending = items.length - this.failed;
        },
        async sync() {
            const { synced } = await syncQueue();
            this.refresh();
            if (synced > 0) {
                this.justSynced = synced;
                setTimeout(() => { this.justSynced = 0; }, 6000);
            }
        },
        discardFailed() { discardFailed(); this.refresh(); },
    });

    const store = Alpine.store('offline');
    store.refresh();
    window.addEventListener('kasku:queue-changed', () => store.refresh());
    window.addEventListener('storage', (e) => { if (e.key === QUEUE_KEY) store.refresh(); });
    window.addEventListener('online', () => { store.online = true; store.sync(); });
    window.addEventListener('offline', () => { store.online = false; });
    document.addEventListener('alpine:initialized', () => store.sync());

    // Form cepat di halaman /offline.
    Alpine.data('offlineEntry', () => ({
        today: new Date().toISOString().slice(0, 10),
        form: { type: 'expense', amount: '', note: '', transaction_date: new Date().toISOString().slice(0, 10), wallet: 'Tunai' },
        message: '',
        error: '',
        hasUser: !!(meta('kasku-user') || knownUser()),
        get items() { return mine().slice().reverse(); },
        rp(v) { return 'Rp ' + Number(String(v).replace(/\D/g, '') || 0).toLocaleString('id-ID'); },
        formatAmount() {
            const d = String(this.form.amount).replace(/\D/g, '').slice(0, 12);
            this.form.amount = d ? Number(d).toLocaleString('id-ID') : '';
        },
        save() {
            this.error = '';
            this.message = '';
            if (!String(this.form.amount).replace(/\D/g, '')) { this.error = 'Isi nominal dulu.'; return; }
            try {
                queueTransaction(this.form);
                this.message = 'Tersimpan di perangkat. Akan tersinkron otomatis saat kamu online dan membuka aplikasi.';
                this.form.amount = '';
                this.form.note = '';
            } catch (e) {
                this.error = e.message;
            }
        },
    }));
}
