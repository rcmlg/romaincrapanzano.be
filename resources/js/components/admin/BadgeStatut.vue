<script setup lang="ts">
defineProps<{ statut: string }>();
</script>

<template>
    <span
        :class="[
            'inline-flex h-6 items-center gap-1.5 px-2 text-[10px] font-semibold tracking-[0.1em] uppercase',
            statut === 'publie' ? 'bg-ink text-white' : 'bg-jaune text-ink',
        ]"
    >
        {{ statut === 'publie' ? 'Publié' : 'Brouillon' }}
    </span>
</template>
