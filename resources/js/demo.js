/**
 * Demo interaktif landing page. Berjalan 100% di browser dengan data dummy statis:
 * tanpa database, tanpa API, tanpa memanggil AI. Data demo tidak disimpan ke mana pun.
 */
const COLORS = {
    'Makan & minum': '#F97316',
    Transportasi: '#3B82F6',
    Belanja: '#A855F7',
    Tagihan: '#EAB308',
    Hiburan: '#EC4899',
    Kesehatan: '#10B981',
    Lainnya: '#64748B',
};

// Tebakan kategori sederhana (aturan kata kunci) untuk demo saja.
const RULES = {
    expense: [
        ['Makan & minum', ['makan', 'warteg', 'kopi', 'nasi', 'bakso', 'mie', 'ayam', 'teh', 'jajan', 'gofood', 'grabfood', 'cafe', 'kenangan', 'janji jiwa', 'sate', 'martabak', 'resto']],
        ['Transportasi', ['gojek', 'grab', 'ojek', 'bensin', 'pertalite', 'parkir', 'krl', 'mrt', 'busway', 'tol', 'kereta', 'maxim']],
        ['Belanja', ['indomaret', 'alfamart', 'shopee', 'tokopedia', 'baju', 'sepatu', 'belanja', 'superindo']],
        ['Tagihan', ['listrik', 'pln', 'token', 'wifi', 'pulsa', 'kuota', 'kos', 'sewa', 'bpjs', 'air']],
        ['Hiburan', ['netflix', 'spotify', 'bioskop', 'nonton', 'game', 'konser', 'xxi', 'cgv']],
        ['Kesehatan', ['apotek', 'obat', 'dokter', 'klinik', 'vitamin']],
    ],
    income: [
        ['Gaji', ['gaji', 'salary', 'part time', 'part-time']],
        ['Uang saku', ['uang saku', 'ortu', 'kiriman', 'transfer ibu', 'transfer ayah']],
        ['Freelance', ['freelance', 'proyek', 'project', 'desain', 'honor', 'fee']],
    ],
};

const SEED = [
    { type: 'income', note: 'Kiriman ortu', category: 'Uang saku', amount: 2500000 },
    { type: 'income', note: 'Freelance desain poster', category: 'Freelance', amount: 750000 },
    { type: 'expense', note: 'Bayar kos', category: 'Tagihan', amount: 900000 },
    { type: 'expense', note: 'Warteg Bahari', category: 'Makan & minum', amount: 22000 },
    { type: 'expense', note: 'Makan siang kampus', category: 'Makan & minum', amount: 385000 },
    { type: 'expense', note: 'Gojek ke kampus', category: 'Transportasi', amount: 186500 },
    { type: 'expense', note: 'Indomaret', category: 'Belanja', amount: 147500 },
    { type: 'expense', note: 'Spotify', category: 'Hiburan', amount: 54990 },
];

// Contoh insight yang sudah ditulis, dipilih berdasarkan kondisi data demo.
const INSIGHTS = {
    'Makan & minum': 'Pos Makan & minum paling besar bulan ini. Bawa bekal 2 kali seminggu bisa hemat sekitar Rp 100 ribu.',
    Transportasi: 'Transportasi jadi pos terbesar. Coba gabungkan perjalanan atau pakai KRL untuk rute rutin.',
    Belanja: 'Belanja mendominasi pengeluaran. Buat daftar belanja sebelum ke minimarket supaya tidak impulsif.',
    Tagihan: 'Tagihan tetap seperti kos memakan porsi terbesar. Sisihkan dananya di awal bulan agar aman.',
    Hiburan: 'Hiburan mulai menonjol. Cek langganan yang jarang dipakai, siapa tahu ada yang bisa dihentikan.',
    Kesehatan: 'Pengeluaran kesehatan cukup besar bulan ini. Semoga lekas pulih, dan pertimbangkan dana darurat kecil.',
    Lainnya: 'Banyak transaksi masuk kategori Lainnya. Kategori yang rapi bikin insight lebih tajam.',
    minus: 'Pengeluaran sudah melebihi pemasukan bulan ini. Tahan dulu belanja yang tidak mendesak sampai pemasukan berikutnya.',
};

const ANSWERS = {
    'Kenapa bulan ini boros?': (d) => `Pos terbesarmu ${d.top?.name ?? '-'} (${Math.round(d.top?.percent ?? 0)}% dari pengeluaran). Mulai pangkas dari pos itu dulu, efeknya paling terasa.`,
    'Berapa sisa uangku?': (d) => `Pemasukan ${d.rp(d.income)} dikurangi pengeluaran ${d.rp(d.expense)}, jadi saldo bulan ini ${d.rp(d.balance)}.`,
    'Tips hemat minggu ini?': () => 'Tetapkan batas jajan harian, masak nasi sendiri, dan cek ulang langganan digital. Kecil-kecil tapi konsisten.',
};

export default function kaskuDemo() {
    return {
        tab: 'ringkasan',
        tabs: [
            { id: 'ringkasan', label: 'Ringkasan' },
            { id: 'transaksi', label: 'Transaksi' },
            { id: 'ai', label: 'Tanya AI' },
        ],
        items: [],
        form: { type: 'expense', note: '', amount: '' },
        error: '',
        chat: [],
        questions: Object.keys(ANSWERS),
        quick: [
            { type: 'expense', note: 'Kopi Kenangan', amount: 25000 },
            { type: 'expense', note: 'Grab ke mall', amount: 38000 },
            { type: 'income', note: 'Gaji part time', amount: 600000 },
        ],
        nextId: 1,

        init() { this.reset(); },

        reset() {
            this.nextId = 1;
            this.items = SEED.map((s) => ({ ...s, id: this.nextId++, isNew: false }));
            this.form = { type: 'expense', note: '', amount: '' };
            this.error = '';
            this.chat = [];
        },

        rp(n) { return 'Rp ' + Math.abs(Math.round(n)).toLocaleString('id-ID'); },
        fmtInput(v) {
            const d = String(v).replace(/\D/g, '').slice(0, 10);
            return d ? Number(d).toLocaleString('id-ID') : '';
        },

        get income() { return this.items.filter((t) => t.type === 'income').reduce((a, t) => a + t.amount, 0); },
        get expense() { return this.items.filter((t) => t.type === 'expense').reduce((a, t) => a + t.amount, 0); },
        get balance() { return this.income - this.expense; },

        get segments() {
            const totals = {};
            this.items.filter((t) => t.type === 'expense').forEach((t) => { totals[t.category] = (totals[t.category] || 0) + t.amount; });
            const sum = Object.values(totals).reduce((a, b) => a + b, 0) || 1;
            let offset = 0;
            return Object.entries(totals).sort((a, b) => b[1] - a[1]).map(([name, total]) => {
                const percent = (total / sum) * 100;
                const seg = { name, total, percent, offset: -offset, color: COLORS[name] || COLORS.Lainnya };
                offset += percent;
                return seg;
            });
        },

        get donut() {
            const segs = this.segments;
            if (!segs.length) return 'rgb(var(--c-border))';
            let at = 0;
            const stops = segs.map((s) => { const from = at; at += s.percent; return `${s.color} ${from}% ${at}%`; });
            return `conic-gradient(${stops.join(', ')})`;
        },

        short(n) {
            if (n >= 1e6) return 'Rp ' + (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
            if (n >= 1e3) return 'Rp ' + Math.round(n / 1e3) + ' rb';
            return this.rp(n);
        },

        get insight() {
            if (this.balance < 0) return INSIGHTS.minus;
            const top = this.segments[0];
            return top ? INSIGHTS[top.name] || INSIGHTS.Lainnya : 'Belum ada pengeluaran. Tambahkan transaksi demo untuk melihat insight.';
        },

        guess(note, type) {
            const text = ' ' + note.toLowerCase() + ' ';
            for (const [category, words] of RULES[type] || []) {
                if (words.some((w) => text.includes(w))) return category;
            }
            return 'Lainnya';
        },

        add() {
            const amount = Number(String(this.form.amount).replace(/\D/g, ''));
            const note = this.form.note.trim();
            if (!note) { this.error = 'Isi catatan dulu, misalnya "Kopi Kenangan".'; return; }
            if (!amount) { this.error = 'Isi nominal lebih dari 0.'; return; }
            this.error = '';
            this.push({ type: this.form.type, note, amount });
            this.form.note = '';
            this.form.amount = '';
        },

        addQuick(q) { this.push(q); },

        push({ type, note, amount }) {
            this.items.push({ id: this.nextId++, type, note, amount, category: this.guess(note, type), isNew: true });
            if (this.items.length > 40) this.items.shift();
        },

        ask(q) {
            const top = this.segments[0];
            this.chat.push({ role: 'user', text: q });
            this.chat.push({ role: 'ai', text: ANSWERS[q]({ top, income: this.income, expense: this.expense, balance: this.balance, rp: (n) => (n < 0 ? '-' : '') + this.rp(n) }) });
            if (this.chat.length > 8) this.chat.splice(0, 2);
        },
    };
}
