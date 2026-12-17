<script setup lang="ts">
import { LANGUES } from '@/composables/useAdmin';

defineProps<{ incompletes: string[]; langues?: readonly string[] }>();
</script>

<template>
    <span class="inline-flex gap-1">
        <span
            v-for="l in langues ?? LANGUES"
            :key="l"
            :title="
                incompletes.includes(l)
                    ? `${l.toUpperCase()} incomplet`
                    : `${l.toUpperCase()} complet`
            "
            :class="[
                'inline-flex h-5 min-w-6 items-center justify-center px-1 text-[10px] font-semibold uppercase',
                incompletes.includes(l)
                    ? 'border border-dashed border-gris-400 text-gris-400'
                    : 'bg-ink text-white',
            ]"
            >{{ l }}</span
        >
    </span>
</template>
