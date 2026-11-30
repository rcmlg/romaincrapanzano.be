<script setup lang="ts">
defineProps<{
    libelle: string;
    pour?: string;
    erreur?: string;
    aide?: string;
}>();
</script>

<template>
    <div>
        <label
            :for="pour"
            class="mb-1.5 block text-xs font-semibold tracking-[0.08em] text-gris-600 uppercase"
            >{{ libelle }}</label
        >
        <slot />
        <p v-if="aide && !erreur" class="mt-1 text-xs text-gris-500">
            {{ aide }}
        </p>
        <p v-if="erreur" class="mt-1 text-xs font-medium text-rouge">
            {{ erreur }}
        </p>
    </div>
</template>
