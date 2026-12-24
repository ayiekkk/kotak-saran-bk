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

const recaps = ref([]);
const selectedRecap = ref(null);

const searchQuery = ref('');
const selectedAdmin = ref('');
const selectedYear = ref('');

const isLoading = ref(false);
const isLoadingDetail = ref(false);
const downloadingId = ref(null);

const errorMessage = ref('');
const detailError = ref('');

const showFilter = ref(false);
const showDetailModal = ref(false);

// ==========================================
// TABLE CONFIGURATION
// ==========================================

const columns = [
    { key: 'number', label: 'No' },
    { key: 'id', label: 'ID Rekap', slot: 'recapId' },
    { key: 'user', label: 'Admin', slot: 'admin' },
    { key: 'period', label: 'Periode', slot: 'period' },
    { key: 'exported_at', label: 'Tanggal Rekap', slot: 'exportedAt' },
    { key: 'action', label: 'Aksi', slot: 'action' },
];

// ==========================================
// DATE HELPERS
// ==========================================

// Menghindari pergeseran tanggal pada format YYYY-MM-DD.
const parseDate = (value) => {
    if (!value) return null;

    const dateOnly = String(value).slice(0, 10);
    const match = dateOnly.match(/^(\d{4})-(\d{2})-(\d{2})$/);

    if (match) {
        return new Date(
            Number(match[1]),
            Number(match[2]) - 1,
            Number(match[3])
        );
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? null : date;
};

const formatDate = (value) => {
    const date = parseDate(value);

    if (!date) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(date);
};

const formatLongDate = (value) => {
    const date = parseDate(value);

    if (!date) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(date);
};

const formatDateTime = (value) => {
    if (!value) return '-';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(date);
};

const formatLongDateTime = (value) => {
    if (!value) return '-';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(date);
};

const formatPeriod = (recap) => {
    const start = formatDate(recap.period_start);
    const end = formatDate(recap.period_end);

    if (start === '-' || end === '-') return '-';

    return start === end ? start : `${start} - ${end}`;
};

const formatRecapId = (id) => {
    return String(id).padStart(4, '0');
};

// ==========================================
// FILTER OPTIONS
// ==========================================

const adminOptions = computed(() => {
    const names = recaps.value
        .map(recap => recap.user?.name)
        .filter(Boolean);

    return [...new Set(names)];
});

const yearOptions = computed(() => {
    const years = recaps.value
        .map(recap => {
            const date = parseDate(recap.period_start);
            return date?.getFullYear();
        })
        .filter(Boolean);

    return [...new Set(years)].sort((a, b) => b - a);
});

// ==========================================
// SEARCH & FILTER
// ==========================================

const filteredRecaps = computed(() => {
    const keyword = searchQuery.value.trim().toLowerCase();

    return recaps.value.filter((recap) => {
        const recapId = formatRecapId(recap.id);
        const admin = recap.user?.name ?? '';
        const period = formatPeriod(recap);
        const exportedAt = formatDateTime(recap.exported_at);

        const matchesSearch =
            !keyword ||
            recapId.toLowerCase().includes(keyword) ||
            admin.toLowerCase().includes(keyword) ||
            period.toLowerCase().includes(keyword) ||
            exportedAt.toLowerCase().includes(keyword);

        const matchesAdmin =
            !selectedAdmin.value ||
            admin === selectedAdmin.value;

        const recapYear = parseDate(recap.period_start)?.getFullYear();

        const matchesYear =
            !selectedYear.value ||
            String(recapYear) === selectedYear.value;

        return matchesSearch && matchesAdmin && matchesYear;
    });
});

// ==========================================
// FETCH RECAPS
// ==========================================

const fetchRecaps = async () => {
    isLoading.value = true;
    errorMessage.value = '';

    try {
        const response = await api.get('/recaps');

        recaps.value = response.data.data ?? [];
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil riwayat rekap.';
    } finally {
        isLoading.value = false;
    }
};

// ==========================================
// DETAIL RECAP
// ==========================================

const openDetail = async (recap) => {
    showDetailModal.value = true;
    isLoadingDetail.value = true;

    selectedRecap.value = recap;
    detailError.value = '';

    try {
        const response = await api.get(`/recaps/${recap.id}`);

        selectedRecap.value = response.data.data;
    } catch (error) {
        detailError.value =
            error.response?.data?.message ??
            'Gagal mengambil detail rekap.';
    } finally {
        isLoadingDetail.value = false;
    }
};

const closeDetail = () => {
    if (downloadingId.value !== null) return;

    showDetailModal.value = false;
    selectedRecap.value = null;
    detailError.value = '';
};

// ==========================================
// DETAIL CALCULATIONS
// ==========================================

const recapDivisions = computed(() => {
    return selectedRecap.value?.recap_divisions ?? [];
});

const totalReports = computed(() => {
    return recapDivisions.value.reduce((total, item) => {
        return total + (item.recap_reports?.length ?? 0);
    }, 0);
});

// ==========================================
// DOWNLOAD EXCEL
// ==========================================

const downloadExcel = async (recapDivision) => {
    if (downloadingId.value !== null) return;

    downloadingId.value = recapDivision.id;

    try {
        const response = await api.get(
            `/recap-divisions/${recapDivision.id}/download`,
            {
                responseType: 'blob',
            }
        );

        // Ambil nama file dari header jika tersedia.
        const disposition = response.headers['content-disposition'];

        let fileName = `rekap-${recapDivision.id}.xlsx`;

        if (disposition) {
            const match = disposition.match(
                /filename\*?=(?:UTF-8''|")?([^";]+)/i
            );

            if (match?.[1]) {
                fileName = decodeURIComponent(
                    match[1].replaceAll('"', '')
                );
            }
        }

        const fileUrl = window.URL.createObjectURL(
            new Blob([response.data], {
                type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            })
        );

        const link = document.createElement('a');

        link.href = fileUrl;
        link.download = fileName;

        document.body.appendChild(link);
        link.click();
        link.remove();

        window.URL.revokeObjectURL(fileUrl);
    } catch (error) {
        detailError.value =
            'Gagal mengunduh file Excel. Periksa apakah file masih tersedia.';
    } finally {
        downloadingId.value = null;
    }
};

// ==========================================
// INITIALIZATION
// ==========================================

onMounted(() => {
    fetchRecaps();
});
</script>

<template>
    <div class="flex flex-col gap-6">

        <!-- HEADER -->
        <div>
            <h1 class="text-2xl font-semibold text-on-surface">
                Riwayat Rekap
            </h1>
        </div>

        <!-- TOOLBAR -->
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

                <div
                    v-if="showFilter"
                    class="absolute left-0 top-full z-20 mt-2
                           w-64 rounded-lg border border-outline-variant
                           bg-surface p-4 shadow-lg"
                >
                    <div class="flex flex-col gap-3">

                        <div>
                            <label class="mb-1 block text-xs font-medium">
                                Admin pembuat
                            </label>

                            <select
                                v-model="selectedAdmin"
                                class="w-full rounded-md border border-outline-variant
                                       bg-surface px-3 py-2 text-sm outline-none"
                            >
                                <option value="">Semua admin</option>

                                <option
                                    v-for="admin in adminOptions"
                                    :key="admin"
                                    :value="admin"
                                >
                                    {{ admin }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium">
                                Tahun periode
                            </label>

                            <select
                                v-model="selectedYear"
                                class="w-full rounded-md border border-outline-variant
                                       bg-surface px-3 py-2 text-sm outline-none"
                            >
                                <option value="">Semua tahun</option>

                                <option
                                    v-for="year in yearOptions"
                                    :key="year"
                                    :value="String(year)"
                                >
                                    {{ year }}
                                </option>
                            </select>
                        </div>

                        <div class="flex justify-end gap-2">
                            <AppDynamicButton
                                label="Reset"
                                variant="outline"
                                size="sm"
                                @click="
                                    selectedAdmin = '';
                                    selectedYear = '';
                                    showFilter = false;
                                "
                            />

                            <AppDynamicButton
                                label="Terapkan"
                                size="sm"
                                @click="showFilter = false"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ERROR -->
        <div
            v-if="errorMessage"
            class="rounded-lg border border-red-200
                   bg-red-50 p-3 text-sm text-red-600"
        >
            {{ errorMessage }}
        </div>

        <!-- LOADING -->
        <div
            v-if="isLoading"
            class="py-10 text-center text-sm text-on-surface-variant"
        >
            Memuat riwayat rekap...
        </div>

        <!-- TABLE -->
        <div v-else class="overflow-x-auto">

            <AppTable
                :columns="columns"
                :data="filteredRecaps"
            >

                <!-- RECAP ID -->
                <template #recapId="{ item }">
                    {{ formatRecapId(item.id) }}
                </template>

                <!-- ADMIN -->
                <template #admin="{ item }">
                    <div class="flex items-center gap-2">
                        <span
                            class="material-symbols-outlined text-base
                                   text-on-surface-variant"
                        >
                            person_outline
                        </span>

                        {{ item.user?.name ?? 'Tidak diketahui' }}
                    </div>
                </template>

                <!-- PERIOD -->
                <template #period="{ item }">
                    {{ formatPeriod(item) }}
                </template>

                <!-- EXPORTED AT -->
                <template #exportedAt="{ item }">
                    {{ formatDateTime(item.exported_at) }}
                </template>

                <!-- ACTION -->
                <template #action="{ item }">
                    <button
                        type="button"
                        class="rounded-full bg-indigo-100 px-3 py-1.5
                               text-xs font-medium text-indigo-900
                               transition hover:bg-indigo-200"
                        @click="openDetail(item)"
                    >
                        Lihat Detail
                    </button>
                </template>

            </AppTable>
        </div>

        <!-- ====================================== -->
        <!-- DETAIL MODAL -->
        <!-- ====================================== -->

        <AppModal
            :show="showDetailModal"
            :title="
                selectedRecap
                    ? `RIWAYAT REKAP ${formatRecapId(selectedRecap.id)}`
                    : 'RIWAYAT REKAP'
            "
            description="Rincian kompilasi laporan per divisi dan berkas Excel tersimpan"
            max-width="max-w-4xl"
            @close="closeDetail"
        >
            <div class="max-h-[75vh] overflow-y-auto">

                <!-- LOADING DETAIL -->
                <div
                    v-if="isLoadingDetail"
                    class="py-12 text-center text-sm text-on-surface-variant"
                >
                    Memuat detail rekap...
                </div>

                <div
                    v-else-if="selectedRecap"
                    class="flex flex-col gap-6"
                >

                    <!-- DETAIL ERROR -->
                    <div
                        v-if="detailError"
                        class="rounded-lg border border-red-200
                               bg-red-50 p-3 text-sm text-red-600"
                    >
                        {{ detailError }}
                    </div>

                    <!-- INFORMASI REKAP -->
                    <section
                        class="rounded-3xl border border-outline-variant
                               bg-surface-container-low p-5"
                    >
                        <div class="mb-4 flex items-center gap-3">
                            <span
                                class="material-symbols-outlined text-xl
                                       text-on-surface-variant"
                            >
                                info
                            </span>

                            <h3 class="text-xs font-semibold tracking-wide">
                                INFORMASI REKAP
                            </h3>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">

                            <div class="rounded-xl border border-outline-variant bg-surface p-4">
                                <p class="text-xs text-on-surface-variant">
                                    ID Rekap
                                </p>

                                <p class="font-medium text-on-surface">
                                    {{ formatRecapId(selectedRecap.id) }}
                                </p>
                            </div>

                            <div class="rounded-xl border border-outline-variant bg-surface p-4">
                                <p class="text-xs text-on-surface-variant">
                                    Periode Laporan
                                </p>

                                <p class="font-medium text-on-surface">
                                    {{ formatLongDate(selectedRecap.period_start) }}
                                    <template
                                        v-if="
                                            selectedRecap.period_start !==
                                            selectedRecap.period_end
                                        "
                                    >
                                        -
                                        {{ formatLongDate(selectedRecap.period_end) }}
                                    </template>
                                </p>
                            </div>

                            <div class="rounded-xl border border-outline-variant bg-surface p-4">
                                <p class="text-xs text-on-surface-variant">
                                    Admin Pembuat
                                </p>

                                <p class="font-medium text-on-surface">
                                    {{ selectedRecap.user?.name ?? 'Tidak diketahui' }}
                                </p>
                            </div>

                            <div class="rounded-xl border border-outline-variant bg-surface p-4">
                                <p class="text-xs text-on-surface-variant">
                                    Waktu Rekap Dibuat
                                </p>

                                <p class="font-medium text-on-surface">
                                    {{ formatLongDateTime(selectedRecap.exported_at) }}
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- DIVISION LIST HEADER -->
                    <section class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span
                                class="material-symbols-outlined text-2xl
                                       text-on-surface-variant"
                            >
                                layers
                            </span>

                            <h3 class="text-xs font-semibold tracking-wide">
                                DAFTAR DIVISI & LAPORAN
                            </h3>
                        </div>

                        <p class="text-xs text-on-surface-variant">
                            {{ recapDivisions.length }} Divisi
                            • {{ totalReports }} Total Laporan
                        </p>
                    </section>

                    <!-- DIVISION CARDS -->
                    <div
                        v-if="recapDivisions.length"
                        class="flex flex-col gap-6"
                    >
                        <section
                            v-for="recapDivision in recapDivisions"
                            :key="recapDivision.id"
                            class="overflow-hidden rounded-3xl
                                   border border-outline-variant
                                   bg-surface-container-low"
                        >

                            <!-- DIVISION HEADER -->
                            <div
                                class="flex flex-wrap items-center
                                       justify-between gap-3 border-b
                                       border-outline-variant px-4 py-4"
                            >
                                <h4 class="text-sm font-semibold uppercase">
                                    DIVISI:
                                    {{ recapDivision.division?.name ?? 'Tidak diketahui' }}
                                </h4>

                                <span
                                    class="rounded-full border
                                           border-outline-variant
                                           bg-indigo-100 px-3 py-1.5
                                           text-xs text-indigo-900"
                                >
                                    Jumlah Laporan:
                                    {{ recapDivision.recap_reports?.length ?? 0 }}
                                </span>
                            </div>

                            <!-- REPORT LIST -->
                            <div class="flex flex-col gap-3 px-4 py-4">

                                <div
                                    v-for="(recapReport, index) in recapDivision.recap_reports ?? []"
                                    :key="recapReport.id"
                                    class="flex items-start gap-3 text-sm"
                                >
                                    <span
                                        class="flex h-5 w-5 shrink-0
                                               items-center justify-center
                                               rounded-full bg-blue-600
                                               text-[11px] font-medium text-white"
                                    >
                                        {{ index + 1 }}
                                    </span>

                                    <p class="text-on-surface">
                                        {{ recapReport.report?.title || 'Tanpa judul' }}
                                    </p>
                                </div>

                                <p
                                    v-if="!recapDivision.recap_reports?.length"
                                    class="text-sm text-on-surface-variant"
                                >
                                    Tidak ada detail laporan.
                                </p>
                            </div>

                            <!-- EXCEL DOWNLOAD -->
                            <div
                                class="flex flex-wrap items-center
                                       justify-between gap-3 border-t
                                       border-outline-variant px-4 py-3"
                            >
                                <div class="flex items-center gap-2">
                                    <span
                                        class="material-symbols-outlined
                                               rounded-md bg-indigo-100
                                               p-1 text-lg text-indigo-900"
                                    >
                                        description
                                    </span>

                                    <span class="text-xs font-semibold">
                                        File Excel tersimpan
                                    </span>
                                </div>

                                <AppDynamicButton
                                    label="Export"
                                    icon="upload"
                                    size="sm"
                                    :disabled="downloadingId !== null"
                                    @click="downloadExcel(recapDivision)"
                                />
                            </div>
                        </section>
                    </div>

                    <!-- EMPTY DIVISIONS -->
                    <div
                        v-else
                        class="rounded-xl border border-outline-variant
                               p-8 text-center text-sm text-on-surface-variant"
                    >
                        Tidak ada data divisi dalam rekap ini.
                    </div>

                </div>
            </div>
        </AppModal>
    </div>
</template>