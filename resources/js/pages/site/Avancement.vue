<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import Jauge from '@/components/site/Jauge.vue';
import { useSite } from '@/composables/useSite';
import type { ProjetCarte } from '@/types/site';

defineProps<{
    exemples: ProjetCarte[][];
}>();

const { t, brut, jauge } = useSite();
</script>

<template>
    <Head :title="t('avancement.titre')" />

    <section
        class="mx-auto grid max-w-6xl gap-10 px-4 pt-10 sm:px-6 sm:pt-14 md:grid-cols-[minmax(0,1fr)_auto] md:items-center"
    >
        <div class="max-w-2xl">
            <h1 class="text-4xl titre sm:text-5xl">
                {{ t('avancement.titre') }}
            </h1>
            <p class="mt-5 text-lg leading-relaxed text-gris-600 sm:text-xl">
                {{ t('avancement.intro') }}
            </p>
        </div>
        <div class="flex items-end gap-3 sm:gap-5" aria-hidden="true">
            <Jauge
                v-for="n in jauge.niveaux"
                :key="n.niveau"
                :niveau="n.niveau"
                :taille="n.niveau === jauge.max ? 'lg' : 'md'"
            />
        </div>
    </section>

    <section class="mx-auto mt-16 max-w-6xl px-4 sm:px-6">
        <ol class="border-t-2 border-ink">
            <li
                v-for="n in jauge.niveaux"
                :key="n.niveau"
                v-reveal
                class="grid gap-6 border-b border-gris-200 py-10 sm:grid-cols-[auto_minmax(0,1fr)] sm:gap-10 lg:grid-cols-[auto_minmax(0,1.2fr)_minmax(0,1fr)]"
            >
                <Jauge :niveau="n.niveau" taille="xl" />
                <div>
                    <p class="surtitre text-gris-600">
                        {{ t('avancement.niveau', { niveau: n.niveau }) }}
                    </p>
                    <h2 class="mt-2 text-2xl titre sm:text-4xl">
                        {{ n.libelle }}
                    </h2>
                    <p
                        class="mt-4 max-w-lg text-lg leading-relaxed text-gris-700"
                    >
                        {{ n.description }}
                    </p>
                </div>
                <div class="sm:col-start-2 lg:col-start-auto">
                    <p class="surtitre text-gris-600">
                        {{ t('avancement.exemples') }}
                    </p>
                    <ul
                        v-if="exemples[n.niveau]?.length"
                        class="mt-3 divide-y divide-gris-200 border-y border-gris-200"
                    >
                        <li v-for="p in exemples[n.niveau]" :key="p.slug">
                            <Link
                                :href="p.url"
                                class="group flex items-center justify-between gap-4 py-3"
                            >
                                <span>
                                    <span
                                        class="block text-sm font-semibold underline-offset-4 group-hover:underline"
                                        >{{ p.nom }}</span
                                    >
                                    <span class="block text-xs text-gris-600">
                                        {{ t(`secteurs.${p.secteur}`) }}
                                        <template v-if="p.etat !== 'actif'">
                                            · {{ t(`etats.${p.etat}`) }}
                                        </template>
                                    </span>
                                </span>
                                <ArrowRight
                                    class="size-4 shrink-0 transition-transform group-hover:translate-x-1"
                                />
                            </Link>
                        </li>
                    </ul>
                    <p v-else class="mt-3 text-sm text-gris-600">
                        {{ t('avancement.aucun_exemple') }}
                    </p>
                </div>
            </li>
        </ol>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24">
        <h2 class="flex items-center gap-3 text-2xl titre">
            <span class="size-3 bg-rouge" aria-hidden="true" />
            {{ t('avancement.regles_titre') }}
        </h2>
        <ol class="mt-8 grid gap-x-10 gap-y-6 sm:grid-cols-2">
            <li
                v-for="(regle, i) in brut<string[]>('avancement.regles')"
                :key="i"
                class="flex gap-4"
            >
                <span class="w-7 text-3xl titre text-gris-400">{{
                    i + 1
                }}</span>
                <p class="pt-1.5 leading-relaxed">{{ regle }}</p>
            </li>
        </ol>
    </section>
</template>
