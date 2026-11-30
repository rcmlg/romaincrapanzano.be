<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Jauge from '@/components/site/Jauge.vue';
import { useSite } from '@/composables/useSite';
import type { ProjetCarte } from '@/types/site';

defineProps<{ projets: ProjetCarte[] }>();

const { stade } = useSite();
</script>

<template>
    <div
        class="group overflow-hidden border-b border-ink bg-ink py-5 text-white sm:py-6"
    >
        <div
            class="flex w-max animate-defile group-hover:[animation-play-state:paused]"
        >
            <ul
                v-for="copie in 2"
                :key="copie"
                class="flex shrink-0 items-center"
                :aria-hidden="copie === 2 ? 'true' : undefined"
            >
                <li
                    v-for="a in projets"
                    :key="a.slug"
                    class="flex items-center gap-4 pr-10 sm:gap-5 sm:pr-14"
                >
                    <Link
                        :href="a.url"
                        :tabindex="copie === 2 ? -1 : undefined"
                        class="text-xl titre whitespace-nowrap decoration-2 underline-offset-4 hover:underline sm:text-3xl"
                    >
                        {{ a.nom }}
                    </Link>
                    <Jauge
                        :niveau="a.avancement"
                        forme="arc"
                        taille="sm"
                        sur-noir
                    />
                    <span
                        class="text-[11px] font-semibold tracking-[0.14em] whitespace-nowrap text-gris-400 uppercase"
                        >{{ stade(a.avancement)?.libelle }}</span
                    >
                    <span
                        class="ml-5 size-2.5 bg-jaune sm:ml-9"
                        aria-hidden="true"
                    />
                </li>
            </ul>
        </div>
    </div>
</template>
