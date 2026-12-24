
<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    label: {
        type: String,
        default: '',
    },
    icon: {
        type: String,
        default: null,
    },
    href: {
        type: String,
        required: true,
    },
    variant: {
        type: String,
        default: 'primary',
    },
    size: {
        type: String,
        default: 'md',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const variantClasses = {
    primary: 'bg-blue-600 text-white hover:bg-blue-700',
    secondary: 'bg-gray-200 text-gray-700 hover:bg-gray-300',
    danger: 'bg-red-600 text-white hover:bg-red-700',
    success: 'bg-green-600 text-white hover:bg-green-700',
    outline: 'border border-gray-300 text-gray-700 hover:bg-gray-100',
};

const sizeClasses = {
    sm: 'px-3 py-1.5 text-xs',
    md: 'px-4 py-2 text-sm',
    lg: 'px-5 py-3 text-base',
};
</script>

<template>
    <Link
        :href="href"
        :class="[
            variantClasses[variant] ?? variantClasses.primary,
            sizeClasses[size] ?? sizeClasses.md,
            'inline-flex items-center justify-center gap-2 rounded-lg font-medium transition',
            'aria-disabled:cursor-not-allowed aria-disabled:opacity-50',
        ]"
        :aria-disabled="disabled"
        :tabindex="disabled ? -1 : undefined"
        @click="disabled && $event.preventDefault()"
    >
        <span
            v-if="icon"
            class="material-symbols-outlined text-[20px]"
        >
            {{ icon }}
        </span>

        <span v-if="label">{{ label }}</span>

        <slot />
    </Link>
</template>
