<script setup>
defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: 'Modal',
    },
    description: {
        type: String,
        default: '',
    },
    maxWidth: {
        type: String,
        default: 'max-w-lg',
    },
});

const emit = defineEmits(['close']);
</script>

<template>
    <Teleport to="body">
        <Transition name="modal">
            <div
                v-if="show"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-sm"
                @click.self="emit('close')"
                @keydown.esc="emit('close')"
            >
                <div
                    :class="[
                        'w-full rounded-xl border border-outline-variant bg-surface shadow-xl',
                        maxWidth,
                    ]"
                    role="dialog"
                    aria-modal="true"
                >
                    <!-- Header -->
                    <div class="flex items-start justify-between border-b border-outline-variant px-6 py-5">
                        <div class="space-y-1">
                            <h2 class="text-lg font-semibold text-on-surface">
                                {{ title }}
                            </h2>

                            <p
                                v-if="description"
                                class="text-sm text-on-surface-variant"
                            >
                                {{ description }}
                            </p>
                        </div>

                        <button
                            type="button"
                            class="rounded-lg p-1 text-on-surface-variant hover:bg-surface-container"
                            aria-label="Tutup modal"
                            @click="emit('close')"
                        >
                            <span class="material-symbols-outlined">
                                close
                            </span>
                        </button>
                    </div>

                    <!-- Content -->
                    <div class="p-6">
                        <slot />
                    </div>

                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.2s ease, transform 0.2s ease;
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}

.modal-enter-from > div,
.modal-leave-to > div {
    transform: translateY(10px);
}
</style>
