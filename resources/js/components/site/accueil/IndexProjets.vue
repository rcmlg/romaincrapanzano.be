<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight } from '@lucide/vue';
import { ref, watch } from 'vue';
import Jauge from '@/components/site/Jauge.vue';
import Photo from '@/components/site/Photo.vue';
import { useSite } from '@/composables/useSite';
import type { ProjetCarte } from '@/types/site';

defineProps<{ projets: ProjetCarte[] }>();

const { t, stade, periode } = useSite();

const survol = ref<number | null>(null);
const apercu = ref(0);
watch(survol, (i) => i !== null && (apercu.value = i));
const x = ref(0);
const y = ref(0);

function suivre(e: PointerEvent) {
    if (e.pointerType !== 'mouse') {
        return;
    }

    x.value = e.clientX;
    y.value = e.clientY;
}
</script>

<template>
    <div @pointermove="suivre" @pointerleave="survol = null">
        <ol class="border-t border-ink">
            <li
                v-for="(p, i) in projets"
                :key="p.slug"
                v-reveal="i * 70"
                class="border-b border-gris-200"
            >
                <Link
                    :href="p.url"
                    class="group relative grid grid-cols-[4.5rem_minmax(0,1fr)_auto] items-center gap-4 py-4 transition-colors sm:grid-cols-[3rem_minmax(0,1fr)_auto] sm:gap-6 sm:py-6 lg:grid-cols-[3rem_minmax(0,1fr)_12rem_11rem_2rem]"
                    @pointerenter="survol = i"
                >
                    <Photo
                        :photo="p.photos[0]"
                        :alt="p.nom"
                        :mention="false"
                        class="aspect-square sm:hidden"
                    />
                    <span
                        class="hidden text-sm font-semibold text-gris-400 tabular-nums sm:block"
                        >{{ String(i + 1).padStart(2, '0') }}</span
                    >

                    <span class="min-w-0">
                        <span
                            class="block text-base titre transition-transform duration-500 ease-sortie group-hover:translate-x-2 sm:truncate sm:text-3xl lg:text-4xl"
                            >{{ p.nom }}</span
                        >
                        <span
                            class="mt-1 block text-sm text-gris-500 lg:hidden"
                        >
                            {{ t(`secteurs.${p.secteur}`) }}
                            <template v-if="periode(p)">
                                · {{ periode(p) }}</template
                            >
                            <template v-if="p.etat !== 'actif'">
                                · {{ t(`etats.${p.etat}`) }}</template
                            >
                        </span>
                    </span>

                    <span class="hidden text-sm text-gris-600 lg:block">
                        <span class="block">{{
                            t(`secteurs.${p.secteur}`)
                        }}</span>
                        <span class="block text-gris-400">{{
                            periode(p)
                        }}</span>
                    </span>

                    <span class="flex items-center gap-3">
                        <Jauge :niveau="p.avancement" taille="sm" />
                        <span
                            class="hidden text-[11px] font-semibold tracking-[0.12em] uppercase lg:inline"
                            aria-hidden="true"
                            >{{
                                p.etat === 'actif'
                                    ? stade(p.avancement)?.libelle
                                    : t(`etats.${p.etat}`)
                            }}</span
                        >
                    </span>

                    <ArrowUpRight
                        class="hidden size-6 transition-transform duration-500 group-hover:rotate-45 lg:block"
                    />
                </Link>
            </li>
        </ol>

        <div
            class="pointer-events-none fixed top-0 left-0 z-30 hidden w-72 [@media(hover:hover)_and_(pointer:fine)]:block"
            :style="{
                transform: `translate3d(${x + 24}px, ${y - 110}px, 0) scale(${survol === null ? 0.6 : 1})`,
                opacity: survol === null ? 0 : 1,
                transition:
                    'opacity .3s, transform .45s cubic-bezier(.16,1,.3,1)',
            }"
            aria-hidden="true"
        >
            <Photo
                :photo="projets[apercu]?.photos[0]"
                :mention="false"
                entiere
                class="aspect-[16/10]"
            />
        </div>
    </div>
</template>
