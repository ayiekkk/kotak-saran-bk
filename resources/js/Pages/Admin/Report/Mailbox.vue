
<script setup>
import { ref, computed, onMounted } from 'vue';

import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppTable from '@/Components/AppTable.vue';
import AppModal from '@/Components/AppModal.vue';
import AppDynamicButton from '@/Components/Buttons/AppDynamicButton.vue';
import api from '@/lib/axios';

defineOptions({
    layout: AdminLayout,
});

// ==========================================
// STATE
// ==========================================

const reports = ref([]);
const divisions = ref([]);

const isLoading = ref(false);
const isProcessing = ref(false);
const isEditingDivision = ref(false);

const errorMessage = ref('');
const searchQuery = ref('');

const showDetailModal = ref(false);
const showRejectModal = ref(false);

const selectedReport = ref(null);
const selectedDivisionId = ref('');

const rejectErrorMessage = ref('');

// ==========================================
// TABLE CONFIGURATION
// ==========================================

const columns = [
    { key: 'number', label: 'No' },
    { key: 'title', label: 'Judul' },
    { key: 'division', label: 'Divisi', slot: 'division' },
    { key: 'created_at', label: 'Tanggal', slot: 'date' },
    { key: 'action', label: '', slot: 'action' },
];

// ==========================================
// FILTER DATA
// ==========================================

const filteredReports = computed(() => {
    const keyword = searchQuery.value.trim().toLowerCase();

    if (!keyword) {
        return reports.value;
    }

    return reports.value.filter((report) => {
        const title = report.title ?? '';
        const description = report.description ?? '';
        const division = report.division?.name ?? 'Tidak diketahui';

        return (
            title.toLowerCase().includes(keyword) ||
            description.toLowerCase().includes(keyword) ||
            division.toLowerCase().includes(keyword)
        );
    });
});

// ==========================================
// FORMAT DATE
// ==========================================

const formatDate = (date) => {
    if (!date) return '-';

    const parsedDate = new Date(date);

    if (Number.isNaN(parsedDate.getTime())) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(parsedDate);
};

// ==========================================
// FETCH REPORTS
// ==========================================

const fetchReports = async () => {
    isLoading.value = true;
    errorMessage.value = '';

    try {
        const response = await api.get('/mailbox/reports');

        reports.value = response.data.data ?? [];
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil data laporan.';
    } finally {
        isLoading.value = false;
    }
};

// ==========================================
// FETCH DIVISIONS
// ==========================================

const fetchDivisions = async () => {
    try {
        const response = await api.get('/divisions');

        divisions.value = response.data.data ?? [];
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil data divisi.';
    }
};

// ==========================================
// DETAIL MODAL
// ==========================================

const openDetail = async (report) => {
    selectedReport.value = report;
    selectedDivisionId.value = report.division_id ?? '';
    isEditingDivision.value = false;

    showDetailModal.value = true;

    if (divisions.value.length === 0) {
        await fetchDivisions();
    }
};

const closeDetail = () => {
    if (isProcessing.value) return;

    showDetailModal.value = false;
    selectedReport.value = null;
    selectedDivisionId.value = '';
    isEditingDivision.value = false;
};

// ==========================================
// ACCEPT REPORT
// ==========================================

const acceptReport = async () => {
    if (!selectedReport.value || isProcessing.value) return;

    if (!selectedDivisionId.value) {
        errorMessage.value = 'Pilih divisi terlebih dahulu.';
        return;
    }

    isProcessing.value = true;
    errorMessage.value = '';

    try {
        await api.patch(
            `/reports/${selectedReport.value.id}/accept`,
            {
                division_id: selectedDivisionId.value,
            }
        );

        showDetailModal.value = false;
        selectedReport.value = null;
        selectedDivisionId.value = '';

        await fetchReports();
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal menerima laporan.';
    } finally {
        isProcessing.value = false;
    }
};

// ==========================================
// REJECT CONFIRMATION
// ==========================================

const openRejectConfirmation = () => {
    if (!selectedReport.value || isProcessing.value) return;

    rejectErrorMessage.value = '';

    // Tutup detail dan buka konfirmasi.
    showDetailModal.value = false;
    showRejectModal.value = true;
};

const cancelReject = () => {
    if (isProcessing.value) return;

    showRejectModal.value = false;
    rejectErrorMessage.value = '';

    // Kembali ke detail laporan.
    showDetailModal.value = true;
};

// ==========================================
// REJECT REPORT
// ==========================================

const confirmReject = async () => {
    if (!selectedReport.value || isProcessing.value) return;

    isProcessing.value = true;
    rejectErrorMessage.value = '';

    try {
        await api.delete(
            `/reports/${selectedReport.value.id}/reject`
        );

        showRejectModal.value = false;
        showDetailModal.value = false;

        selectedReport.value = null;
        selectedDivisionId.value = '';
        isEditingDivision.value = false;

        await fetchReports();
    } catch (error) {
        rejectErrorMessage.value =
            error.response?.data?.message ??
            'Gagal menghapus laporan. Silakan coba lagi.';
    } finally {
        isProcessing.value = false;
    }
};

// ==========================================
// INITIALIZATION
// ==========================================

onMounted(() => {
    fetchReports();
});
</script>

<template>
    <div class="flex flex-col gap-6">

        <!-- HEADER -->
        <div>
            <h1 class="text-2xl font-semibold text-on-surface">
                Mailbox
            </h1>
            <p>Halaman kelola laporan baru.</p>
        </div>

        <!-- SEARCH -->
        <div class="relative w-full max-w-xs">
            <input
                v-model="searchQuery"
                type="search"
                placeholder="Search text"
                class="w-full rounded-full border border-outline-variant
                       bg-surface-container px-4 py-2 pr-10 text-sm
                       text-on-surface outline-none transition
                       focus:border-primary"
            />

            <span
                class="material-symbols-outlined absolute right-3 top-1/2
                       -translate-y-1/2 text-lg text-on-surface-variant"
            >
                search
            </span>
        </div>

        <!-- ERROR -->
        <div
            v-if="errorMessage"
            class="rounded-lg border border-red-200 bg-red-50
                   p-3 text-sm text-red-600"
            role="alert"
        >
            {{ errorMessage }}
        </div>

        <!-- LOADING -->
        <div
            v-if="isLoading"
            class="rounded-lg border border-outline-variant p-8
                   text-center text-on-surface-variant"
        >
            Memuat data laporan...
        </div>

        <!-- TABLE -->
        <div v-else class="overflow-x-auto">

            <AppTable
                :columns="columns"
                :data="filteredReports"
            >

                <!-- DIVISION -->
                <template #division="{ item }">
                    {{ item.division?.name ?? 'Tidak Diketahui' }}
                </template>

                <!-- DATE -->
                <template #date="{ item }">
                    {{ formatDate(item.created_at) }}
                </template>

                <!-- ACTION -->
                <template #action="{ item }">
                    <button
                        type="button"
                        class="flex h-8 w-8 items-center justify-center
                               rounded-full text-on-surface-variant
                               transition hover:bg-surface-container"
                        title="Lihat detail laporan"
                        @click="openDetail(item)"
                    >
                        <span class="material-symbols-outlined">
                            more_horiz
                        </span>
                    </button>
                </template>

            </AppTable>
        </div>

        <!-- ====================================== -->
        <!-- DETAIL REPORT MODAL -->
        <!-- ====================================== -->

        <AppModal
            :show="showDetailModal"
            title="Detail Laporan"
            max-width="max-w-2xl"
            @close="closeDetail"
        >
            <div
                v-if="selectedReport"
                class="flex flex-col gap-4"
            >

                <!-- JUDUL -->
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-medium text-on-surface-variant">
                        Judul
                    </label>

                    <div
                        class="rounded-md border border-outline-variant
                               bg-surface px-3 py-2 text-sm text-on-surface"
                    >
                        {{ selectedReport.title || 'Tanpa judul' }}
                    </div>
                </div>

                <!-- DESKRIPSI -->
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-medium text-on-surface-variant">
                        Deskripsi
                    </label>

                    <div
                        class="min-h-24 whitespace-pre-line rounded-md
                               border border-outline-variant bg-surface
                               px-3 py-3 text-sm text-on-surface"
                    >
                        {{ selectedReport.description }}
                    </div>
                </div>

                <!-- KATEGORI -->
                <div class="flex flex-col gap-1">

                    <div class="flex items-center justify-between">
                        <label class="text-xs font-medium text-on-surface-variant">
                            Kategori
                        </label>

                        <button
                            type="button"
                            class="text-on-surface-variant transition
                                   hover:text-primary"
                            title="Ubah kategori"
                            @click="isEditingDivision = !isEditingDivision"
                        >
                            <span class="material-symbols-outlined text-lg">
                                edit
                            </span>
                        </button>
                    </div>

                    <div
                        class="rounded-md border border-outline-variant
                               bg-surface px-3 py-2"
                    >
                        <select
                            v-if="isEditingDivision"
                            v-model="selectedDivisionId"
                            class="w-full bg-transparent text-sm
                                   text-on-surface outline-none"
                        >
                            <option value="" disabled>
                                Pilih divisi
                            </option>

                            <option
                                v-for="division in divisions"
                                :key="division.id"
                                :value="division.id"
                            >
                                {{ division.name }}
                            </option>
                        </select>

                        <p v-else class="text-sm text-on-surface">
                            {{ selectedReport.division?.name ?? 'Tidak Diketahui' }}
                        </p>
                    </div>
                </div>

                <!-- TANGGAL -->
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-medium text-on-surface-variant">
                        Tanggal Diterima
                    </label>

                    <div
                        class="rounded-md border border-outline-variant
                               bg-surface px-3 py-2 text-sm text-on-surface"
                    >
                        {{ formatDate(selectedReport.created_at) }}
                    </div>
                </div>

                <!-- FOOTER -->
                <div
                    class="flex justify-end gap-3 border-t
                           border-outline-variant pt-4"
                >
                    <AppDynamicButton
                        label="Tolak"
                        variant="outline"
                        :disabled="isProcessing"
                        @click="openRejectConfirmation"
                    />

                    <AppDynamicButton
                        label="Terima"
                        variant="primary"
                        :disabled="isProcessing || !selectedDivisionId"
                        @click="acceptReport"
                    />
                </div>

            </div>
        </AppModal>

        <!-- ====================================== -->
        <!-- REJECT CONFIRMATION MODAL -->
        <!-- ====================================== -->

        <AppModal
            :show="showRejectModal"
            title="Tolak Laporan?"
            description="Laporan akan dihapus secara permanen dari sistem"
            max-width="max-w-sm"
            @close="cancelReject"
        >
            <div class="mt-5">

                <!-- ERROR -->
                <div
                    v-if="rejectErrorMessage"
                    class="mb-4 rounded-lg border border-red-200
                           bg-red-50 p-3 text-sm text-red-600"
                    role="alert"
                >
                    {{ rejectErrorMessage }}
                </div>

                <!-- ACTIONS -->
                <div class="flex items-center justify-end gap-5">

                    <button
                        type="button"
                        :disabled="isProcessing"
                        class="px-3 py-2 text-sm font-medium
                               text-primary transition
                               hover:opacity-70 disabled:opacity-50"
                        @click="cancelReject"
                    >
                        Batal
                    </button>

                    <button
                        type="button"
                        :disabled="isProcessing"
                        class="px-3 py-2 text-sm font-semibold
                               text-primary transition
                               hover:opacity-70 disabled:opacity-50"
                        @click="confirmReject"
                    >
                        {{
                            isProcessing
                                ? 'Menghapus...'
                                : 'Hapus Laporan'
                        }}
                    </button>

                </div>
            </div>
        </AppModal>

    </div>
</template>
