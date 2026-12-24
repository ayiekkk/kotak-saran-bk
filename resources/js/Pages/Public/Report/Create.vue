
<script setup>
import { onMounted, reactive, ref } from 'vue';
import axios from 'axios';
import api from '@/lib/axios';
import { router } from '@inertiajs/vue3';

// ==========================================
// CONFIGURATION
// ==========================================

// Letakkan logo sekolah di public/images/logo-sekolah.png
const logoUrl = '/images/logo-sekolah.png';

// ==========================================
// STATE
// ==========================================

const currentStep = ref(1);
const direction = ref('forward');

const form = reactive({
    title: '',
    description: '',
    division_id: '',
});

const divisions = ref([]);

const isLoadingDivisions = ref(false);
const isSubmitting = ref(false);

const divisionError = ref('');
const errorMessage = ref('');
const validationErrors = ref({});

const logoError = ref(false);

// ==========================================
// FETCH DIVISIONS
// ==========================================

const fetchDivisions = async () => {
    isLoadingDivisions.value = true;
    divisionError.value = '';

    try {
        const response = await api.get('/divisions');

        divisions.value = response.data.data ?? response.data;
    } catch (error) {
        divisionError.value = 'Gagal memuat daftar divisi.';
        console.error(error);
    } finally {
        isLoadingDivisions.value = false;
    }
};

onMounted(() => {
    fetchDivisions();
});

// ==========================================
// STEP NAVIGATION
// ==========================================

const goToStep = (step) => {
    direction.value = step > currentStep.value
        ? 'forward'
        : 'backward';

    currentStep.value = step;
    errorMessage.value = '';
};

const startReport = () => {
    goToStep(2);
};

const backToIntroduction = () => {
    goToStep(1);
};

// ==========================================
// FORM VALIDATION
// ==========================================

const validateForm = () => {
    validationErrors.value = {};
    errorMessage.value = '';

    if (!form.description.trim()) {
        validationErrors.value.description = [
            'Isi aspirasi wajib diisi.',
        ];
    }

    if (form.title.length > 100) {
        validationErrors.value.title = [
            'Judul maksimal 100 karakter.',
        ];
    }

    if (Object.keys(validationErrors.value).length > 0) {
        errorMessage.value = 'Periksa kembali formulir kamu.';
        return false;
    }

    return true;
};

// ==========================================
// SUBMIT REPORT
// ==========================================

const submitReport = async () => {
    if (isSubmitting.value) return;

    if (!validateForm()) return;

    isSubmitting.value = true;
    errorMessage.value = '';

    try {
        // Ambil CSRF cookie sebelum mengirim laporan.
        await axios.get('/sanctum/csrf-cookie', {
            withCredentials: true,
        });

        await api.post('/reports', {
            title: form.title.trim() || null,
            description: form.description.trim(),
            division_id: form.division_id || null,
        });

        // Hanya pindah ke tahap sukses jika server berhasil.
        goToStep(3);

    } catch (error) {
        if (error.response?.status === 422) {
            validationErrors.value =
                error.response.data.errors ?? {};

            errorMessage.value =
                'Data yang kamu masukkan belum sesuai.';
        } else {
            errorMessage.value =
                error.response?.data?.message ??
                'Gagal mengirim aspirasi. Silakan coba lagi.';
        }

        console.error(error);
    } finally {
        isSubmitting.value = false;
    }
};

// ==========================================
// RESET FORM
// ==========================================

const resetForm = () => {
    form.title = '';
    form.description = '';
    form.division_id = '';

    validationErrors.value = {};
    errorMessage.value = '';

    goToStep(2);
};

const backToHome = () => {
    router.visit('/');
};

// ==========================================
// HELPERS
// ==========================================

const inputClass = (hasError = false) => [
    'w-full rounded-xl border bg-white px-4 py-3.5',
    'text-sm text-slate-800 outline-none transition',
    'placeholder:text-slate-400',
    'focus:border-[#29377F] focus:ring-2 focus:ring-[#29377F]/10',
    hasError
        ? 'border-red-400'
        : 'border-slate-200',
].join(' ');
</script>

<template>
    <main
        class="relative flex min-h-screen items-center justify-center
               overflow-hidden bg-[#29377F] px-3 py-5
               sm:px-6 sm:py-8"
    >
        <!-- DECORATIVE BACKGROUND -->
        <div
            class="pointer-events-none absolute -right-32 -top-40
                   h-96 w-96 rounded-full bg-white/10"
        />

        <div
            class="pointer-events-none absolute -bottom-48 -left-40
                   h-[450px] w-[450px] rounded-full bg-white/10"
        />

        <!-- MAIN CARD -->
        <div
            class="relative z-10 flex min-h-[650px] w-full max-w-md
                   flex-col overflow-hidden rounded-[28px]
                   bg-[#FCFBFF] shadow-2xl
                   sm:min-h-[700px]"
        >
            <!-- TOP DECORATION -->
            <div
                class="pointer-events-none absolute -right-20 -top-28
                       h-64 w-64 rounded-full bg-[#29377F]"
            />

            <div
                class="pointer-events-none absolute -left-24 -bottom-28
                       h-64 w-64 rounded-full bg-[#29377F]"
            />

            <!-- CONTENT -->
            <div class="relative z-10 flex flex-1 flex-col">

                <!-- ================================= -->
                <!-- STEP 1: INTRODUCTION -->
                <!-- ================================= -->

                <Transition
                    name="slide"
                    mode="out-in"
                >
                    <section
                        v-if="currentStep === 1"
                        key="introduction"
                        class="flex flex-1 flex-col px-6 py-8 sm:px-8"
                    >
                        <!-- SCHOOL LOGO -->
                        <div class="mb-6 flex justify-center">
                            <img
                                v-if="!logoError"
                                :src="logoUrl"
                                alt="Logo sekolah"
                                class="h-24 w-24 object-contain"
                                @error="logoError = true"
                            />

                            <div
                                v-else
                                class="flex h-24 w-24 items-center
                                       justify-center rounded-full
                                       bg-[#29377F] text-white"
                            >
                                <span class="material-symbols-outlined text-5xl">
                                    school
                                </span>
                            </div>
                        </div>

                        <!-- INTRODUCTION HEADER -->
                        <div class="mb-7 text-center">
                            <h1
                                class="text-2xl font-bold tracking-tight
                                       text-slate-900 sm:text-3xl"
                            >
                                Cara Menyampaikan Aspirasi
                            </h1>

                            <p class="mt-3 text-sm leading-relaxed text-slate-500">
                                Cukup tiga langkah singkat untuk
                                menyalurkan ide dan masukanmu.
                            </p>
                        </div>

                        <!-- INSTRUCTION CARDS -->
                        <div class="flex flex-1 flex-col gap-4">

                            <div
                                class="flex gap-4 rounded-2xl
                                       bg-[#F0EFF8] p-4"
                            >
                                <div
                                    class="flex h-8 w-8 shrink-0
                                           items-center justify-center
                                           rounded-full bg-[#29377F]
                                           text-xs font-semibold text-white"
                                >
                                    1
                                </div>

                                <div>
                                    <h3 class="text-sm font-semibold text-slate-800">
                                        Pilih Kategori Aspirasi
                                    </h3>

                                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                        Tentukan divisi yang paling sesuai
                                        dengan aspirasi kamu.
                                    </p>
                                </div>
                            </div>

                            <div
                                class="flex gap-4 rounded-2xl
                                       bg-[#F0EFF8] p-4"
                            >
                                <div
                                    class="flex h-8 w-8 shrink-0
                                           items-center justify-center
                                           rounded-full bg-[#29377F]
                                           text-xs font-semibold text-white"
                                >
                                    2
                                </div>

                                <div>
                                    <h3 class="text-sm font-semibold text-slate-800">
                                        Tulis Aspirasi dengan Jelas
                                    </h3>

                                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                        Sampaikan gagasan atau masukan
                                        secara spesifik dan mudah dipahami.
                                    </p>
                                </div>
                            </div>

                            <div
                                class="flex gap-4 rounded-2xl
                                       bg-[#F0EFF8] p-4"
                            >
                                <div
                                    class="flex h-8 w-8 shrink-0
                                           items-center justify-center
                                           rounded-full bg-[#29377F]
                                           text-xs font-semibold text-white"
                                >
                                    3
                                </div>

                                <div>
                                    <h3 class="text-sm font-semibold text-slate-800">
                                        Kirim Aspirasi
                                    </h3>

                                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                        Periksa kembali isianmu, kemudian
                                        kirim aspirasi kepada pihak sekolah.
                                    </p>
                                </div>
                            </div>

                        </div>

                        <!-- START BUTTON -->
                        <div class="mt-7">
                            <button
                                type="button"
                                class="flex w-full items-center
                                       justify-center gap-2 rounded-xl
                                       bg-[#29377F] px-5 py-4
                                       text-sm font-semibold text-white
                                       shadow-lg shadow-[#29377F]/20
                                       transition hover:bg-[#1F2B68]
                                       active:scale-[0.98]"
                                @click="startReport"
                            >
                                Mulai Aspirasi

                                <span class="material-symbols-outlined text-lg">
                                    arrow_forward
                                </span>
                            </button>

                            <p class="mt-4 text-center text-[10px] text-slate-400">
                                Aspirasi dapat dikirim secara anonim.
                            </p>
                        </div>
                    </section>

                    <!-- ================================= -->
                    <!-- STEP 2: REPORT FORM -->
                    <!-- ================================= -->

                    <section
                        v-else-if="currentStep === 2"
                        key="form"
                        class="flex flex-1 flex-col px-6 py-8 sm:px-8"
                    >
                        <!-- LOGO -->
                        <div class="mb-4 flex justify-center">
                            <img
                                v-if="!logoError"
                                :src="logoUrl"
                                alt="Logo sekolah"
                                class="h-20 w-20 object-contain"
                                @error="logoError = true"
                            />

                            <div
                                v-else
                                class="flex h-20 w-20 items-center
                                       justify-center rounded-full
                                       bg-[#29377F] text-white"
                            >
                                <span class="material-symbols-outlined text-4xl">
                                    school
                                </span>
                            </div>
                        </div>

                        <!-- FORM HEADER -->
                        <div class="mb-6 text-center">
                            <h1 class="text-2xl font-bold text-slate-900">
                                Suaramu Berarti di Sini.
                            </h1>

                            <p class="mt-2 text-xs leading-relaxed text-slate-500">
                                Sampaikan ide, saran, dan aspirasimu
                                seputar lingkungan, fasilitas, maupun
                                kegiatan sekolah secara terbuka dan konstruktif.
                            </p>
                        </div>

                        <!-- PROGRESS -->
                        <div class="mb-6 flex items-center gap-2">
                            <div class="h-1.5 flex-1 rounded-full bg-[#29377F]" />
                            <div class="h-1.5 flex-1 rounded-full bg-[#29377F]" />
                            <div class="h-1.5 flex-1 rounded-full bg-slate-200" />
                        </div>

                        <!-- ERROR MESSAGE -->
                        <div
                            v-if="errorMessage"
                            class="mb-4 rounded-xl border border-red-200
                                   bg-red-50 p-3 text-xs text-red-600"
                            role="alert"
                        >
                            {{ errorMessage }}
                        </div>

                        <!-- FORM -->
                        <form
                            class="flex flex-1 flex-col gap-5"
                            @submit.prevent="submitReport"
                        >

                            <!-- TITLE -->
                            <div>
                                <label
                                    for="report-title"
                                    class="mb-2 block text-xs font-semibold
                                           text-slate-700"
                                >
                                    Judul (Opsional)
                                </label>

                                <input
                                    id="report-title"
                                    v-model="form.title"
                                    type="text"
                                    maxlength="100"
                                    :disabled="isSubmitting"
                                    placeholder="Judul Singkat Aspirasi"
                                    :class="inputClass(!!validationErrors.title)"
                                />

                                <p
                                    v-if="validationErrors.title"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ validationErrors.title[0] }}
                                </p>
                            </div>

                            <!-- DIVISION -->
                            <div>
                                <label
                                    for="report-division"
                                    class="mb-2 block text-xs font-semibold
                                           text-slate-700"
                                >
                                    Kategori
                                </label>

                                <select
                                    id="report-division"
                                    v-model="form.division_id"
                                    :disabled="isLoadingDivisions || isSubmitting"
                                    :class="inputClass(!!validationErrors.division_id)"
                                >
                                    <option value="">
                                        Pilih divisi yang paling sesuai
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
                                    v-if="isLoadingDivisions"
                                    class="mt-1 text-xs text-slate-400"
                                >
                                    Memuat daftar divisi...
                                </p>

                                <p
                                    v-if="divisionError"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ divisionError }}
                                </p>

                                <p
                                    v-if="validationErrors.division_id"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ validationErrors.division_id[0] }}
                                </p>
                            </div>

                            <!-- DESCRIPTION -->
                            <div class="flex flex-1 flex-col">
                                <label
                                    for="report-description"
                                    class="mb-2 block text-xs font-semibold
                                           text-slate-700"
                                >
                                    Deskripsi
                                </label>

                                <textarea
                                    id="report-description"
                                    v-model="form.description"
                                    rows="6"
                                    :disabled="isSubmitting"
                                    placeholder="Isi Aspirasi atau Saran"
                                    :class="inputClass(!!validationErrors.description)"
                                    class="min-h-36 flex-1 resize-y"
                                />

                                <p
                                    v-if="validationErrors.description"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ validationErrors.description[0] }}
                                </p>

                                <p class="mt-2 text-[10px] leading-relaxed text-slate-400">
                                    Maksimal 2500 karakter. Jangan memasukkan
                                    informasi pribadi yang sensitif.
                                </p>
                            </div>

                            <!-- BUTTONS -->
                            <div class="mt-2 flex gap-3">
                                <button
                                    type="button"
                                    :disabled="isSubmitting"
                                    class="flex-1 rounded-xl border
                                           border-slate-200 px-4 py-3.5
                                           text-xs font-semibold text-slate-600
                                           transition hover:bg-slate-100
                                           disabled:opacity-50"
                                    @click="backToIntroduction"
                                >
                                    Kembali
                                </button>

                                <button
                                    type="submit"
                                    :disabled="isSubmitting"
                                    class="flex-[1.5] rounded-xl bg-[#29377F]
                                           px-4 py-3.5 text-xs font-semibold
                                           text-white shadow-lg
                                           shadow-[#29377F]/20
                                           transition hover:bg-[#1F2B68]
                                           active:scale-[0.98]
                                           disabled:cursor-not-allowed
                                           disabled:opacity-60"
                                >
                                    {{
                                        isSubmitting
                                            ? 'Mengirim...'
                                            : 'Kirim Aspirasi'
                                    }}
                                </button>
                            </div>

                        </form>

                        <p class="mt-5 text-center text-[10px] text-slate-400">
                            Aspirasi kamu akan diproses oleh pihak terkait.
                        </p>
                    </section>

                    <!-- ================================= -->
                    <!-- STEP 3: SUCCESS -->
                    <!-- ================================= -->

                    <section
                        v-else
                        key="success"
                        class="flex flex-1 flex-col items-center
                               justify-center px-6 py-10 text-center sm:px-8"
                    >
                        <!-- LOGO -->
                        <div class="mb-8">
                            <img
                                v-if="!logoError"
                                :src="logoUrl"
                                alt="Logo sekolah"
                                class="h-28 w-28 object-contain"
                                @error="logoError = true"
                            />

                            <div
                                v-else
                                class="flex h-28 w-28 items-center
                                       justify-center rounded-full
                                       bg-[#29377F] text-white"
                            >
                                <span class="material-symbols-outlined text-6xl">
                                    school
                                </span>
                            </div>
                        </div>

                        <!-- SUCCESS ICON -->
                        <div
                            class="mb-6 flex h-20 w-20 items-center
                                   justify-center rounded-full bg-green-100"
                        >
                            <span class="material-symbols-outlined text-5xl text-green-600">
                                check_circle
                            </span>
                        </div>

                        <!-- SUCCESS TEXT -->
                        <h1 class="text-2xl font-bold text-slate-900">
                            Terima Kasih Atas Partisipasi Anda
                        </h1>

                        <p class="mt-4 max-w-xs text-sm leading-relaxed text-slate-500">
                            Aspirasi dan saran telah berhasil dikirimkan
                            serta akan menjadi bahan evaluasi dan
                            pertimbangan lebih lanjut.
                        </p>

                        <!-- ACTION BUTTONS -->
                        <div class="mt-9 flex w-full flex-col gap-3">
                            <button
                                type="button"
                                class="w-full rounded-xl bg-[#29377F]
                                       px-5 py-4 text-sm font-semibold
                                       text-white transition
                                       hover:bg-[#1F2B68]
                                       active:scale-[0.98]"
                                @click="resetForm"
                            >
                                Kirim Aspirasi Lain
                            </button>

                            <button
                                type="button"
                                class="w-full rounded-xl border
                                       border-[#29377F] px-5 py-4
                                       text-sm font-semibold text-[#29377F]
                                       transition hover:bg-[#29377F]/5"
                                @click="backToHome"
                            >
                                Kembali ke Beranda
                            </button>
                        </div>

                        <p class="mt-8 text-[10px] text-slate-400">
                            Terima kasih telah berkontribusi untuk sekolah.
                        </p>
                    </section>
                </Transition>
            </div>
        </div>
    </main>
</template>

<style scoped>
.slide-enter-active,
.slide-leave-active {
    transition:
        opacity 0.22s ease,
        transform 0.22s ease;
}

.slide-enter-from {
    opacity: 0;
    transform: translateX(24px);
}

.slide-leave-to {
    opacity: 0;
    transform: translateX(-24px);
}

/* Hormati preferensi pengguna yang mengurangi animasi. */
@media (prefers-reduced-motion: reduce) {
    .slide-enter-active,
    .slide-leave-active {
        transition: none;
    }
}
</style>
