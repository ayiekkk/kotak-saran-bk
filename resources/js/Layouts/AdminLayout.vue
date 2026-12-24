<template>
    <div class="flex h-screen flex-col overflow-hidden">
        <!-- Header tetap di atas -->
        <HeaderBar />

        <!-- Area di bawah header -->
        <div class="flex min-h-0 flex-1 overflow-hidden">

            <!-- Sidebar tidak ikut scroll -->
            <AppSidebar
                v-model="activeMenu"
                @logout="handleLogout"
            />

            <!-- Hanya konten utama yang bisa scroll -->
            <main class="min-w-0 flex-1 overflow-y-auto p-8">
                <slot :activeMenu="activeMenu" />
            </main>

        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue'
import HeaderBar from './../Components/AppHeader.vue'
import AppSidebar from './../Components/AppSidebar.vue'

const activeMenu = ref('Beranda')

const handleLogout = () => {
  console.log('Tombol keluar diklik')
}
</script>