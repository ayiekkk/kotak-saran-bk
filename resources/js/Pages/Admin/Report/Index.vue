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
const isExporting = ref(false);
const isUpdatingDivision = ref(false);

const errorMessage = ref('');
const successMessage = ref('');
const modalError = ref('');
const searchQuery = ref('');

const showFilter = ref(false);
const filterDivisionId = ref('');

const showDetailModal = ref(false);
const showRecapModal = ref(false);

const selectedReport = ref(null);
const selectedDivisionId = ref('');

const isEditingDivision = ref(false);

// ==========================================
// TABLE CONFIGURATION
// ==========================================

const columns = [
    { key: 'number', label: 'No' },
    { key: 'title', label: 'Judul' },
    { key: 'description', label: 'Deskripsi', slot: 'description' },
    { key: 'division', label: 'Divisi', slot: 'division' },
    { key: 'created_at', label: 'Tanggal', slot: 'date' },
    { key: 'action', label: '', slot: 'action' },
];

// ==========================================
// SEARCH
// ==========================================

const filteredReports = computed(() => {
    const keyword = searchQuery.value.trim().toLowerCase();

    if (!keyword) return reports.value;

    return reports.value.filter((report) => {
        const title = report.title ?? '';
        const description = report.description ?? '';
        const division = report.division?.name ?? '';

        return (
            title.toLowerCase().includes(keyword) ||
            description.toLowerCase().includes(keyword) ||
            division.toLowerCase().includes(keyword)
        );
    });
});

// ==========================================
// DATE FORMAT
// ==========================================

const formatDate = (date) => {
    if (!date) return '-';

    const parsedDate = new Date(date);

    if (Number.isNaN(parsedDate.getTime())) return '-';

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
        const params = {};

        if (filterDivisionId.value) {
            params.division_id = filterDivisionId.value;
        }

        const response = await api.get('/reports', { params });

        reports.value = response.data.data ?? [];
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil laporan aktif.';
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
// FILTER
// ==========================================

const applyFilter = async () => {
    showFilter.value = false;
    await fetchReports();
};

const resetFilter = async () => {
    filterDivisionId.value = '';
    showFilter.value = false;

    await fetchReports();
};

// ==========================================
// DETAIL MODAL
// ==========================================

const openDetail = (report) => {
    selectedReport.value = report;
    selectedDivisionId.value = report.division_id ?? '';

    isEditingDivision.value = false;
    modalError.value = '';

    showDetailModal.value = true;
};

const closeDetail = () => {
    if (isUpdatingDivision.value) return;

    showDetailModal.value = false;
    selectedReport.value = null;

    selectedDivisionId.value = '';
    isEditingDivision.value = false;
    modalError.value = '';
};

// ==========================================
// EDIT DIVISION
// ==========================================

const startEditDivision = () => {
    if (!selectedReport.value) return;

    selectedDivisionId.value =
        selectedReport.value.division_id ?? '';

    isEditingDivision.value = true;
    modalError.value = '';
};

const cancelEditDivision = () => {
    selectedDivisionId.value =
        selectedReport.value?.division_id ?? '';

    isEditingDivision.value = false;
    modalError.value = '';
};

const updateDivision = async () => {
    if (!selectedReport.value || !selectedDivisionId.value) {
        modalError.value = 'Pilih divisi terlebih dahulu.';
        return;
    }

    isUpdatingDivision.value = true;
    modalError.value = '';

    try {
        const response = await api.patch(
            `/reports/${selectedReport.value.id}/division`,
            {
                division_id: selectedDivisionId.value,
            }
        );

        const updatedReport = response.data.data;

        // Perbarui data popup.
        selectedReport.value = updatedReport;

        // Perbarui data tabel.
        const index = reports.value.findIndex(
            report => report.id === updatedReport.id
        );

        if (index !== -1) {
            reports.value[index] = updatedReport;
        }

        isEditingDivision.value = false;
    } catch (error) {
        modalError.value =
            error.response?.data?.message ??
            'Gagal memperbarui kategori.';
    } finally {
        isUpdatingDivision.value = false;
    }
};

// ==========================================
// RECAP CONFIRMATION
// ==========================================

const openRecapConfirmation = () => {
    successMessage.value = '';
    errorMessage.value = '';

    showRecapModal.value = true;
};

const closeRecapConfirmation = () => {
    if (isExporting.value) return;

    showRecapModal.value = false;
};

// ==========================================
// EXPORT RECAP
// ==========================================

const exportRecap = async () => {
    if (isExporting.value) return;

    isExporting.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        // Backend memproses seluruh laporan accepted.
        const response = await api.post('/recaps/export');

        successMessage.value =
            response.data.message ?? 'Rekap berhasil dibuat.';

        showRecapModal.value = false;

        // Laporan sudah berubah menjadi archived.
        await fetchReports();

        // Perbarui badge Mailbox tidak diperlukan karena
        // proses ini hanya mengubah status accepted menjadi archived.
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal membuat rekap laporan.';

        showRecapModal.value = false;
    } finally {
        isExporting.value = false;
    }
};

// ==========================================
// INITIALIZATION
// ==========================================

onMounted(() => {
    fetchReports();
    fetchDivisions();
});
</script>

<template>
    <div class="flex flex-col gap-5">

        <!-- HEADER -->
        <div>
            <h1 class="text-2xl font-semibold text-on-surface">
                Laporan Aktif
            </h1>
            <p class="">Halaman kelola laporan.</p>
        </div>

        <!-- TOOLBAR -->
        <div class="flex flex-wrap items-end justify-between gap-3">

            <div class="flex flex-wrap items-center gap-3">

                <!-- SEARCH -->
                <div class="relative w-full max-w-xs">
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Search text"
                        class="w-full rounded-full border border-outline-variant
                               bg-surface-container py-2 pl-4 pr-10 text-xs
                               text-on-surface outline-none
                               focus:border-primary"
                    />

                    <span
                        class="material-symbols-outlined absolute right-3
                               top-1/2 -translate-y-1/2 text-base
                               text-on-surface-variant"
                    >
                        search
                    </span>
                </div>

                <!-- FILTER -->
                <div class="relative">
                    <AppDynamicButton
                        label="Filter"
                        icon="filter_alt"
                        size="sm"
                        @click="showFilter = !showFilter"
                    />

                    <!-- FILTER PANEL -->
                    <div
                        v-if="showFilter"
                        class="absolute left-0 top-full z-20 mt-2
                               w-64 rounded-lg border border-outline-variant
                               bg-surface p-4 shadow-lg"
                    >
                        <label class="mb-2 block text-sm font-medium">
                            Filter berdasarkan divisi
                        </label>

                        <select
                            v-model="filterDivisionId"
                            class="w-full rounded-md border border-outline-variant
                                   bg-surface px-3 py-2 text-sm outline-none"
                        >
                            <option value="">
                                Semua divisi
                            </option>

                            <option
                                v-for="division in divisions"
                                :key="division.id"
                                :value="division.id"
                            >
                                {{ division.name }}
                            </option>
                        </select>

                        <div class="mt-3 flex justify-end gap-2">
                            <AppDynamicButton
                                label="Reset"
                                variant="outline"
                                size="sm"
                                @click="resetFilter"
                            />

                            <AppDynamicButton
                                label="Terapkan"
                                size="sm"
                                @click="applyFilter"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- REKAP -->
            <AppDynamicButton
                label="Rekap"
                icon="inventory_2"
                size="sm"
                :disabled="isExporting"
                @click="openRecapConfirmation"
            />
        </div>

        <!-- SUCCESS MESSAGE -->
        <div
            v-if="successMessage"
            class="rounded-lg border border-green-200
                   bg-green-50 p-3 text-sm text-green-700"
        >
            {{ successMessage }}
        </div>

        <!-- ERROR MESSAGE -->
        <div
            v-if="errorMessage"
            class="rounded-lg border border-red-200
                   bg-red-50 p-3 text-sm text-red-600"
        >
            {{ errorMessage }}
        </div>

        <!-- TABLE -->
        <div
            v-if="isLoading"
            class="py-10 text-center text-sm text-on-surface-variant"
        >
            Memuat laporan aktif...
        </div>

        <div v-else class="overflow-x-auto">

            <AppTable
                :columns="columns"
                :data="filteredReports"
            >

                <!-- DESCRIPTION -->
                <template #description="{ item }">
                    <span
                        class="block max-w-48 truncate"
                        :title="item.description"
                    >
                        {{ item.description }}
                    </span>
                </template>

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
                        title="Lihat detail"
                        class="flex h-8 w-8 items-center justify-center
                               rounded-full text-on-surface-variant
                               transition hover:bg-surface-container"
                        @click="openDetail(item)"
                    >
                        <span class="material-symbols-outlined text-lg">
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
            title=""
            max-width="max-w-2xl"
            @close="closeDetail"
        >
            <div
                v-if="selectedReport"
                class="flex flex-col gap-5"
            >

                <!-- JUDUL -->
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-medium text-on-surface-variant">
                        Judul
                    </label>

                    <div
                        class="rounded-md border border-outline-variant
                               bg-surface px-3 py-3 text-sm text-on-surface"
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
                        class="min-h-28 whitespace-pre-line rounded-md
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
                            v-if="!isEditingDivision"
                            type="button"
                            title="Ubah kategori"
                            class="text-on-surface-variant transition
                                   hover:text-primary"
                            @click="startEditDivision"
                        >
                            <span class="material-symbols-outlined text-lg">
                                edit
                            </span>
                        </button>
                    </div>

                    <div
                        class="rounded-md border border-outline-variant
                               bg-surface px-3 py-3"
                    >
                        <select
                            v-if="isEditingDivision"
                            v-model="selectedDivisionId"
                            class="w-full bg-transparent text-sm
                                   text-on-surface outline-none"
                        >
                            <option value="" disabled>
                                Pilih kategori
                            </option>

                            <option
                                v-for="division in divisions"
                                :key="division.id"
                                :value="division.id"
                            >
                                {{ division.name }}
                            </option>
                        </select>

                        <p
                            v-else
                            class="text-sm text-on-surface"
                        >
                            {{ selectedReport.division?.name ?? 'Tidak Diketahui' }}
                        </p>
                    </div>

                    <!-- EDIT ACTION -->
                    <div
                        v-if="isEditingDivision"
                        class="flex justify-end gap-2 pt-2"
                    >
                        <AppDynamicButton
                            label="Batal"
                            variant="outline"
                            size="sm"
                            :disabled="isUpdatingDivision"
                            @click="cancelEditDivision"
                        />

                        <AppDynamicButton
                            label="Simpan"
                            size="sm"
                            :disabled="isUpdatingDivision || !selectedDivisionId"
                            @click="updateDivision"
                        />
                    </div>

                    <!-- MODAL ERROR -->
                    <p
                        v-if="modalError"
                        class="text-xs text-red-600"
                    >
                        {{ modalError }}
                    </p>
                </div>

                <!-- TANGGAL TERKIRIM -->
                <div class="flex flex-col gap-1">
                    <label class="text-xs font-medium text-on-surface-variant">
                        Tanggal terkirim
                    </label>

                    <div
                        class="rounded-md border border-outline-variant
                               bg-surface px-3 py-3 text-sm text-on-surface"
                    >
                        {{ formatDate(selectedReport.created_at) }}
                    </div>
                </div>

            </div>
        </AppModal>

        <!-- ====================================== -->
        <!-- RECAP CONFIRMATION MODAL -->
        <!-- ====================================== -->

        <AppModal
            :show="showRecapModal"
            title="Buat Rekap Laporan"
            description="Konfirmasi proses pembuatan rekap."
            max-width="max-w-md"
            @close="closeRecapConfirmation"
        >
            <div class="flex flex-col gap-4">

                <div
                    class="rounded-lg border border-outline-variant
                           bg-surface-container p-4"
                >
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-2xl text-primary">
                            info
                        </span>

                        <div class="flex flex-col gap-2">
                            <p class="text-sm font-medium text-on-surface">
                                Apakah kamu yakin ingin membuat rekap?
                            </p>

                            <p class="text-sm text-on-surface-variant">
                                Sistem akan merekap seluruh laporan yang
                                berstatus diterima (accepted), termasuk
                                laporan dari semua divisi.
                            </p>

                            <p class="text-sm text-on-surface-variant">
                                Laporan yang berhasil direkap akan otomatis
                                berubah menjadi arsip dan tidak lagi muncul
                                di halaman Laporan Aktif.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <AppDynamicButton
                        label="Batal"
                        variant="outline"
                        :disabled="isExporting"
                        @click="closeRecapConfirmation"
                    />

                    <AppDynamicButton
                        :label="isExporting ? 'Memproses...' : 'Buat Rekap'"
                        icon="inventory_2"
                        :disabled="isExporting"
                        @click="exportRecap"
                    />
                </div>

            </div>
        </AppModal>

    </div>
</template>