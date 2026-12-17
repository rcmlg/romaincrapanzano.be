<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    liens: { url: string | null; label: string; active: boolean }[];
}>();

function libelle(brut: string): string {
    if (brut.includes('laquo') || /previous|précédent/i.test(brut)) {
        return '←';
    }

    if (brut.includes('raquo') || /next|suivant/i.test(brut)) {
        return '→';
    }

    return brut;
}
</script>

<template>
    <nav
        v-if="liens.length > 3"
        class="mt-4 flex flex-wrap gap-1"
        aria-label="Pages"
    >
        <template v-for="(l, i) in liens" :key="i">
            <Link
                v-if="l.url"
                :href="l.url"
                preserve-scroll
                :class="[
                    'inline-flex h-9 min-w-9 items-center justify-center px-2 text-xs font-semibold',
                    l.active
                        ? 'bg-ink text-white'
                        : 'border border-gris-300 bg-white hover:border-ink',
                ]"
                :aria-current="l.active ? 'page' : undefined"
                >{{ libelle(l.label) }}</Link
            >
            <span
                v-else
                class="inline-flex h-9 min-w-9 items-center justify-center px-2 text-xs text-gris-400"
                >{{ libelle(l.label) }}</span
            >
        </template>
    </nav>
</template>
