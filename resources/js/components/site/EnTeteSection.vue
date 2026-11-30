<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';

defineProps<{
    titre: string;
    intro?: string;
    lien?: { href: string; libelle: string };
    accent?: 'jaune' | 'rouge' | 'ink';
}>();
</script>

<template>
    <div
        class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
    >
        <div class="max-w-2xl">
            <h2 class="flex items-center gap-3 text-xl titre sm:text-2xl">
                <span
                    v-if="accent"
                    :class="[
                        'size-3 shrink-0',
                        {
                            'bg-jaune': accent === 'jaune',
                            'bg-rouge': accent === 'rouge',
                            'bg-ink': accent === 'ink',
                        },
                    ]"
                    aria-hidden="true"
                />
                {{ titre }}
            </h2>
            <p v-if="intro" class="mt-2 text-gris-600">{{ intro }}</p>
        </div>
        <Link
            v-if="lien"
            :href="lien.href"
            class="group inline-flex shrink-0 items-center gap-2 text-xs font-semibold tracking-[0.14em] uppercase"
        >
            {{ lien.libelle }}
            <ArrowRight
                class="size-4 transition-transform group-hover:translate-x-1"
            />
        </Link>
    </div>
</template>
