<script setup>
import { reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import api from '@/lib/axios';

const form = reactive({
    name: '',
    password: '',
});

const loading = ref(false);
const showPassword = ref(false);
const errorMessage = ref('');

const login = async () => {
    errorMessage.value = '';

    if (!form.name || !form.password) {
        errorMessage.value = 'Username dan password wajib diisi.';
        return;
    }

    loading.value = true;

    try {
        // Meminta CSRF cookie.
        await axios.get('/sanctum/csrf-cookie', {
            withCredentials: true,
        });

        // Mengirim kredensial ke API.
        await api.post('/login', form);

        // Login berhasil, pindah ke dashboard.
        router.visit('/dashboard');

    } catch (error) {
        if (error.response?.status === 401) {
            errorMessage.value = 'Username atau password salah.';
        } else if (error.response?.status === 422) {
            errorMessage.value = 'Data login tidak valid.';
        } else {
            errorMessage.value = 'Login gagal. Periksa koneksi atau coba lagi.';
            console.error(error);
        }
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-gray-100 px-4">
        <div class="w-full max-w-md rounded-xl bg-white p-8 shadow-lg">

            <div class="mb-8 text-center">
                <h1 class="text-2xl font-bold text-gray-800">
                    Login Admin
                </h1>

                <p class="mt-2 text-sm text-gray-500">
                    Silakan masuk ke akun admin Anda.
                </p>
            </div>

            <div
                v-if="errorMessage"
                class="mb-5 rounded-lg bg-red-50 p-3 text-sm text-red-600"
            >
                {{ errorMessage }}
            </div>

            <form @submit.prevent="login" class="space-y-5">

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Username
                    </label>

                    <input
                        v-model="form.name"
                        type="text"
                        autocomplete="username"
                        placeholder="Masukkan username"
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-blue-500"
                        :disabled="loading"
                    />
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Password
                    </label>

                    <div class="relative">
                        <input
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            autocomplete="current-password"
                            placeholder="Masukkan password"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3 pr-20 outline-none focus:border-blue-500"
                            :disabled="loading"
                        />

                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-sm text-blue-600"
                        >
                            {{ showPassword ? 'Sembunyikan' : 'Lihat' }}
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full rounded-lg bg-blue-600 px-4 py-3 font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
                >
                    {{ loading ? 'Memproses...' : 'Login' }}
                </button>

            </form>
        </div>
    </div>
</template>