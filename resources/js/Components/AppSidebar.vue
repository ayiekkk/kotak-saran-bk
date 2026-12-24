
<script setup>
import { ref } from "vue";
import { Link, usePage } from "@inertiajs/vue3";

const isCollapsed = ref(false);
const page = usePage();

const menuItems = [
    { label: "Dashboard", href: "/dashboard", icon: "inbox" },
    { label: "Mailbox", href: "/report/mailbox", icon: "mark_email_unread", badge: 23 },
    { label: "Laporan Aktif", href: "/report/", icon: "folder" },
    { label: "Riwayat Rekap", href: "/recap/", icon: "archive" },
];

const masterItems = [
    { label: "Divisi", href: "/division", icon: "account_tree" },
];

const isActive = (href) => {
    return page.url === href || page.url.startsWith(`${href}/`);
};
</script>

<template>
    <aside
        class="flex h-screen shrink-0 flex-col border-r border-outline-variant
               bg-[#FBF8FF] transition-all duration-300"
        :class="isCollapsed ? 'w-20' : 'w-64'"
    >
        <!-- Header -->
        <div class="flex h-20 items-center px-5">
            <button
                type="button"
                @click="isCollapsed = !isCollapsed"
                class="flex h-9 w-9 items-center justify-center rounded-lg
                       text-on-surface transition hover:bg-[#F0EDF5]"
                aria-label="Toggle sidebar"
            >
                <span class="material-symbols-rounded text-xl">
                    menu_open
                </span>
            </button>
        </div>
        <nav class="flex-1 overflow-y-auto px-3 pb-6">
            <div class="mb-5">
                <p
                    v-if="!isCollapsed"
                    class="mb-2 px-2 text-xs font-semibold text-on-surface"
                >
                    Menu
                </p>

                <div class="space-y-1">
                    <Link
                        v-for="item in menuItems"
                        :key="item.href"
                        :href="item.href"
                        :title="isCollapsed ? item.label : undefined"
                        class="flex h-10 items-center gap-3 rounded-full px-3
                               text-sm transition-colors"
                        :class="isActive(item.href)
                            ? 'bg-[#525A92] font-medium text-white'
                            : 'text-on-surface hover:bg-[#F0EDF5]'"
                    >
                        <span class="material-symbols-outlined [font-variation-settings:'FILL'_1] shrink-0 text-[18px]">
                            {{ item.icon }}
                        </span>

                        <span v-if="!isCollapsed" class="flex-1 truncate">
                            {{ item.label }}
                        </span>

                        <span
                            v-if="item.badge && !isCollapsed"
                            class="ml-auto flex h-5 min-w-5 items-center
                                   justify-center rounded-full bg-[#5268D8]
                                   px-1.5 text-[10px] font-medium text-white"
                        >
                            {{ item.badge }}
                        </span>
                    </Link>
                </div>
            </div>

            <!-- Divider -->
            <div class="mb-4 border-t border-outline-variant"></div>

            <!-- Master Data -->
            <div>
                <p
                    v-if="!isCollapsed"
                    class="mb-2 px-2 text-xs font-semibold text-on-surface"
                >
                    Master Data
                </p>

                <div class="space-y-1">
                    <Link
                        v-for="item in masterItems"
                        :key="item.href"
                        :href="item.href"
                        :title="isCollapsed ? item.label : undefined"
                        class="flex h-10 items-center gap-3 rounded-full px-3
                               text-sm transition-colors"
                        :class="isActive(item.href)
                            ? 'bg-[#525A92] font-medium text-white'
                            : 'text-on-surface hover:bg-[#F0EDF5]'"
                    >
                        <span class="material-symbols-rounded shrink-0 text-[18px]">
                            {{ item.icon }}
                        </span>

                        <span v-if="!isCollapsed" class="truncate">
                            {{ item.label }}
                        </span>
                    </Link>
                </div>
            </div>
        </nav>
    </aside>
</template>
