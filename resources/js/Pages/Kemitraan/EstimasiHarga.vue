<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import KemitraanLayout from '@/Layouts/KemitraanLayout.vue';

const props = defineProps({
    mitras: { type: Array, default: () => [] },
    histories: { type: Object, default: () => ({ data: [] }) },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search || '');
const showModal = ref(false);
const selectedMitra = ref(null);
const requestedAction = ref('Penetapan Harga');
const editingPriceId = ref(null);

const form = useForm({
    user_id: '',
    monthly_price: '',
    effective_date: new Date().toISOString().slice(0, 10),
    notes: '',
});

watch(() => props.filters.search, (value) => {
    search.value = value || '';
});

const formatRupiah = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', maximumFractionDigits: 0,
}).format(Number(value || 0));

const configuredCount = computed(() => props.mitras.filter((mitra) => mitra.monthly_price !== null).length);
const totalEstimate = computed(() => props.mitras.reduce((total, mitra) => total + Number(mitra.monthly_price || 0), 0));
const averageEstimate = computed(() => configuredCount.value ? totalEstimate.value / configuredCount.value : 0);

const applySearch = () => {
    router.get(route('kemitraan.estimasi-harga'), { search: search.value }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetSearch = () => {
    search.value = '';
    applySearch();
};

const openPriceModal = (mitra, action) => {
    selectedMitra.value = mitra;
    requestedAction.value = action;
    editingPriceId.value = null;
    form.reset();
    form.user_id = mitra.id;
    form.effective_date = new Date().toISOString().slice(0, 10);
    form.monthly_price = mitra.monthly_price ?? '';
    showModal.value = true;
};

const openEditModal = (mitra) => {
    selectedMitra.value = mitra;
    requestedAction.value = 'Edit Harga';
    editingPriceId.value = mitra.latest_id;
    form.clearErrors();
    form.user_id = mitra.id;
    form.monthly_price = mitra.monthly_price;
    form.effective_date = mitra.effective_date;
    form.notes = mitra.notes || '';
    showModal.value = true;
};

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            selectedMitra.value = null;
            editingPriceId.value = null;
        },
    };
    if (editingPriceId.value) {
        form.put(route('kemitraan.estimasi-harga.update', editingPriceId.value), options);
    } else {
        form.post(route('kemitraan.estimasi-harga.store'), options);
    }
};

const deletePrice = (mitra) => {
    if (!confirm(`Hapus harga aktif untuk ${mitra.name}? Harga sebelumnya akan dipakai kembali bila tersedia.`)) return;
    router.delete(route('kemitraan.estimasi-harga.destroy', mitra.latest_id), { preserveScroll: true });
};

const actionStyle = (action) => ({
    Upgrade: 'bg-emerald-100 text-emerald-700',
    Downgrade: 'bg-amber-100 text-amber-700',
    'Penetapan Harga': 'bg-indigo-100 text-indigo-700',
    'Penyesuaian Harga': 'bg-slate-100 text-slate-700',
}[action] || 'bg-slate-100 text-slate-700');

const visitPage = (url) => {
    if (!url) return;
    router.get(url, {}, { preserveState: true, preserveScroll: true });
};
</script>

<template>
    <Head title="Estimasi Harga - Kemitraan" />

    <KemitraanLayout>
        <div class="min-h-full bg-slate-50 px-4 py-5 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl space-y-5">
                <section class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-600">Manajemen Kemitraan</p>
                        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Estimasi Harga</h1>
                        <p class="mt-1 text-sm text-slate-500">Tetapkan estimasi biaya bulanan setiap mitra dan rekam perubahan harga secara rapi.</p>
                    </div>
                    <div class="rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
                        <span class="font-semibold">Harga aktif</span> adalah estimasi bulanan terakhir untuk masing-masing mitra.
                    </div>
                </section>

                <section class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Mitra terdaftar</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ mitras.length }}</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Harga sudah diatur</p>
                        <p class="mt-2 text-2xl font-bold text-emerald-600">{{ configuredCount }} <span class="text-sm font-medium text-slate-500">mitra</span></p>
                    </div>
                    <div class="rounded-2xl border border-violet-100 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Rata-rata per bulan</p>
                        <p class="mt-2 text-xl font-bold text-violet-700">{{ formatRupiah(averageEstimate) }}</p>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <label class="block flex-1">
                            <span class="text-xs font-semibold text-slate-600">Cari nama mitra</span>
                            <input v-model="search" @keyup.enter="applySearch" type="search" placeholder="Nama atau email mitra" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        </label>
                        <div class="flex gap-2">
                            <button @click="applySearch" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">Terapkan</button>
                            <button @click="resetSearch" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Reset</button>
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Harga Bulanan Mitra</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Gunakan Upgrade atau Downgrade setiap kali harga berubah agar riwayat tetap tercatat.</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ mitras.length }} mitra</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3 font-semibold">Mitra</th>
                                    <th class="px-5 py-3 font-semibold">Estimasi per bulan</th>
                                    <th class="px-5 py-3 font-semibold">Berlaku sejak</th>
                                    <th class="px-5 py-3 font-semibold">Perubahan terakhir</th>
                                    <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="mitra in mitras" :key="mitra.id" class="hover:bg-slate-50/70">
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-slate-800">{{ mitra.name }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ mitra.email }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span v-if="mitra.monthly_price !== null" class="font-bold text-slate-800">{{ formatRupiah(mitra.monthly_price) }}</span>
                                        <span v-else class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-600">Belum ditetapkan</span>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">{{ mitra.effective_date || '-' }}</td>
                                    <td class="px-5 py-4">
                                        <span v-if="mitra.last_action" :class="['rounded-full px-2.5 py-1 text-xs font-semibold', actionStyle(mitra.last_action)]">{{ mitra.last_action }}</span>
                                        <span v-else class="text-slate-400">-</span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex justify-end gap-2">
                                            <button v-if="mitra.monthly_price === null" @click="openPriceModal(mitra, 'Penetapan Harga')" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-700">Tetapkan</button>
                                            <template v-else>
                                                <button @click="openPriceModal(mitra, 'Upgrade')" class="rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100">Upgrade</button>
                                                <button @click="openPriceModal(mitra, 'Downgrade')" class="rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-100">Downgrade</button>
                                                <button @click="openEditModal(mitra)" class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">Edit</button>
                                                <button @click="deletePrice(mitra)" class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">Hapus</button>
                                            </template>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="mitras.length === 0">
                                    <td colspan="5" class="px-5 py-12 text-center text-sm text-slate-500">Tidak ada mitra yang sesuai dengan pencarian.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="text-base font-bold text-slate-900">Riwayat Perubahan Harga</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Setiap penetapan, upgrade, dan downgrade tersimpan sebagai catatan audit.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                                <tr><th class="px-5 py-3 font-semibold">Tanggal berlaku</th><th class="px-5 py-3 font-semibold">Mitra</th><th class="px-5 py-3 font-semibold">Aksi</th><th class="px-5 py-3 font-semibold">Harga sebelumnya</th><th class="px-5 py-3 font-semibold">Harga baru</th><th class="px-5 py-3 font-semibold">Catatan</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="history in histories.data" :key="history.id">
                                    <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">{{ history.effective_date }}</td>
                                    <td class="px-5 py-3.5 font-semibold text-slate-800">{{ history.mitra_name }}</td>
                                    <td class="px-5 py-3.5"><span :class="['rounded-full px-2.5 py-1 text-xs font-semibold', actionStyle(history.action)]">{{ history.action }}</span></td>
                                    <td class="px-5 py-3.5 text-slate-600">{{ history.previous_price === null ? '-' : formatRupiah(history.previous_price) }}</td>
                                    <td class="px-5 py-3.5 font-semibold text-slate-800">{{ formatRupiah(history.monthly_price) }}</td>
                                    <td class="max-w-xs px-5 py-3.5 text-slate-500">{{ history.notes || '-' }}</td>
                                </tr>
                                <tr v-if="histories.data?.length === 0"><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada riwayat harga.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="histories.last_page > 1" class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row">
                        <p class="text-xs text-slate-500">Menampilkan {{ histories.from }}–{{ histories.to }} dari {{ histories.total }} catatan</p>
                        <div class="flex items-center gap-2">
                            <button @click="visitPage(histories.prev_page_url)" :disabled="!histories.prev_page_url" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 disabled:cursor-not-allowed disabled:opacity-40">Sebelumnya</button>
                            <span class="text-xs font-medium text-slate-600">{{ histories.current_page }} / {{ histories.last_page }}</span>
                            <button @click="visitPage(histories.next_page_url)" :disabled="!histories.next_page_url" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 disabled:cursor-not-allowed disabled:opacity-40">Berikutnya</button>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="showModal = false">
            <form @submit.prevent="submit" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-indigo-600">{{ requestedAction }}</p>
                        <h2 class="mt-1 text-xl font-bold text-slate-900">{{ selectedMitra?.name }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ editingPriceId ? 'Perbarui detail harga aktif.' : (selectedMitra?.monthly_price === null ? 'Tetapkan estimasi biaya pertama.' : `Harga aktif: ${formatRupiah(selectedMitra?.monthly_price)}`) }}</p>
                    </div>
                    <button type="button" @click="showModal = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">✕</button>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <label class="block sm:col-span-2"><span class="text-sm font-semibold text-slate-700">Estimasi harga bulanan</span><input v-model="form.monthly_price" type="number" min="0" step="1" autofocus class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Contoh: 2000000" /><p v-if="form.errors.monthly_price" class="mt-1 text-xs text-rose-600">{{ form.errors.monthly_price }}</p></label>
                    <label class="block"><span class="text-sm font-semibold text-slate-700">Berlaku mulai</span><input v-model="form.effective_date" type="date" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" /><p v-if="form.errors.effective_date" class="mt-1 text-xs text-rose-600">{{ form.errors.effective_date }}</p></label>
                    <label class="block"><span class="text-sm font-semibold text-slate-700">Ringkasan aksi</span><div class="mt-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-700">{{ requestedAction }}</div></label>
                    <label class="block sm:col-span-2"><span class="text-sm font-semibold text-slate-700">Catatan <span class="font-normal text-slate-400">(opsional)</span></span><textarea v-model="form.notes" rows="3" placeholder="Alasan atau detail perubahan harga" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea><p v-if="form.errors.notes" class="mt-1 text-xs text-rose-600">{{ form.errors.notes }}</p></label>
                </div>

                <div class="mt-6 flex justify-end gap-3"><button type="button" @click="showModal = false" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button><button :disabled="form.processing" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:opacity-60">Simpan Harga</button></div>
            </form>
        </div>
    </KemitraanLayout>
</template>
