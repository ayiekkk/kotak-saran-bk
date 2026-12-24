<script setup>
import { ref, computed, onMounted } from 'vue';

import AdminLayout from '@/Layouts/AdminLayout.vue';
import api from '@/lib/axios';

defineOptions({
    layout: AdminLayout,
});

// ==========================================
// STATE
// ==========================================

const isLoading = ref(false);
const errorMessage = ref('');

const selectedPeriod = ref('30');
const showCustomFilter = ref(false);

const startDate = ref('');
const endDate = ref('');

const summary = ref({
    pending: 0,
    accepted: 0,
    archived: 0,
    recap: 0,
});

const reportStats = ref([]);
const divisionStats = ref([]);
const recentActivities = ref([]);

// ==========================================
// CHART CONFIGURATION
// ==========================================

const statusColors = {
    pending: '#FACC15',
    accepted: '#147A5A',
    archived: '#477BEA',
};

const divisionColors = [
    '#385D91',
    '#4D8FE0',
    '#91CC70',
    '#F8E98A',
    '#A78BFA',
    '#E58B9B',
];

// ==========================================
// COMPUTED
// ==========================================

const maxReportTotal = computed(() => {
    return Math.max(
        1,
        ...reportStats.value.map(item => item.total)
    );
});

const divisionChart = computed(() => {
    const total = divisionStats.value.reduce(
        (sum, item) => sum + item.total,
        0
    );

    if (total === 0) {
        return '#E5E7EB';
    }

    let currentPercentage = 0;

    const segments = divisionStats.value.map((item, index) => {
        const percentage = (item.total / total) * 100;

        const start = currentPercentage;
        const end = currentPercentage + percentage;

        currentPercentage = end;

        const color = divisionColors[index % divisionColors.length];

        return `${color} ${start}% ${end}%`;
    });

    return `conic-gradient(${segments.join(', ')})`;
});

// ==========================================
// FETCH DASHBOARD
// ==========================================

const fetchDashboard = async () => {
    isLoading.value = true;
    errorMessage.value = '';

    try {
        const params = {
            period: selectedPeriod.value,
        };

        if (selectedPeriod.value === 'custom') {
            if (!startDate.value || !endDate.value) {
                errorMessage.value = 'Pilih tanggal awal dan akhir.';
                return;
            }

            if (startDate.value > endDate.value) {
                errorMessage.value = 'Tanggal awal tidak boleh melebihi tanggal akhir.';
                return;
            }

            params.start_date = startDate.value;
            params.end_date = endDate.value;
        }

        const response = await api.get('/dashboard', {
            params,
        });

        const data = response.data.data;

        summary.value = data.summary ?? summary.value;
        reportStats.value = data.report_stats ?? [];
        divisionStats.value = data.division_stats ?? [];
        recentActivities.value = data.recent_activities ?? [];

    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil data dashboard.';
    } finally {
        isLoading.value = false;
    }
};

// ==========================================
// PERIOD FILTER
// ==========================================

const selectPeriod = async (period) => {
    selectedPeriod.value = period;
    showCustomFilter.value = period === 'custom';

    if (period === '30') {
        await fetchDashboard();
    }
};

const applyCustomFilter = async () => {
    await fetchDashboard();

    if (!errorMessage.value) {
        showCustomFilter.value = false;
    }
};

// ==========================================
// CHART HELPERS
// ==========================================

const barHeight = (total) => {
    return Math.max(
        4,
        (total / maxReportTotal.value) * 100
    );
};

const getDivisionColor = (index) => {
    return divisionColors[index % divisionColors.length];
};

// ==========================================
// ACTIVITY HELPERS
// ==========================================

const formatRelativeTime = (value) => {
    if (!value) return '-';

    const date = new Date(value);
    const now = new Date();

    const difference = Math.max(
        0,
        now.getTime() - date.getTime()
    );

    const minutes = Math.floor(difference / 60000);
    const hours = Math.floor(difference / 3600000);
    const days = Math.floor(difference / 86400000);

    if (minutes < 1) return 'Baru saja';
    if (minutes < 60) return `${minutes} menit yang lalu`;
    if (hours < 24) return `${hours} jam yang lalu`;
    if (days < 30) return `${days} hari yang lalu`;

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
};

// ==========================================
// INITIALIZATION
// ==========================================

onMounted(() => {
    fetchDashboard();
});
</script>

<template>
    <div class="flex flex-col gap-5">

        <!-- PAGE HEADER -->
        <div>
            <h1 class="text-2xl font-semibold text-on-surface">
                Dashboard
            </h1>

            <p class="mt-1 text-sm text-on-surface-variant">
                Ringkasan laporan dan aktivitas sistem.
            </p>
        </div>

        <!-- ERROR -->
        <div
            v-if="errorMessage"
            class="rounded-lg border border-red-200
                   bg-red-50 p-3 text-sm text-red-600"
        >
            {{ errorMessage }}
        </div>

        <!-- SUMMARY CARDS -->
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">

            <div
                class="rounded-2xl bg-[#DCE5FF] p-4"
            >
                <p class="text-[10px] font-medium uppercase text-slate-600">
                    Pending
                </p>

                <p class="mt-1 text-2xl font-semibold text-slate-900">
                    {{ summary.pending }}
                </p>
            </div>

            <div
                class="rounded-2xl bg-[#DCE5FF] p-4"
            >
                <p class="text-[10px] font-medium uppercase text-slate-600">
                    Accepted
                </p>

                <p class="mt-1 text-2xl font-semibold text-slate-900">
                    {{ summary.accepted }}
                </p>
            </div>

            <div
                class="rounded-2xl bg-[#DCE5FF] p-4"
            >
                <p class="text-[10px] font-medium uppercase text-slate-600">
                    Archived
                </p>

                <p class="mt-1 text-2xl font-semibold text-slate-900">
                    {{ summary.archived }}
                </p>
            </div>

            <div
                class="rounded-2xl bg-[#DCE5FF] p-4"
            >
                <p class="text-[10px] font-medium uppercase text-slate-600">
                    Rekap
                </p>

                <p class="mt-1 text-2xl font-semibold text-slate-900">
                    {{ summary.recap }}
                </p>
            </div>

        </section>

        <!-- DASHBOARD CONTENT -->
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-5">

            <!-- LEFT COLUMN -->
            <div class="flex min-w-0 flex-col gap-5 lg:col-span-3">

                <!-- REPORT SUMMARY CHART -->
                <div
                    class="rounded-2xl border border-outline-variant
                           bg-surface p-5 shadow-sm"
                >

                    <!-- CHART HEADER -->
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-lg">
                                bar_chart
                            </span>

                            <h2 class="text-sm font-semibold">
                                Ringkasan Laporan
                            </h2>
                        </div>

                        <!-- PERIOD FILTER -->
                        <div
                            class="flex rounded-full border border-outline-variant
                                   bg-surface p-0.5"
                        >
                            <button
                                type="button"
                                class="rounded-full px-3 py-1.5 text-[10px]
                                       transition"
                                :class="
                                    selectedPeriod === '30'
                                        ? 'bg-blue-600 text-white'
                                        : 'text-on-surface-variant'
                                "
                                @click="selectPeriod('30')"
                            >
                                30 Hari
                            </button>

                            <button
                                type="button"
                                class="rounded-full px-3 py-1.5 text-[10px]
                                       transition"
                                :class="
                                    selectedPeriod === 'custom'
                                        ? 'bg-blue-600 text-white'
                                        : 'text-on-surface-variant'
                                "
                                @click="selectPeriod('custom')"
                            >
                                Custom
                            </button>
                        </div>
                    </div>

                    <!-- CUSTOM DATE FILTER -->
                    <div
                        v-if="showCustomFilter"
                        class="mt-4 flex flex-wrap items-end gap-3
                               rounded-xl bg-surface-container p-3"
                    >
                        <div class="flex-1">
                            <label class="mb-1 block text-xs">
                                Dari tanggal
                            </label>

                            <input
                                v-model="startDate"
                                type="date"
                                class="w-full rounded-md border border-outline-variant
                                       bg-surface px-2 py-2 text-xs"
                            />
                        </div>

                        <div class="flex-1">
                            <label class="mb-1 block text-xs">
                                Sampai tanggal
                            </label>

                            <input
                                v-model="endDate"
                                type="date"
                                :min="startDate || undefined"
                                class="w-full rounded-md border border-outline-variant
                                       bg-surface px-2 py-2 text-xs"
                            />
                        </div>

                        <button
                            type="button"
                            class="rounded-md bg-blue-600 px-4 py-2
                                   text-xs font-medium text-white"
                            :disabled="isLoading"
                            @click="applyCustomFilter"
                        >
                            Terapkan
                        </button>
                    </div>

                    <!-- BAR CHART -->
                    <div class="mt-6">

                        <div
                            v-if="isLoading"
                            class="flex h-36 items-center justify-center
                                   text-xs text-on-surface-variant"
                        >
                            Memuat grafik...
                        </div>

                        <div
                            v-else-if="reportStats.every(item => item.total === 0)"
                            class="flex h-36 items-center justify-center
                                   text-xs text-on-surface-variant"
                        >
                            Belum ada laporan pada periode ini.
                        </div>

                        <div
                            v-else
                            class="flex h-40 items-end justify-around gap-5
                                   border-b border-outline-variant px-5"
                        >
                            <div
                                v-for="item in reportStats"
                                :key="item.status"
                                class="flex h-full flex-1 flex-col items-center
                                       justify-end gap-2"
                            >
                                <span class="text-xs font-medium">
                                    {{ item.total }}
                                </span>

                                <div
                                    class="w-full max-w-20 rounded-t-sm transition-all"
                                    :style="{
                                        height: `${barHeight(item.total)}%`,
                                        backgroundColor: statusColors[item.status]
                                    }"
                                />
                            </div>
                        </div>

                        <!-- LEGEND -->
                        <div class="mt-4 flex flex-wrap justify-center gap-5">
                            <div
                                v-for="item in reportStats"
                                :key="item.status"
                                class="flex items-center gap-2"
                            >
                                <span
                                    class="h-3 w-3 rounded-full"
                                    :style="{
                                        backgroundColor: statusColors[item.status]
                                    }"
                                />

                                <span class="text-xs text-on-surface-variant">
                                    {{ item.label }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RECENT ACTIVITIES -->
                <!-- RECENT ACTIVITIES -->
<div
    class="flex h-[280px] flex-col overflow-hidden rounded-2xl
           border border-outline-variant bg-surface shadow-sm"
>
    <!-- HEADER -->
    <div
        class="flex shrink-0 items-center gap-3 border-b
               border-outline-variant px-5 py-4"
    >
        <span class="material-symbols-outlined text-lg">
            history
        </span>

        <h2 class="text-sm font-medium">
            Aktivitas Terbaru
        </h2>
    </div>

    <!-- CONTENT -->
    <div class="min-h-0 flex-1 overflow-y-auto">

        <!-- LOADING -->
        <div
            v-if="isLoading"
            class="flex h-full items-center justify-center
                   text-xs text-on-surface-variant"
        >
            Memuat aktivitas...
        </div>

        <!-- EMPTY -->
        <div
            v-else-if="recentActivities.length === 0"
            class="flex h-full items-center justify-center
                   text-xs text-on-surface-variant"
        >
            Belum ada aktivitas.
        </div>

        <!-- ACTIVITY LIST -->
        <div v-else class="divide-y divide-outline-variant">

            <div
                v-for="activity in recentActivities"
                :key="`${activity.type}-${activity.id}`"
                class="flex items-center gap-3 px-5 py-3"
            >
                <!-- ICON -->
                <div
                    class="flex h-10 w-10 shrink-0 items-center
                           justify-center rounded-full"
                    :class="
                        activity.type === 'recap'
                            ? 'bg-blue-100 text-blue-700'
                            : 'bg-indigo-100 text-indigo-700'
                    "
                >
                    <span class="material-symbols-outlined text-xl">
                        {{
                            activity.type === 'recap'
                                ? 'library_books'
                                : 'description'
                        }}
                    </span>
                </div>

                <!-- DESCRIPTION -->
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-medium text-on-surface">
                        {{ activity.title }}
                    </p>

                    <p class="truncate text-[11px] text-on-surface-variant">
                        {{ activity.description }}
                    </p>
                </div>

                <!-- TIME -->
                <span
                    class="shrink-0 text-[10px]
                           text-on-surface-variant"
                >
                    {{ formatRelativeTime(activity.created_at) }}
                </span>

                <span
                    class="material-symbols-outlined
                           text-lg text-on-surface-variant"
                >
                    chevron_right
                </span>
            </div>

        </div>
    </div>
</div>

            </div>

            <!-- RIGHT COLUMN -->
            <div
                class="rounded-2xl border border-outline-variant
                       bg-surface p-5 shadow-sm lg:col-span-2"
            >

                <!-- DIVISION HEADER -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-semibold">
                        Statistik Divisi
                    </h2>

                    <div
                        class="flex rounded-full border border-outline-variant
                               bg-surface p-0.5"
                    >
                        <button
                            type="button"
                            class="rounded-full px-3 py-1.5 text-[10px]
                                   transition"
                            :class="
                                selectedPeriod === '30'
                                    ? 'bg-blue-600 text-white'
                                    : 'text-on-surface-variant'
                            "
                            @click="selectPeriod('30')"
                        >
                            30 Hari
                        </button>

                        <button
                            type="button"
                            class="rounded-full px-3 py-1.5 text-[10px]
                                   transition"
                            :class="
                                selectedPeriod === 'custom'
                                    ? 'bg-blue-600 text-white'
                                    : 'text-on-surface-variant'
                            "
                            @click="selectPeriod('custom')"
                        >
                            Custom
                        </button>
                    </div>
                </div>

                <!-- PIE CHART -->
                <div class="flex justify-center py-8">

                    <div
                        v-if="isLoading"
                        class="flex h-48 w-48 items-center justify-center
                               text-xs text-on-surface-variant"
                    >
                        Memuat grafik...
                    </div>

                    <div
                        v-else
                        class="h-48 w-48 rounded-full"
                        :style="{ background: divisionChart }"
                    />
                </div>

                <!-- DIVISION LEGEND -->
                <div class="flex flex-col gap-4">

                    <div
                        v-if="!isLoading && divisionStats.length === 0"
                        class="text-center text-xs text-on-surface-variant"
                    >
                        Belum ada data statistik divisi.
                    </div>

                    <div
                        v-for="(division, index) in divisionStats"
                        :key="division.id"
                        class="flex items-center gap-3"
                    >
                        <span
                            class="h-4 w-4 shrink-0 rounded-full"
                            :style="{
                                backgroundColor: getDivisionColor(index)
                            }"
                        />

                        <span class="min-w-0 flex-1 text-xs text-on-surface">
                            {{ division.name }}
                        </span>

                        <span class="text-[10px] text-on-surface-variant">
                            {{ division.percentage }}%
                        </span>
                    </div>

                </div>
            </div>

        </section>

    </div>
</template>