<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { router } from '@inertiajs/vue3';
import api from '@/lib/axios';

// ==========================================
// STATE
// ==========================================

const showProfile = ref(false);
const isLoading = ref(false);
const isLoggingOut = ref(false);

const user = ref({
    name: 'Administrator',
    role: 'Administrator BK',
});

// ==========================================
// FETCH AUTHENTICATED USER
// ==========================================

const fetchUser = async () => {
    isLoading.value = true;

    try {
        const response = await api.get('/me');

        user.value = {
            ...user.value,
            ...response.data.user,
        };
    } catch (error) {
        console.error('Gagal mengambil data admin:', error);
    } finally {
        isLoading.value = false;
    }
};

// ==========================================
// PROFILE POPUP
// ==========================================

const toggleProfile = () => {
    showProfile.value = !showProfile.value;
};

const closeProfile = () => {
    showProfile.value = false;
};

// ==========================================
// LOGOUT
// ==========================================

const logout = async () => {
    if (isLoggingOut.value) return;

    isLoggingOut.value = true;

    try {
        await api.post('/logout');
    } catch (error) {
        console.error('Logout gagal:', error);
    } finally {
        // Kembali ke halaman login.
        router.visit('/panel-admin-akses');
    }
};

// ==========================================
// INITIALIZATION
// ==========================================

const handleOutsideClick = (event) => {
    if (!event.target.closest('[data-profile-container]')) {
        closeProfile();
    }
};

onMounted(() => {
    fetchUser();

    document.addEventListener('click', handleOutsideClick);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleOutsideClick);
});
</script>

<template>
    <header
        class="relative z-30 flex h-16 items-center justify-end
               border-b border-outline-variant bg-surface px-6"
    >
        <div
            data-profile-container
            class="relative"
        >

            <!-- HEADER ACCOUNT -->
            <button
                type="button"
                class="flex items-center gap-3 rounded-lg p-2
                       text-left transition hover:bg-surface-container"
                :aria-expanded="showProfile"
                @click="toggleProfile"
            >
                <!-- AVATAR -->
                <div
                    class="flex h-9 w-9 shrink-0 items-center
                           justify-center rounded-full bg-[#29377F]
                           text-white"
                >
                    <span class="material-symbols-outlined text-2xl">
                        person
                    </span>
                </div>

                <!-- IDENTITY -->
                <div class="hidden flex-col sm:flex">
                    <span class="text-xs font-semibold text-on-surface">
                        {{ user.name }}
                    </span>

                    <span class="text-[10px] text-on-surface-variant">
                        {{ user.role || 'Administrator BK' }}
                    </span>
                </div>
            </button>

            <!-- PROFILE POPUP -->
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="translate-y-2 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="translate-y-0 opacity-100"
                leave-to-class="translate-y-2 opacity-0"
            >
                <div
                    v-if="showProfile"
                    class="absolute right-0 top-full mt-3 w-64
                           rounded-2xl border border-outline-variant
                           bg-surface p-3 shadow-xl"
                >

                    <!-- CLOSE BUTTON -->
                    <div class="flex justify-end">
                        <button
                            type="button"
                            class="flex h-7 w-7 items-center justify-center
                                   rounded-full text-on-surface-variant
                                   transition hover:bg-surface-container"
                            aria-label="Tutup profil"
                            @click="closeProfile"
                        >
                            <span class="material-symbols-outlined text-lg">
                                close
                            </span>
                        </button>
                    </div>

                    <!-- PROFILE INFORMATION -->
                    <div class="flex flex-col items-center gap-2 pb-4">

                        <!-- LARGE AVATAR -->
                        <div
                            class="flex h-16 w-16 items-center
                                   justify-center rounded-full
                                   bg-[#29377F] text-white"
                        >
                            <span class="material-symbols-outlined text-5xl">
                                person
                            </span>
                        </div>

                        <!-- NAME -->
                        <div class="flex flex-col items-center text-center">
                            <h3 class="text-sm font-semibold text-on-surface">
                                {{ user.name }}
                            </h3>

                            <p class="text-xs text-on-surface-variant">
                                {{ user.role || 'Administrator BK' }}
                            </p>
                        </div>
                    </div>

                    <!-- LOGOUT BUTTON -->
                    <button
                        type="button"
                        class="flex w-full items-center justify-center
                               gap-2 rounded-lg bg-[#4169E1] px-4 py-2.5
                               text-xs font-medium text-white
                               transition hover:bg-[#3458C5]
                               disabled:cursor-not-allowed
                               disabled:opacity-60"
                        :disabled="isLoggingOut"
                        @click="logout"
                    >
                        <span class="material-symbols-outlined text-base">
                            logout
                        </span>

                        {{ isLoggingOut ? 'Keluar...' : 'Keluar' }}
                    </button>

                </div>
            </Transition>

        </div>
    </header>
</template>