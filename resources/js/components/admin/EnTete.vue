<script setup lang="ts">
defineProps<{ titre: string; description?: string }>();
</script>

<template>
    <div
        class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
    >
        <div>
            <h1 class="text-2xl titre sm:text-3xl">{{ titre }}</h1>
            <p v-if="description" class="mt-1.5 text-sm text-gris-600">
                {{ description }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <slot />
        </div>
    </div>
</template>
