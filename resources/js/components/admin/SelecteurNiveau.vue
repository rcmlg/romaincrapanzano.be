<script setup lang="ts">
import Jauge from '@/components/site/Jauge.vue';
import { useSite } from '@/composables/useSite';

const niveau = defineModel<number>({ required: true });

defineProps<{ desactive?: boolean }>();

const { jauge } = useSite();
</script>

<template>
    <div class="grid gap-2 sm:grid-cols-2">
        <button
            v-for="n in jauge.niveaux"
            :key="n.niveau"
            type="button"
            :aria-pressed="niveau === n.niveau"
            :disabled="desactive"
            :class="[
                'flex items-center gap-3 border p-3 text-left transition-colors disabled:opacity-50',
                niveau === n.niveau
                    ? 'border-ink bg-ink text-white'
                    : 'border-gris-300 bg-white hover:border-ink',
            ]"
            @click="niveau = n.niveau"
        >
            <Jauge
                :niveau="n.niveau"
                taille="md"
                :sur-noir="niveau === n.niveau"
                aria-hidden="true"
            />
            <span>
                <span
                    class="block text-xs font-semibold tracking-[0.08em] uppercase"
                    >{{ n.libelle }}</span
                >
                <span
                    :class="[
                        'mt-0.5 block text-xs leading-snug',
                        niveau === n.niveau ? 'text-gris-300' : 'text-gris-600',
                    ]"
                    >{{ n.description }}</span
                >
            </span>
        </button>
    </div>
</template>
