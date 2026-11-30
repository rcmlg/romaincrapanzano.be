<script setup lang="ts">
withDefaults(
    defineProps<{
        variante?: 'clair' | 'plein' | 'contour' | 'jaune' | 'gris';
    }>(),
    { variante: 'clair' },
);
</script>

<template>
    <span
        :class="[
            'inline-flex h-6 items-center px-2 text-[10px] leading-none font-semibold tracking-[0.14em] whitespace-nowrap uppercase',
            {
                clair: 'bg-white text-ink',
                plein: 'bg-ink text-white',
                contour: 'border border-ink text-ink',
                jaune: 'bg-jaune text-ink',
                gris: 'bg-gris-200 text-ink',
            }[variante],
        ]"
    >
        <slot />
    </span>
</template>
