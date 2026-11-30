<script setup lang="ts">
import Jauge from '@/components/site/Jauge.vue';
import { useSite } from '@/composables/useSite';
import type { Etat } from '@/types/site';

defineProps<{ niveau: number; etat: Etat }>();

const { t, stade, jauge } = useSite();
</script>

<template>
    <div class="border-t-4 border-ink bg-gris-50 p-6 sm:p-8">
        <Jauge :niveau="niveau" taille="xl" />
        <p class="mt-6 surtitre text-gris-600">
            {{ t('commun.avancement') }} ·
            {{ t('commun.niveau_sur', { niveau, max: jauge.max }) }}
        </p>
        <p class="mt-2 text-2xl titre">{{ stade(niveau)?.libelle }}</p>
        <p v-if="etat === 'actif'" class="mt-4 leading-relaxed text-gris-700">
            {{ stade(niveau)?.description }}
        </p>
        <div v-else class="mt-5 border-t border-gris-200 pt-5">
            <p class="surtitre text-ink">{{ t(`etats.${etat}`) }}</p>
            <p class="mt-2 leading-relaxed text-gris-700">
                {{ t(`etats_texte.${etat}`) }}
            </p>
        </div>
    </div>
</template>
