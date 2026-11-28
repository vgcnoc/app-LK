<script setup>
import { ref, computed, watch } from 'vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import KemitraanLayout from '@/Layouts/KemitraanLayout.vue';

const props = defineProps({
    unpaidInvoices: { type: Object, default: () => ({ data: [] }) },
    paidInvoices: { type: Object, default: () => ({ data: [] }) },
    payments: { type: Object, default: () => ({ data: [] }) },
    report: { type: Object, default: () => ({}) },
    reportInvoices: { type: Array, default: () => [] },
    mitras: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    isAdmin: { type: Boolean, default: false }
});

const formattedTodayDate = computed(() => {
    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long', year: 'numeric', month: 'long', day: 'numeric',
    }).format(new Date());
});

const statusColor = (status) => {
    const map = {
        'Lunas': 'bg-emerald-100 text-emerald-700',
        'Belum Bayar': 'bg-rose-100 text-rose-700',
    };
    return map[status] || 'bg-slate-100 text-slate-700';
};

const formatRupiah = (angka) => {
    if (!angka) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(angka);
};

const reportPeriod = computed(() => {
    const [year, month] = (props.filters.report_month || '').split('-').map(Number);
    return year && month ? new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(new Date(year, month - 1, 1)) : '-';
});

const printReport = () => {
    const content = document.getElementById('printable-report');
    const printWindow = window.open('', '_blank');
    if (!printWindow || !content) {
        alert('Jendela cetak tidak dapat dibuka. Izinkan pop-up untuk aplikasi ini.');
        return;
    }
    printWindow.document.open();
    printWindow.document.write(`<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Rekap Invoice Kemitraan</title><style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, sans-serif; color: #172033; font-size: 10px; }
        h2, h3, p { margin: 0; } .report-title { margin-bottom: 14px; border-bottom: 2px solid #4338ca; padding-bottom: 8px; }
        .report-title h2 { font-size: 17px; margin-bottom: 4px; } .report-title p, .report-note { color: #475569; }
        .report-summary { display: flex; gap: 8px; margin-bottom: 15px; } .report-card { flex: 1; border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px; }
        .report-card p:first-child { font-size: 9px; font-weight: bold; text-transform: uppercase; } .report-card p:nth-child(2) { font-size: 13px; font-weight: bold; margin: 5px 0; }
        .report-table { width: 100%; border-collapse: collapse; margin-top: 10px; } .report-table th, .report-table td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; vertical-align: top; }
        .report-table th { background: #f1f5f9; } .report-table .amount { text-align: right; white-space: nowrap; } .report-table tr { break-inside: avoid; }
        .report-table thead { display: table-header-group; } .report-section-title { font-size: 13px; margin-bottom: 4px; } .report-note { margin-top: 10px; line-height: 1.5; }
    </style></head><body>${content.outerHTML}</body></html>`);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
};

const showModal = ref(false);
const isEditing = ref(false);

const form = useForm({
    id: null,
    user_id: '',
    kategori: 'Bandwidth',
    tipe_pembayaran: '1 Kali',
    tanggal_tagihan: '',
    jatuh_tempo: '',
    nominal: '',
    judul: '',
    keterangan: '',
    status: 'Belum Bayar'
});

const openAddModal = () => {
    isEditing.value = false;
    form.reset();
    showModal.value = true;
};

const openEditModal = (inv) => {
    isEditing.value = true;
    form.id = inv.id;
    form.user_id = inv.user_id;
    form.kategori = inv.kategori || 'Bandwidth';
    form.tipe_pembayaran = inv.tipe_pembayaran || '1 Kali';
    form.tanggal_tagihan = inv.tanggal_tagihan;
    form.jatuh_tempo = inv.jatuh_tempo;
    form.nominal = inv.nominal;
    form.judul = inv.judul;
    form.keterangan = inv.keterangan;
    form.status = inv.status;
    showModal.value = true;
};

const submitForm = () => {
    form.post(route('kemitraan.invoice.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            form.reset();
        }
    });
};

const activeTab = ref(props.filters.active_tab || 'tagihan');
const filterValues = ref({
    unpaid_month: props.filters.unpaid_month || '',
    paid_month: props.filters.paid_month || '',
    payment_month: props.filters.payment_month || '',
    report_month: props.filters.report_month || '',
    invoice_search: props.filters.invoice_search || '',
    payment_search: props.filters.payment_search || '',
    invoice_mitra_id: props.filters.invoice_mitra_id || '',
    payment_mitra_id: props.filters.payment_mitra_id || '',
});

watch(() => props.filters, (filters) => {
    activeTab.value = filters.active_tab || activeTab.value;
    Object.assign(filterValues.value, {
        unpaid_month: filters.unpaid_month || '',
        paid_month: filters.paid_month || '',
        payment_month: filters.payment_month || '',
        report_month: filters.report_month || '',
        invoice_search: filters.invoice_search || '',
        payment_search: filters.payment_search || '',
        invoice_mitra_id: filters.invoice_mitra_id || '',
        payment_mitra_id: filters.payment_mitra_id || '',
    });
}, { deep: true });

const visibleInvoices = computed(() => activeTab.value === 'lunas'
    ? props.paidInvoices.data
    : props.unpaidInvoices.data);
const visibleInvoicePager = computed(() => activeTab.value === 'lunas'
    ? props.paidInvoices
    : props.unpaidInvoices);

const applyFilters = () => {
    router.get(route('kemitraan.invoice'), {
        ...filterValues.value,
        active_tab: activeTab.value,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const changeMonth = (field, offset) => {
    const today = new Date();
    const current = filterValues.value[field] || `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}`;
    const [year, month] = current.split('-').map(Number);
    const date = new Date(year, month - 1 + offset, 1);
    filterValues.value[field] = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
    applyFilters();
};

const resetFilters = (type) => {
    if (type === 'invoice') {
        filterValues.value.unpaid_month = '';
        filterValues.value.paid_month = '';
        filterValues.value.invoice_search = '';
        filterValues.value.invoice_mitra_id = '';
    } else {
        filterValues.value.payment_month = '';
        filterValues.value.payment_search = '';
        filterValues.value.payment_mitra_id = '';
    }
    applyFilters();
};

const visitPage = (url) => {
    if (!url) return;
    router.get(url, { active_tab: activeTab.value }, {
        preserveState: true,
        preserveScroll: true,
    });
};
const showPaymentModal = ref(false);
const currentInvoiceForPayment = ref(null);

const paymentForm = useForm({
    invoice_id: null,
    nominal_bayar: '',
    tanggal_bayar: '',
    metode_pembayaran: 'Transfer',
    keterangan: ''
});

const openPaymentModal = (inv) => {
    currentInvoiceForPayment.value = inv;
    paymentForm.reset();
    paymentForm.invoice_id = inv.id;
    paymentForm.nominal_bayar = inv.nominal - (inv.terbayar || 0);
    paymentForm.tanggal_bayar = new Date().toISOString().split('T')[0];
    showPaymentModal.value = true;
};

const submitPayment = () => {
    paymentForm.post(route('kemitraan.invoice.pay'), {
        preserveScroll: true,
        onSuccess: () => {
            showPaymentModal.value = false;
            paymentForm.reset();
        }
    });
};

const showDetailModal = ref(false);
const currentInvoiceForDetail = ref(null);

const openDetailModal = (inv) => {
    currentInvoiceForDetail.value = inv;
    showDetailModal.value = true;
};
const printInvoice = () => {
    window.print();
};

const deleteInvoice = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus tagihan/invoice ini? (Semua pembayaran terkait juga akan ikut terhapus)')) {
        router.delete(route('kemitraan.invoice.destroy', id), {
            preserveScroll: true
        });
    }
};
</script>

<style>
@media print {
    /* Hide everything in the body by default */
    body * {
        visibility: hidden !important;
    }
    
    /* Hide specific non-print elements */
    .no-print, .no-print * {
        display: none !important;
    }
    
    /* Show only the printable invoice and its contents */
    #printable-invoice, #printable-invoice * {
        visibility: visible !important;
    }
    
    /* Reset layout for printing so it flows naturally */
    #printable-invoice {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        min-height: 100vh !important;
        margin: 0 !important;
        padding: 0 !important;
        background: white !important;
    }
    
    /* Specifically allow modal wrappers to expand for printing, without breaking inner absolutes */
    .print-static {
        position: static !important;
        transform: none !important;
        overflow: visible !important;
    }
}
</style>

<template>
    <Head title="Invoice - Kemitraan" />

    <KemitraanLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex-1 min-w-0">
                    <h2 class="text-xl sm:text-3xl font-bold text-slate-800 tracking-tight">
                        Tagihan / Invoice
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">
                        Daftar tagihan kemitraan.
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <button v-if="isAdmin" @click="openAddModal" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2.5 rounded-xl shadow-sm text-sm font-semibold transition-colors">
                        + Tambah Tagihan
                    </button>
                    <div class="hidden sm:flex items-center gap-2 bg-white border border-slate-200 px-4 py-2.5 rounded-xl shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span class="text-xs sm:text-sm font-medium text-slate-700">{{ formattedTodayDate }}</span>
                    </div>
                </div>
            </div>
        </template>

        <div class="py-4 sm:py-8 bg-slate-50 min-h-screen">
            <div class="max-w-full mx-auto space-y-6">

                <!-- Tabs -->
                <div class="flex flex-wrap gap-1 bg-slate-200/50 p-1 rounded-xl w-fit">
                    <button @click="activeTab = 'tagihan'" :class="[activeTab === 'tagihan' ? 'bg-white shadow-sm text-indigo-700 font-semibold' : 'text-slate-600 hover:text-slate-900 font-medium', 'px-4 py-2 rounded-lg text-sm transition-all']">
                        Daftar Tagihan
                    </button>
                    <button @click="activeTab = 'lunas'" :class="[activeTab === 'lunas' ? 'bg-white shadow-sm text-emerald-700 font-semibold' : 'text-slate-600 hover:text-slate-900 font-medium', 'px-4 py-2 rounded-lg text-sm transition-all']">
                        Invoice Lunas
                    </button>
                    <button @click="activeTab = 'riwayat'" :class="[activeTab === 'riwayat' ? 'bg-white shadow-sm text-indigo-700 font-semibold' : 'text-slate-600 hover:text-slate-900 font-medium', 'px-4 py-2 rounded-lg text-sm transition-all']">
                        Riwayat Pembayaran
                    </button>
                    <button @click="activeTab = 'rekap'" :class="[activeTab === 'rekap' ? 'bg-white shadow-sm text-indigo-700 font-semibold' : 'text-slate-600 hover:text-slate-900 font-medium', 'px-4 py-2 rounded-lg text-sm transition-all']">
                        Rekap Laporan
                    </button>
                </div>

                <div v-if="activeTab !== 'rekap'" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5">
                    <div v-if="activeTab === 'tagihan' || activeTab === 'lunas'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-600">Cari invoice atau mitra</span>
                            <input v-model="filterValues.invoice_search" @keyup.enter="applyFilters" type="search" placeholder="Nomor, judul, atau nama mitra" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-600">Periode invoice</span>
                            <div class="mt-1.5 flex items-center gap-1">
                                <button type="button" @click="changeMonth(activeTab === 'tagihan' ? 'unpaid_month' : 'paid_month', -1)" aria-label="Bulan sebelumnya" class="rounded-lg border border-slate-300 px-3 py-2 text-slate-600 hover:bg-slate-50">‹</button>
                                <input v-if="activeTab === 'tagihan'" v-model="filterValues.unpaid_month" type="month" class="min-w-0 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                <input v-else v-model="filterValues.paid_month" type="month" class="min-w-0 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                <button type="button" @click="changeMonth(activeTab === 'tagihan' ? 'unpaid_month' : 'paid_month', 1)" aria-label="Bulan berikutnya" class="rounded-lg border border-slate-300 px-3 py-2 text-slate-600 hover:bg-slate-50">›</button>
                            </div>
                        </label>
                        <label v-if="isAdmin" class="block">
                            <span class="text-xs font-semibold text-slate-600">Nama mitra</span>
                            <select v-model="filterValues.invoice_mitra_id" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Semua mitra</option>
                                <option v-for="mitra in mitras" :key="mitra.id" :value="String(mitra.id)">{{ mitra.name }}</option>
                            </select>
                        </label>
                        <div class="flex items-end gap-2">
                            <button @click="applyFilters" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition-colors">Terapkan</button>
                            <button @click="resetFilters('invoice')" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition-colors">Reset</button>
                        </div>
                    </div>

                    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-600">Cari pembayaran</span>
                            <input v-model="filterValues.payment_search" @keyup.enter="applyFilters" type="search" placeholder="Nomor invoice, judul, atau mitra" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-600">Bulan pembayaran</span>
                            <input v-model="filterValues.payment_month" type="month" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        </label>
                        <label v-if="isAdmin" class="block">
                            <span class="text-xs font-semibold text-slate-600">Nama mitra</span>
                            <select v-model="filterValues.payment_mitra_id" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Semua mitra</option>
                                <option v-for="mitra in mitras" :key="mitra.id" :value="String(mitra.id)">{{ mitra.name }}</option>
                            </select>
                        </label>
                        <div class="flex items-end gap-2">
                            <button @click="applyFilters" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition-colors">Terapkan</button>
                            <button @click="resetFilters('payment')" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition-colors">Reset</button>
                        </div>
                    </div>
                </div>

                <div v-if="activeTab === 'rekap'" class="space-y-5">
                    <div class="flex flex-wrap items-end gap-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <label class="block"><span class="text-xs font-semibold text-slate-600">Periode laporan</span><input v-model="filterValues.report_month" type="month" class="mt-1.5 block rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" /></label>
                        <button @click="changeMonth('report_month', -1)" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-600">‹</button>
                        <button @click="changeMonth('report_month', 1)" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-600">›</button>
                        <button @click="applyFilters" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Tampilkan</button>
                        <button @click="printReport" class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">Cetak Laporan</button>
                    </div>
                    <div id="printable-report">
                        <div class="report-title mb-4"><h2 class="text-lg font-bold text-slate-800">Rekap Invoice Kemitraan</h2><p class="text-sm text-slate-500">Periode {{ reportPeriod }}</p></div>
                        <div class="report-summary grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <div class="report-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase text-slate-500">Total invoice periode ini</p><p class="mt-2 text-xl font-bold text-slate-800">{{ formatRupiah(report.billed) }}</p><p class="mt-1 text-xs text-slate-500">{{ report.invoice_count || 0 }} invoice · {{ report.paid_count || 0 }} lunas</p></div>
                            <div class="report-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase text-slate-500">Terbayar untuk invoice periode ini</p><p class="mt-2 text-xl font-bold text-emerald-600">{{ formatRupiah(report.paid_on_invoices) }}</p><p class="mt-1 text-xs text-slate-500">Total pembayaran tercatat sampai saat ini</p></div>
                            <div class="report-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase text-slate-500">Sisa invoice periode ini</p><p class="mt-2 text-xl font-bold text-rose-600">{{ formatRupiah(report.outstanding) }}</p><p class="mt-1 text-xs text-slate-500">Termasuk invoice yang dibayar sebagian</p></div>
                            <div class="report-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase text-slate-500">Pembayaran diterima periode ini</p><p class="mt-2 text-xl font-bold text-indigo-600">{{ formatRupiah(report.received) }}</p><p class="mt-1 text-xs text-slate-500">Berdasarkan tanggal bayar, termasuk invoice bulan lain</p></div>
                        </div>
                        <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <h3 class="report-section-title text-sm font-bold text-slate-800">Daftar Invoice Periode {{ reportPeriod }}</h3>
                            <div class="overflow-x-auto">
                                <table class="report-table mt-3 w-full text-left text-sm text-slate-600">
                                    <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-3">No. Invoice</th><th v-if="isAdmin" class="px-3 py-3">Mitra</th><th class="px-3 py-3">Judul</th><th class="px-3 py-3">Tgl Tagihan</th><th class="amount px-3 py-3">Nominal</th><th class="amount px-3 py-3">Terbayar</th><th class="amount px-3 py-3">Sisa</th><th class="px-3 py-3">Status</th></tr></thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr v-for="invoice in reportInvoices" :key="invoice.id"><td class="px-3 py-3 font-medium text-indigo-700">{{ invoice.nomor_invoice }}</td><td v-if="isAdmin" class="px-3 py-3">{{ invoice.mitra_name }}</td><td class="px-3 py-3">{{ invoice.judul || '-' }}</td><td class="px-3 py-3">{{ invoice.tanggal_tagihan || (invoice.created_at || '').slice(0, 10) || '-' }}</td><td class="amount px-3 py-3 text-right">{{ formatRupiah(invoice.nominal) }}</td><td class="amount px-3 py-3 text-right">{{ formatRupiah(invoice.terbayar) }}</td><td class="amount px-3 py-3 text-right">{{ formatRupiah(Math.max(0, Number(invoice.nominal) - Number(invoice.terbayar || 0))) }}</td><td class="px-3 py-3">{{ invoice.status !== 'Lunas' && Number(invoice.terbayar) > 0 ? 'Bayar sebagian' : (invoice.status || 'Belum Bayar') }}</td></tr>
                                        <tr v-if="!reportInvoices.length"><td :colspan="isAdmin ? 8 : 7" class="px-3 py-8 text-center text-slate-500">Tidak ada invoice pada periode ini.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <p class="report-note mt-3 text-xs text-slate-500">Periode invoice berdasarkan tanggal tagihan; jika kosong, digunakan tanggal pembuatan invoice. Pembayaran diterima pada periode ini dapat mencakup invoice bulan lain.</p>
                    </div>
                </div>

                <!-- Table -->
                <div v-if="activeTab === 'tagihan' || activeTab === 'lunas'" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3 bg-slate-50/40">
                        <div>
                            <p class="text-sm font-bold text-slate-800">{{ activeTab === 'lunas' ? 'Invoice yang sudah lunas' : 'Tagihan berjalan belum lunas' }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">{{ activeTab === 'lunas' ? 'Arsip invoice yang sudah dibayar penuh.' : 'Hanya invoice belum lunas pada periode bulan yang dipilih.' }}</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ visibleInvoicePager.total || 0 }} invoice</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-slate-600">
                            <thead class="text-xs uppercase text-slate-400 border-b border-slate-100 bg-slate-50/50">
                                <tr>
                                    <th class="py-4 px-6 font-semibold">No. Invoice</th>
                                    <th v-if="isAdmin" class="py-4 px-6 font-semibold">Mitra</th>
                                    <th class="py-4 px-6 font-semibold">Judul</th>
                                    <th class="py-4 px-6 font-semibold">Nominal</th>
                                    <th class="py-4 px-6 font-semibold">Tgl Tagihan</th>
                                    <th class="py-4 px-6 font-semibold">Jatuh Tempo</th>
                                    <th class="py-4 px-6 font-semibold text-right">Status</th>
                                    <th class="py-4 px-6 font-semibold text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template v-if="visibleInvoices.length > 0">
                                    <tr v-for="inv in visibleInvoices" :key="inv.id" class="hover:bg-slate-50 transition-colors">
                                        <td class="py-4 px-6 font-mono font-medium text-indigo-600 text-sm">{{ inv.nomor_invoice }}</td>
                                        <td v-if="isAdmin" class="py-4 px-6 font-medium text-slate-800">{{ inv.mitra_name }}</td>
                                        <td class="py-4 px-6 font-medium text-slate-800">
                                            {{ inv.judul }}
                                            <div class="flex gap-2 mt-1">
                                                <span v-if="inv.kategori" class="px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-700">{{ inv.kategori }}</span>
                                                <span v-if="inv.tipe_pembayaran" class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">{{ inv.tipe_pembayaran }}</span>
                                            </div>
                                            <div class="text-xs text-slate-400 font-normal mt-0.5 max-w-xs truncate">{{ inv.keterangan }}</div>
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="font-semibold text-slate-800">{{ formatRupiah(inv.nominal) }}</div>
                                            <div v-if="inv.terbayar > 0" class="text-[10px] text-emerald-600 font-medium">Terbayar: {{ formatRupiah(inv.terbayar) }}</div>
                                            <div v-if="inv.terbayar > 0 && inv.nominal - inv.terbayar > 0" class="text-[10px] text-rose-500 font-medium">Sisa: {{ formatRupiah(inv.nominal - inv.terbayar) }}</div>
                                        </td>
                                        <td class="py-4 px-6 text-slate-500">{{ inv.tanggal_tagihan }}</td>
                                        <td class="py-4 px-6 text-rose-500 font-medium">{{ inv.jatuh_tempo }}</td>
                                        <td class="py-4 px-6 text-right">
                                            <span :class="[statusColor(inv.status), 'px-2.5 py-1 rounded-full text-xs font-semibold']">
                                                {{ inv.status }}
                                            </span>
                                        </td>
                                        <td class="py-4 px-6 text-center space-x-2">
                                            <button @click="openDetailModal(inv)" class="px-3 py-1.5 text-xs font-medium text-blue-600 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors">
                                                Detail
                                            </button>
                                            <template v-if="isAdmin">
                                                <button @click="openPaymentModal(inv)" v-if="activeTab !== 'lunas' && inv.status !== 'Lunas'" class="px-3 py-1.5 text-xs font-medium text-emerald-600 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition-colors">
                                                    Bayar
                                                </button>
                                                <button @click="openEditModal(inv)" class="px-3 py-1.5 text-xs font-medium text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors">
                                                    Edit
                                                </button>
                                                <button @click="deleteInvoice(inv.id)" class="px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">
                                                    Hapus
                                                </button>
                                            </template>
                                        </td>
                                    </tr>
                                </template>
                                <tr v-else>
                                    <td :colspan="isAdmin ? 8 : 7" class="py-16 text-center">
                                        <div class="flex flex-col items-center gap-3">
                                            <p class="text-sm text-slate-500">{{ activeTab === 'lunas' ? 'Belum ada invoice lunas sesuai filter.' : 'Tidak ada tagihan belum lunas pada periode ini.' }}</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="visibleInvoicePager.last_page > 1" class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-slate-100 px-5 py-4">
                        <p class="text-xs text-slate-500">Menampilkan {{ visibleInvoicePager.from || 0 }}–{{ visibleInvoicePager.to || 0 }} dari {{ visibleInvoicePager.total || 0 }} invoice</p>
                        <div class="flex items-center gap-2">
                            <button @click="visitPage(visibleInvoicePager.prev_page_url)" :disabled="!visibleInvoicePager.prev_page_url" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 disabled:cursor-not-allowed disabled:opacity-40 hover:bg-slate-50">Sebelumnya</button>
                            <span class="text-xs font-medium text-slate-600">Halaman {{ visibleInvoicePager.current_page }} / {{ visibleInvoicePager.last_page }}</span>
                            <button @click="visitPage(visibleInvoicePager.next_page_url)" :disabled="!visibleInvoicePager.next_page_url" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 disabled:cursor-not-allowed disabled:opacity-40 hover:bg-slate-50">Berikutnya</button>
                        </div>
                    </div>
                </div>

                <div v-if="activeTab === 'riwayat'" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-slate-600">
                            <thead class="text-xs uppercase text-slate-400 border-b border-slate-100 bg-slate-50/50">
                                <tr>
                                    <th class="py-4 px-6 font-semibold">Tgl Bayar</th>
                                    <th class="py-4 px-6 font-semibold">No. Invoice</th>
                                    <th v-if="isAdmin" class="py-4 px-6 font-semibold">Mitra</th>
                                    <th class="py-4 px-6 font-semibold">Nominal Bayar</th>
                                    <th class="py-4 px-6 font-semibold">Metode</th>
                                    <th class="py-4 px-6 font-semibold">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template v-if="payments.data.length > 0">
                                    <tr v-for="pay in payments.data" :key="pay.id" class="hover:bg-slate-50 transition-colors">
                                        <td class="py-4 px-6 text-slate-800">{{ pay.tanggal_bayar }}</td>
                                        <td class="py-4 px-6 font-mono text-indigo-600 text-sm">
                                            {{ pay.nomor_invoice }}
                                            <div class="text-[10px] text-slate-400 truncate max-w-[150px]">{{ pay.judul }}</div>
                                        </td>
                                        <td v-if="isAdmin" class="py-4 px-6 font-medium text-slate-800">{{ pay.mitra_name }}</td>
                                        <td class="py-4 px-6 font-semibold text-emerald-600">{{ formatRupiah(pay.nominal_bayar) }}</td>
                                        <td class="py-4 px-6 text-slate-600">{{ pay.metode_pembayaran }}</td>
                                        <td class="py-4 px-6 text-slate-500 text-xs">{{ pay.keterangan || '-' }}</td>
                                    </tr>
                                </template>
                                <tr v-else>
                                    <td :colspan="isAdmin ? 6 : 5" class="py-16 text-center text-sm text-slate-500">
                                        Belum ada riwayat pembayaran.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="payments.last_page > 1" class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-slate-100 px-5 py-4">
                        <p class="text-xs text-slate-500">Menampilkan {{ payments.from || 0 }}–{{ payments.to || 0 }} dari {{ payments.total || 0 }} pembayaran</p>
                        <div class="flex items-center gap-2">
                            <button @click="visitPage(payments.prev_page_url)" :disabled="!payments.prev_page_url" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 disabled:cursor-not-allowed disabled:opacity-40 hover:bg-slate-50">Sebelumnya</button>
                            <span class="text-xs font-medium text-slate-600">Halaman {{ payments.current_page }} / {{ payments.last_page }}</span>
                            <button @click="visitPage(payments.next_page_url)" :disabled="!payments.next_page_url" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 disabled:cursor-not-allowed disabled:opacity-40 hover:bg-slate-50">Berikutnya</button>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Form Modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity" @click="showModal = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
                    <form @submit.prevent="submitForm">
                        <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                            <h3 class="text-lg leading-6 font-bold text-slate-900 mb-4" id="modal-title">
                                {{ isEditing ? 'Edit Tagihan' : 'Tambah Tagihan Baru' }}
                            </h3>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Pilih Mitra</label>
                                    <select v-model="form.user_id" required class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        <option value="" disabled>-- Pilih Mitra --</option>
                                        <option v-for="m in mitras" :key="m.id" :value="m.id">{{ m.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Kategori Tagihan</label>
                                    <select v-model="form.kategori" required class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        <option value="Registrasi">Registrasi</option>
                                        <option value="Bandwidth & Metro">Bandwidth & Metro</option>
                                        <option value="Bandwidth">Bandwidth</option>
                                        <option value="PPN">PPN</option>
                                        <option value="BHP+USO">BHP+USO</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Tipe Pembayaran</label>
                                    <select v-model="form.tipe_pembayaran" required class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        <option value="1 Kali">1 Kali</option>
                                        <option value="Bulanan">Bulanan</option>
                                    </select>
                                </div>
                                <div class="grid grid-cols-2 gap-4" v-if="form.kategori !== 'Registrasi'">
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700">Tgl Tagihan</label>
                                        <input type="date" v-model="form.tanggal_tagihan" class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700">Jatuh Tempo</label>
                                        <input type="date" v-model="form.jatuh_tempo" class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Nominal (Rp)</label>
                                    <input type="number" v-model="form.nominal" required class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Judul Tagihan</label>
                                    <input type="text" v-model="form.judul" required class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Keterangan</label>
                                    <textarea v-model="form.keterangan" rows="2" class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Status</label>
                                    <select v-model="form.status" required class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        <option value="Belum Bayar">Belum Bayar</option>
                                        <option value="Lunas">Lunas</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="bg-slate-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse rounded-b-2xl border-t border-slate-200">
                            <button type="submit" :disabled="form.processing" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50">
                                {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                            </button>
                            <button type="button" @click="showModal = false" class="mt-3 w-full inline-flex justify-center rounded-xl border border-slate-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Payment Modal -->
        <div v-if="showPaymentModal" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity" @click="showPaymentModal = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md w-full">
                    <form @submit.prevent="submitPayment">
                        <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                            <h3 class="text-lg leading-6 font-bold text-slate-900 mb-4">
                                Pembayaran Tagihan
                            </h3>
                            <div v-if="currentInvoiceForPayment" class="mb-4 p-3 bg-slate-50 rounded-lg border border-slate-200">
                                <div class="text-xs text-slate-500 font-mono">{{ currentInvoiceForPayment.nomor_invoice }}</div>
                                <div class="text-sm font-semibold text-slate-800">{{ currentInvoiceForPayment.judul }}</div>
                                <div class="text-sm mt-1 text-slate-600">Total Tagihan: <span class="font-semibold text-slate-800">{{ formatRupiah(currentInvoiceForPayment.nominal) }}</span></div>
                                <div v-if="currentInvoiceForPayment.terbayar > 0" class="text-sm text-emerald-600">Sudah Dibayar: <span class="font-semibold">{{ formatRupiah(currentInvoiceForPayment.terbayar) }}</span></div>
                                <div class="text-sm mt-1 text-rose-600">Sisa Tagihan: <span class="font-semibold">{{ formatRupiah(currentInvoiceForPayment.nominal - currentInvoiceForPayment.terbayar) }}</span></div>
                            </div>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Nominal Bayar (Rp)</label>
                                    <input type="number" v-model="paymentForm.nominal_bayar" required min="1" class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Tanggal Bayar</label>
                                    <input type="date" v-model="paymentForm.tanggal_bayar" required class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Metode Pembayaran</label>
                                    <select v-model="paymentForm.metode_pembayaran" class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        <option value="Transfer">Transfer</option>
                                        <option value="Cash">Cash</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700">Keterangan Tambahan</label>
                                    <textarea v-model="paymentForm.keterangan" rows="2" class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Misal: Pembayaran tahap 1"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="bg-slate-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse rounded-b-2xl border-t border-slate-200">
                            <button type="submit" :disabled="paymentForm.processing" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-4 py-2 bg-emerald-600 text-base font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50">
                                {{ paymentForm.processing ? 'Menyimpan...' : 'Simpan Pembayaran' }}
                            </button>
                            <button type="button" @click="showPaymentModal = false" class="mt-3 w-full inline-flex justify-center rounded-xl border border-slate-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Detail Modal -->
        <div v-if="showDetailModal" class="fixed inset-0 z-50 overflow-y-auto print-static" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0 print-static">
                <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity no-print" @click="showDetailModal = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen no-print" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl w-full print-static">
                    
                    <!-- Action Bar (Hidden on Print) -->
                    <div class="bg-slate-50 px-6 py-4 border-b border-slate-200 flex justify-between items-center no-print">
                        <h3 class="text-lg font-bold text-slate-800">Detail Invoice</h3>
                        <div class="flex gap-2">
                            <button @click="printInvoice" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                                Print / Download
                            </button>
                            <button @click="showDetailModal = false" class="text-slate-400 hover:text-slate-600 p-2 rounded-lg bg-white border border-slate-200 shadow-sm transition-colors">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Printable Content -->
                    <div id="printable-invoice" class="bg-white p-8 sm:p-12 min-h-screen flex flex-col relative overflow-hidden" style="-webkit-print-color-adjust: exact; print-color-adjust: exact;" v-if="currentInvoiceForDetail">
                        
                        <!-- Watermark -->
                        <div class="absolute inset-0 z-0 flex items-center justify-center opacity-[0.04] pointer-events-none select-none">
                            <template v-if="$page.props.app_logo">
                                <img :src="$page.props.app_logo" class="w-[70%] max-w-2xl object-contain grayscale" style="transform: rotate(-15deg);" alt="Watermark" />
                            </template>
                            <template v-else>
                                <div class="text-[120px] sm:text-[160px] font-extrabold text-[#4c1d95] uppercase rotate-[-30deg] tracking-widest whitespace-nowrap">VIRUZS</div>
                            </template>
                        </div>

                        <div class="flex-grow relative z-10">
                            <!-- Header -->
                            <div class="mb-8 relative mt-2">
                                <!-- Header Content -->
                                <div class="w-full p-3 sm:p-4 flex flex-col sm:flex-row items-center justify-between bg-transparent relative z-10 mx-auto">
                                    <!-- Logo -->
                                    <div class="w-full sm:w-[40%] flex items-center justify-center sm:justify-start pb-3 sm:pb-0 sm:pr-4">
                                        <template v-if="$page.props.app_logo">
                                            <!-- Logo is filtered to match the purple brand color (#4c1d95) so white logos don't disappear -->
                                            <img :src="$page.props.app_logo" class="max-h-8 sm:max-h-12 object-contain w-auto" style="filter: brightness(0) saturate(100%) invert(14%) sepia(87%) saturate(2975%) hue-rotate(258deg) brightness(93%) contrast(107%);" alt="Logo" />
                                        </template>
                                    <template v-else>
                                        <div class="text-2xl sm:text-3xl font-extrabold text-[#4c1d95] tracking-widest uppercase w-full text-center">VIRUZS</div>
                                    </template>
                                </div>
                                
                                <!-- Company Info -->
                                <div class="w-full sm:w-[60%] pt-3 sm:pt-0 sm:pl-4 flex flex-col justify-center">
                                    <h2 class="text-lg sm:text-xl font-extrabold text-[#4c1d95] uppercase tracking-wide mb-2">PT VIRUZS GLOBAL CONNECTION</h2>
                                    <div class="space-y-1 text-xs text-slate-800 font-medium">
                                        <div class="flex items-start gap-2">
                                            <span class="mt-1 text-[8px] text-slate-600">⚫</span>
                                            <span class="leading-relaxed">Jl Cilandak RT 002 RW 002,Desa<br>Sirnajaya,Kec Warungkiara Kab Sukabumi Jawa Barat 43362</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-slate-700" fill="currentColor" viewBox="0 0 20 20"><path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"></path></svg>
                                            <span>+62 889 7639 7034</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                            <span>info@viruzs.co.id , info@viruzs.net</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                                            <span>www.viruzs.co.id</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Decorative Ribbon -->
                            <div class="absolute left-[-2rem] sm:left-[-3rem] top-full mt-2 h-5 sm:h-6 flex items-center w-[calc(100%+2rem)] sm:w-[calc(100%+3rem)]">
                                <div class="h-full bg-[#4c1d95] w-[35%] min-w-[120px]" style="transform: skewX(-45deg); transform-origin: bottom left;"></div>
                                <div class="h-full bg-[#4c1d95] w-5 ml-1.5" style="transform: skewX(-45deg);"></div>
                                <div class="h-full bg-[#f97316] w-12 ml-1.5" style="transform: skewX(-45deg);"></div>
                                <div class="flex-grow h-[2px] bg-[#4c1d95] ml-[-2px]"></div>
                                <div class="w-3 h-3 rounded-full border-[2px] border-[#4c1d95] bg-white ml-[-2px] z-10"></div>
                            </div>
                        </div>

                        <div class="mb-8">
                            <h2 class="text-3xl font-bold text-[#4c1d95] tracking-widest text-center border-b-2 border-slate-100 pb-4">INVOICE</h2>
                        </div>

                        <!-- Billed To & Meta -->
                        <div class="flex flex-col sm:flex-row justify-between gap-8 mb-12">
                            <!-- Client Info -->
                            <div>
                                <p class="text-xs text-slate-400 font-bold uppercase tracking-wider mb-2">Ditagihkan Kepada:</p>
                                <p class="text-lg font-bold text-slate-800">{{ currentInvoiceForDetail.mitra_name || 'Mitra' }}</p>
                            </div>
                            <!-- Invoice Meta -->
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-start sm:justify-end gap-4">
                                    <span class="text-slate-500 w-24">No. Invoice:</span>
                                    <span class="font-bold text-slate-800 w-32 sm:text-right">{{ currentInvoiceForDetail.nomor_invoice }}</span>
                                </div>
                                <div class="flex justify-start sm:justify-end gap-4">
                                    <span class="text-slate-500 w-24">Tgl Tagihan:</span>
                                    <span class="font-bold text-slate-800 w-32 sm:text-right">{{ currentInvoiceForDetail.tanggal_tagihan || '-' }}</span>
                                </div>
                                <div class="flex justify-start sm:justify-end gap-4">
                                    <span class="text-slate-500 w-24">Jatuh Tempo:</span>
                                    <span class="font-bold text-slate-800 w-32 sm:text-right">{{ currentInvoiceForDetail.jatuh_tempo || '-' }}</span>
                                </div>
                                <div class="flex justify-start sm:justify-end gap-4">
                                    <span class="text-slate-500 w-24">Status:</span>
                                    <span class="font-bold text-slate-800 w-32 sm:text-right uppercase">{{ currentInvoiceForDetail.status }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Table -->
                        <div class="mb-12">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-100/70 border-y border-slate-200">
                                        <th class="py-3 px-4 text-xs font-bold text-slate-600 uppercase tracking-wider">Deskripsi</th>
                                        <th class="py-3 px-4 text-xs font-bold text-slate-600 uppercase tracking-wider text-center hidden sm:table-cell">Kategori</th>
                                        <th class="py-3 px-4 text-xs font-bold text-slate-600 uppercase tracking-wider text-right">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="border-b border-slate-100">
                                        <td class="py-4 px-4">
                                            <div class="font-bold text-slate-800">{{ currentInvoiceForDetail.judul }}</div>
                                            <div class="text-sm text-slate-500 mt-1 max-w-sm">{{ currentInvoiceForDetail.keterangan || '-' }}</div>
                                        </td>
                                        <td class="py-4 px-4 text-center text-sm text-slate-700 hidden sm:table-cell">
                                            {{ currentInvoiceForDetail.kategori || '-' }}<br>
                                            <span class="text-xs text-slate-400">{{ currentInvoiceForDetail.tipe_pembayaran || '-' }}</span>
                                        </td>
                                        <td class="py-4 px-4 text-right font-bold text-slate-800">
                                            {{ formatRupiah(currentInvoiceForDetail.nominal) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Totals & Payment Info -->
                        <div class="flex flex-col sm:flex-row justify-between gap-6">
                            <!-- Payment Info -->
                            <div class="w-full sm:w-1/2 p-4 bg-slate-50/50 rounded-xl border border-slate-100">
                                <p class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">Catatan:</p>
                                <p class="text-sm text-slate-600 font-medium">Pembayaran dapat ditransfer ke rekening berikut:</p>
                                <p class="text-lg font-bold text-indigo-700 mt-1">BNI 2137685246</p>
                                <p class="mt-1 text-sm font-semibold text-slate-700">a.n. PT VIRUZS GLOBAL CONNECTION</p>
                            </div>

                            <!-- Totals -->
                            <div class="w-full sm:w-1/2 md:w-1/3 space-y-3">
                                <div class="flex justify-between items-center text-sm px-4">
                                    <span class="text-slate-600 font-medium">Total Tagihan</span>
                                    <span class="font-bold text-slate-800">{{ formatRupiah(currentInvoiceForDetail.nominal) }}</span>
                                </div>
                                <div class="flex justify-between items-center text-sm px-4">
                                    <span class="text-slate-600 font-medium">Sudah Dibayar</span>
                                    <span class="font-bold text-emerald-600">{{ formatRupiah(currentInvoiceForDetail.terbayar || 0) }}</span>
                                </div>
                                <div class="border-t-2 border-slate-800 pt-3 flex justify-between items-center px-4">
                                    <span class="text-sm font-bold text-slate-800">SISA TAGIHAN</span>
                                    <span class="text-lg font-bold text-rose-600">{{ formatRupiah(currentInvoiceForDetail.nominal - (currentInvoiceForDetail.terbayar || 0)) }}</span>
                                </div>
                            </div>
                        </div>
                        
                        </div> <!-- End flex-grow wrapper -->

                        <!-- Footer Banner -->
                        <div class="mt-8 shrink-0 w-full flex items-stretch h-16 sm:h-20 bg-white border-y border-slate-200 relative overflow-hidden z-10 shadow-sm">
                            <!-- Purple left section -->
                            <div class="bg-[#4c1d95] flex flex-col justify-center text-white px-2 sm:px-6 relative z-10 w-48 sm:w-[280px] flex-shrink-0" style="clip-path: polygon(0 0, 100% 0, 85% 100%, 0% 100%);">
                                <div class="flex items-center gap-2 sm:gap-3 w-40 sm:w-56">
                                    <div class="w-8 h-8 sm:w-10 sm:h-10 border-2 border-white rounded-lg flex items-center justify-center shrink-0 p-1">
                                        <svg class="w-full h-full" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-medium text-[8px] sm:text-xs leading-tight">Growing Connections,</p>
                                        <p class="font-medium text-[8px] sm:text-xs leading-tight">Shaping The Future</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Right section with features -->
                            <div class="flex-grow flex items-center justify-around px-2 sm:px-8 relative -ml-8 sm:-ml-12 bg-slate-50">
                                <!-- Slanted decorative borders -->
                                <div class="absolute left-0 top-0 bottom-0 w-32 overflow-hidden hidden sm:block">
                                    <div class="absolute left-8 bottom-0 w-12 h-3 bg-[#4c1d95]" style="transform: skewX(-45deg)"></div>
                                    <div class="absolute left-[88px] bottom-0 w-12 h-3 bg-[#f97316]" style="transform: skewX(-45deg)"></div>
                                </div>
                                
                                <div class="flex items-center gap-1.5 sm:gap-2 z-10 ml-8 sm:ml-20">
                                    <svg class="w-4 h-4 sm:w-6 sm:h-6 text-[#4c1d95]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                                    </svg>
                                    <div class="text-[7px] sm:text-[10px] font-bold text-[#4c1d95] leading-tight">Internet<br>Dedicated</div>
                                </div>
                                
                                <div class="h-6 sm:h-8 w-px bg-slate-300"></div>
                                
                                <div class="flex items-center gap-1.5 sm:gap-2 z-10">
                                    <svg class="w-4 h-4 sm:w-6 sm:h-6 text-[#4c1d95]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                                    </svg>
                                    <div class="text-[7px] sm:text-[10px] font-bold text-[#4c1d95] leading-tight">Internet<br>Broadband</div>
                                </div>
                                
                                <div class="h-6 sm:h-8 w-px bg-slate-300"></div>

                                <div class="flex items-center gap-1.5 sm:gap-2 z-10">
                                    <svg class="w-4 h-4 sm:w-6 sm:h-6 text-[#4c1d95]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                    <div class="text-[7px] sm:text-[10px] font-bold text-[#4c1d95] leading-tight">Reliable<br>Connection</div>
                                </div>
                                
                                <div class="h-6 sm:h-8 w-px bg-slate-300"></div>
                                
                                <div class="flex items-center gap-1.5 sm:gap-2 z-10 pr-2">
                                    <svg class="w-4 h-4 sm:w-6 sm:h-6 text-[#4c1d95]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                    <div class="text-[7px] sm:text-[10px] font-bold text-[#4c1d95] leading-tight">24/7<br>Support</div>
                                </div>
                            </div>
                            
                            <!-- Bottom thin purple line -->
                            <div class="absolute bottom-0 left-0 right-0 h-1 bg-[#4c1d95] z-20"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </KemitraanLayout>
</template>
