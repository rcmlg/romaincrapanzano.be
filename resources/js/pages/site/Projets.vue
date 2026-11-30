<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ChevronDown, SlidersHorizontal, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import CarteProjet from '@/components/site/CarteProjet.vue';
import Jauge from '@/components/site/Jauge.vue';
import { useSite } from '@/composables/useSite';
import type { Categorie, ProjetCarte } from '@/types/site';

type Filtres = {
    categorie: Categorie | null;
    secteur: string | null;
    avancement: number | null;
};

const props = defineProps<{
    projets: ProjetCarte[];
    filtres: Filtres;
    secteurs: string[];
}>();

const { t, liens, jauge } = useSite();

const filtresOuverts = ref(false);

const actifs = computed(
    () =>
        [props.filtres.secteur, props.filtres.avancement].filter(
            (v) => v !== null,
        ).length,
);

const categories = computed(() => [
    { valeur: null, libelle: t('liste.tout') },
    { valeur: 'pro' as const, libelle: t('liste.pro') },
    { valeur: 'perso' as const, libelle: t('liste.perso') },
]);

const libelleResultats = computed(() =>
    t(props.projets.length === 1 ? 'liste.resultat' : 'liste.resultats', {
        count: props.projets.length,
    }),
);

function appliquer(changement: Partial<Filtres>) {
    const requete = Object.fromEntries(
        Object.entries({ ...props.filtres, ...changement }).filter(
            ([, v]) => v !== null,
        ),
    );

    router.get(liens.value.projets, requete, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function reinitialiser() {
    appliquer({ categorie: null, secteur: null, avancement: null });
}
</script>

<template>
    <Head :title="t('liste.titre')" />

    <section class="mx-auto max-w-6xl px-4 pt-10 sm:px-6 sm:pt-14">
        <h1 class="text-4xl titre sm:text-5xl">{{ t('liste.titre') }}</h1>
        <p class="mt-3 max-w-xl text-lg text-gris-600">
            {{ t('liste.intro') }}
        </p>

        <div
            class="mt-8 inline-flex border border-ink"
            role="group"
            :aria-label="t('liste.categorie')"
        >
            <button
                v-for="c in categories"
                :key="String(c.valeur)"
                type="button"
                :aria-pressed="filtres.categorie === c.valeur"
                :class="[
                    'h-11 px-5 text-xs font-semibold tracking-[0.14em] uppercase transition-colors sm:px-7',
                    filtres.categorie === c.valeur
                        ? 'bg-ink text-white'
                        : 'bg-white hover:bg-gris-50',
                ]"
                @click="appliquer({ categorie: c.valeur })"
            >
                {{ c.libelle }}
            </button>
        </div>

        <div class="mt-6 border-y border-gris-200 py-4">
            <div class="flex items-center justify-between gap-4 md:hidden">
                <button
                    type="button"
                    class="inline-flex h-10 items-center gap-2 text-xs font-semibold tracking-[0.14em] uppercase"
                    :aria-expanded="filtresOuverts"
                    aria-controls="filtres"
                    @click="filtresOuverts = !filtresOuverts"
                >
                    <SlidersHorizontal class="size-4" />
                    {{ t('liste.filtres') }}
                    <span
                        v-if="actifs"
                        class="flex size-5 items-center justify-center rounded-full bg-jaune text-[10px]"
                        >{{ actifs }}</span
                    >
                    <ChevronDown
                        class="size-4 transition-transform"
                        :class="{ 'rotate-180': filtresOuverts }"
                    />
                </button>
                <span class="text-sm text-gris-600">{{
                    libelleResultats
                }}</span>
            </div>

            <div
                id="filtres"
                :class="[
                    'gap-5 pt-4 md:flex md:flex-wrap md:items-end md:pt-0',
                    filtresOuverts ? 'grid' : 'hidden',
                ]"
            >
                <label class="block">
                    <span class="surtitre text-gris-600">{{
                        t('liste.secteur')
                    }}</span>
                    <select
                        class="mt-1.5 block h-11 w-full border border-gris-400 bg-white px-3 text-sm md:w-52"
                        :value="filtres.secteur ?? ''"
                        @change="
                            appliquer({
                                secteur:
                                    ($event.target as HTMLSelectElement)
                                        .value || null,
                            })
                        "
                    >
                        <option value="">{{ t('liste.tous_secteurs') }}</option>
                        <option v-for="s in secteurs" :key="s" :value="s">
                            {{ t(`secteurs.${s}`) }}
                        </option>
                    </select>
                </label>

                <fieldset class="min-w-0">
                    <legend class="surtitre text-gris-600">
                        {{ t('liste.avancement') }}
                    </legend>
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        <button
                            v-for="n in jauge.niveaux"
                            :key="n.niveau"
                            type="button"
                            :aria-pressed="filtres.avancement === n.niveau"
                            :class="[
                                'flex h-11 items-center gap-2 border px-2.5 text-[10px] font-semibold tracking-[0.1em] uppercase transition-colors',
                                filtres.avancement === n.niveau
                                    ? 'border-ink bg-ink text-white'
                                    : 'border-gris-400 bg-white text-ink hover:border-ink',
                            ]"
                            @click="
                                appliquer({
                                    avancement:
                                        filtres.avancement === n.niveau
                                            ? null
                                            : n.niveau,
                                })
                            "
                        >
                            <Jauge
                                :niveau="n.niveau"
                                taille="xs"
                                :sur-noir="filtres.avancement === n.niveau"
                                aria-hidden="true"
                            />
                            {{ n.libelle }}
                        </button>
                    </div>
                </fieldset>

                <button
                    v-if="actifs || filtres.categorie"
                    type="button"
                    class="inline-flex h-11 items-center gap-1.5 text-xs font-semibold tracking-[0.14em] uppercase underline-offset-4 hover:underline md:ml-auto"
                    @click="reinitialiser"
                >
                    <X class="size-4" />
                    {{ t('liste.reinitialiser') }}
                </button>
            </div>
        </div>

        <p
            class="mt-6 hidden text-sm text-gris-600 md:block"
            aria-live="polite"
        >
            {{ libelleResultats }}
        </p>

        <div
            v-if="projets.length"
            class="mt-6 grid gap-x-8 gap-y-14 sm:grid-cols-2 lg:grid-cols-3"
        >
            <CarteProjet v-for="p in projets" :key="p.slug" :projet="p" />
        </div>
        <div v-else class="mt-10 border-t-4 border-ink bg-gris-50 p-8 sm:p-12">
            <Jauge :niveau="0" taille="lg" aria-hidden="true" />
            <p class="mt-6 text-xl titre">{{ t('liste.aucun_titre') }}</p>
            <template v-if="actifs || filtres.categorie">
                <p class="mt-2 text-gris-600">{{ t('liste.aucun') }}</p>
                <button
                    type="button"
                    class="mt-6 inline-flex h-11 items-center bg-ink px-5 text-xs font-semibold tracking-[0.14em] text-white uppercase"
                    @click="reinitialiser"
                >
                    {{ t('liste.reinitialiser') }}
                </button>
            </template>
            <p v-else class="mt-2 text-gris-600">
                {{ t('accueil.vide_texte') }}
            </p>
        </div>
    </section>
    <div class="h-24" aria-hidden="true" />
</template>
