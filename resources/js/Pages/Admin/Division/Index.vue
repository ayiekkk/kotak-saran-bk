<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '@/lib/axios';

import Modal from './../../../Components/AppModal.vue';
import Button from './../../../Components/Buttons/AppDynamicButton.vue';
import Table from './../../../Components/AppTable.vue';
import MainLayout from './../../../Layouts/AdminLayout.vue';

const divisions = ref([]);
const isLoading = ref(false);
const isSubmitting = ref(false);

const isModalOpen = ref(false);
const isEditMode = ref(false);

const errorMessage = ref('');
const successMessage = ref('');
const validationErrors = ref({});

const form = reactive({
    id: null,
    name: '',
});

const columns = [
    { key: 'number', label: 'No.' },
    { key: 'name', label: 'Nama Divisi' },
    { key: 'actions', label: 'Aksi', slot: 'actions' },
];

const fetchDivisions = async () => {
    isLoading.value = true;
    errorMessage.value = '';

    try {
        const response = await api.get('/divisions');
        divisions.value = response.data.data;
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil data divisi.';
    } finally {
        isLoading.value = false;
    }
};

const openCreateModal = () => {
    isEditMode.value = false;
    resetForm();
    isModalOpen.value = true;
};

const openEditModal = (division) => {
    isEditMode.value = true;

    form.id = division.id;
    form.name = division.name;

    validationErrors.value = {};
    errorMessage.value = '';
    successMessage.value = '';

    isModalOpen.value = true;
};

const resetForm = () => {
    form.id = null;
    form.name = '';

    validationErrors.value = {};
    errorMessage.value = '';
    successMessage.value = '';
};

const closeModal = () => {
    if (isSubmitting.value) return;

    isModalOpen.value = false;
    resetForm();
};

const submitForm = async () => {
    if (!form.name.trim()) {
        validationErrors.value = {
            name: ['Nama divisi wajib diisi.'],
        };
        return;
    }

    isSubmitting.value = true;
    validationErrors.value = {};
    errorMessage.value = '';

    try {
        if (isEditMode.value) {
            await api.patch(`/divisions/${form.id}`, {
                name: form.name.trim(),
            });
        } else {
            await api.post('/divisions', {
                name: form.name.trim(),
            });
        }

        isModalOpen.value = false;
        resetForm();

        successMessage.value = isEditMode.value
            ? 'Divisi berhasil diperbarui.'
            : 'Divisi berhasil ditambahkan.';

        await fetchDivisions();
    } catch (error) {
        if (error.response?.status === 422) {
            validationErrors.value =
                error.response.data.errors ?? {};

            errorMessage.value =
                error.response.data.message ??
                'Periksa kembali input kamu.';
        } else if (error.response?.status === 401) {
            errorMessage.value =
                'Sesi login berakhir. Silakan login kembali.';
        } else {
            errorMessage.value =
                error.response?.data?.message ??
                'Terjadi kesalahan pada server.';
        }
    } finally {
        isSubmitting.value = false;
    }
};

// Hapus divisi
const deleteDivision = async (division) => {
    const confirmed = window.confirm(
        `Yakin ingin menghapus divisi "${division.name}"?`
    );

    if (!confirmed) return;

    errorMessage.value = '';
    successMessage.value = '';

    try {
        await api.delete(`/divisions/${division.id}`);

        successMessage.value = 'Divisi berhasil dihapus.';

        await fetchDivisions();
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ??
            'Divisi gagal dihapus. Periksa apakah divisi masih digunakan.';
    }
};

// Ambil data ketika halaman dibuka
onMounted(fetchDivisions);
</script>

<template>
    <MainLayout>
        <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-on-surface">
                    Divisi
                </h1>

                <p class="mt-1 text-sm text-on-surface-variant">
                    Kelola data divisi organisasi.
                </p>
            </div>

            <Button
                label="Tambah Divisi"
                icon="add"
                @click="openCreateModal"
            />
        </div>

        <!-- Alert -->
        <div
            v-if="successMessage"
            class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700"
        >
            {{ successMessage }}
        </div>

        <div
            v-if="errorMessage && !isModalOpen"
            class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"
        >
            {{ errorMessage }}
        </div>

        <!-- Table -->
        <div class="space-y-3">
            <p v-if="isLoading" class="text-sm text-on-surface-variant">
                Memuat data divisi...
            </p>

            <Table
                v-else
                :columns="columns"
                :data="divisions"
            >
                <template #actions="{ item }">
                    <div class="flex items-center gap-2">
                        <Button
                            label="Edit"
                            icon="edit"
                            variant="outline"
                            size="sm"
                            @click="openEditModal(item)"
                        />

                        <Button
                            label="Hapus"
                            icon="delete"
                            variant="danger"
                            size="sm"
                            @click="deleteDivision(item)"
                        />
                    </div>
                </template>
            </Table>
        </div>

        <!-- Modal Create & Edit -->
        <Modal
            :show="isModalOpen"
            :title="isEditMode ? 'Edit Divisi' : 'Tambah Divisi'"
            :description="
                isEditMode
                    ? 'Perbarui informasi divisi.'
                    : 'Masukkan nama divisi baru.'
            "
            @close="closeModal"
        >
            <form class="space-y-5" @submit.prevent="submitForm">
                <div class="space-y-2">
                    <label
                        for="division-name"
                        class="block text-sm font-medium text-on-surface"
                    >
                        Nama Divisi
                    </label>

                    <input
                        id="division-name"
                        v-model="form.name"
                        type="text"
                        maxlength="100"
                        placeholder="Contoh: Akademik"
                        class="w-full rounded-lg border border-outline-variant bg-surface px-4 py-3 text-sm outline-none focus:border-blue-500"
                    />

                    <p
                        v-if="validationErrors.name"
                        class="text-sm text-red-600"
                    >
                        {{ validationErrors.name[0] }}
                    </p>
                </div>

                <div
                    v-if="errorMessage && isModalOpen"
                    class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"
                >
                    {{ errorMessage }}
                </div>

                <div class="flex justify-end gap-3">
                    <Button
                        label="Batal"
                        variant="outline"
                        :disabled="isSubmitting"
                        @click="closeModal"
                    />

                    <Button
                        :label="isSubmitting ? 'Menyimpan...' : 'Simpan'"
                        type="submit"
                        :disabled="isSubmitting"
                    />
                </div>
            </form>
        </Modal>
    </div>
    </MainLayout>
</template>