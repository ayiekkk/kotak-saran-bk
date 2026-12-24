<script setup>
defineProps({
    columns: {
        type: Array,
        required: true,
    },
    data: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <div class="overflow-x-auto rounded-lg">
        <table class="w-full text-left text-sm">
            <!-- Header -->
            <thead class="bg-primary-container text-on-primary">
                <tr>
                    <th
                        v-for="column in columns"
                        :key="column.key"
                        class="px-6 py-3 font-semibold"
                    >
                        {{ column.label }}
                    </th>
                </tr>
            </thead>

            <!-- Body -->
            <tbody class="divide-y divide-gray-200">
                <tr
                    v-for="(item, index) in data"
                    :key="item.id ?? index"
                    class="hover:bg-gray-50"
                >
                    <td
                        v-for="column in columns"
                        :key="column.key"
                        class="px-6 py-4 text-gray-700"
                    >
                        <!-- Nomor urut -->
                        <template v-if="column.key === 'number'">
                            {{ index + 1 }}
                        </template>

                        <!-- Custom slot -->
                        <slot
                            v-else-if="column.slot"
                            :name="column.slot"
                            :item="item"
                            :index="index"
                        />

                        <!-- Data biasa -->
                        <template v-else>
                            {{ item[column.key] ?? '-' }}
                        </template>
                    </td>
                </tr>

                <!-- Empty State -->
                <tr v-if="data.length === 0">
                    <td
                        :colspan="columns.length"
                        class="px-6 py-8 text-center text-gray-500"
                    >
                        Data tidak ditemukan.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
