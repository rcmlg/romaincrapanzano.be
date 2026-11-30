<script setup lang="ts">
import { Download } from '@lucide/vue';
import { useSite } from '@/composables/useSite';
import type { LogoCharte } from '@/types/site';

const props = defineProps<{
    logo: LogoCharte;
    nom: string;
    gabarit: string;
}>();

const { asset } = useSite();

const FORMATS = ['svg', 'png'] as const;

function libelle(format: string): string {
    return props.gabarit
        .replace(':nom', props.nom)
        .replace(':format', format.toUpperCase());
}
</script>

<template>
    <figure class="flex flex-col border border-gris-200">
        <div
            :class="[
                'flex aspect-[4/3] items-center justify-center p-5',
                logo.fond === 'noir' ? 'bg-ink' : 'bg-white',
            ]"
        >
            <img
                :src="asset(logo.apercu)"
                :alt="nom"
                class="max-h-full w-full object-contain"
            />
        </div>
        <figcaption
            class="flex flex-1 flex-col justify-between gap-4 border-t border-gris-200 bg-white p-4"
        >
            <span class="text-sm font-semibold">{{ nom }}</span>
            <span class="flex gap-5">
                <a
                    v-for="format in FORMATS"
                    :key="format"
                    :href="asset(logo[format])"
                    :aria-label="libelle(format)"
                    download
                    class="inline-flex min-h-8 items-center gap-1.5 text-xs font-semibold tracking-[0.1em] uppercase underline-offset-4 hover:underline"
                >
                    <Download class="size-3.5" aria-hidden="true" />
                    {{ format }}
                </a>
            </span>
        </figcaption>
    </figure>
</template>
