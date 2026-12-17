<script setup lang="ts">
defineProps<{ statut: string; libelle: string }>();

const styles: Record<string, string> = {
    envoyee: 'bg-gris-100 text-ink',
    examen: 'bg-jaune text-ink',
    acceptee: 'bg-ink text-white',
    refusee: 'border border-rouge text-rouge',
    retiree: 'border border-dashed border-gris-400 text-gris-600',
};
</script>

<template>
    <span
        :class="[
            'inline-flex h-6 shrink-0 items-center px-2 text-[10px] font-semibold tracking-[0.1em] whitespace-nowrap uppercase',
            styles[statut] ?? 'bg-gris-100',
        ]"
    >
        {{ libelle }}
    </span>
</template>
