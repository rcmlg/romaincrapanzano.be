<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowUpRight } from '@lucide/vue';
import { computed } from 'vue';
import Badge from '@/components/site/Badge.vue';
import BlocAvancement from '@/components/site/BlocAvancement.vue';
import CarteProjet from '@/components/site/CarteProjet.vue';
import EnTeteSection from '@/components/site/EnTeteSection.vue';
import Galerie from '@/components/site/Galerie.vue';
import { useSite } from '@/composables/useSite';
import type { Projet, ProjetCarte } from '@/types/site';

const props = defineProps<{
    projet: Projet;
    autres: ProjetCarte[];
}>();

const { t, periode, liens } = useSite();

const retour = computed(() => ({
    href: liens.value[props.projet.categorie],
    libelle: t(`nav.${props.projet.categorie}`),
}));

const infos = computed(() =>
    [
        { libelle: t('projet.client'), valeur: props.projet.client },
        { libelle: t('projet.role'), valeur: props.projet.role },
        {
            libelle: t('projet.secteur'),
            valeur: t(`secteurs.${props.projet.secteur}`),
        },
        {
            libelle: t('projet.etat'),
            valeur: t(`etats.${props.projet.etat}`),
        },
        { libelle: t('projet.periode'), valeur: periode(props.projet) },
    ].filter((i) => i.valeur),
);
</script>

<template>
    <Head :title="projet.nom" />

    <article class="mx-auto max-w-6xl px-4 pt-6 sm:px-6 sm:pt-10">
        <Link
            :href="retour.href"
            class="inline-flex items-center gap-2 text-xs font-semibold tracking-[0.14em] text-gris-600 uppercase hover:text-ink"
        >
            <ArrowLeft class="size-4" />
            {{ retour.libelle }}
        </Link>

        <header class="mt-6 max-w-4xl">
            <div class="flex flex-wrap items-center gap-2">
                <Badge variante="plein">
                    {{ t(`categories.${projet.categorie}`) }}
                </Badge>
                <Badge variante="contour">
                    {{ t(`secteurs.${projet.secteur}`) }}
                </Badge>
                <Badge v-if="projet.etat !== 'actif'" variante="gris">
                    {{ t(`etats.${projet.etat}`) }}
                </Badge>
                <Badge v-if="projet.brouillon" variante="jaune">
                    {{ t('apercu.brouillon') }}
                </Badge>
            </div>
            <h1 class="mt-4 text-3xl titre break-words sm:text-6xl">
                {{ projet.nom }}
            </h1>
            <p
                class="mt-5 max-w-3xl text-xl leading-snug font-medium sm:text-2xl"
            >
                {{ projet.accroche }}
            </p>
        </header>

        <div
            class="mt-10 grid gap-8 lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-x-12 lg:gap-y-14"
        >
            <Galerie :photos="projet.photos" :alt="projet.nom" />

            <BlocAvancement
                :niveau="projet.avancement"
                :etat="projet.etat"
                class="self-start"
            />

            <section>
                <h2 class="text-lg titre">{{ t('projet.presentation') }}</h2>
                <div
                    class="mt-5 max-w-2xl space-y-5 text-base leading-relaxed sm:text-lg"
                >
                    <p v-for="(p, i) in projet.description" :key="i">
                        {{ p }}
                    </p>
                </div>
                <a
                    v-if="projet.lien"
                    :href="projet.lien"
                    target="_blank"
                    rel="noopener"
                    class="mt-8 inline-flex h-12 items-center gap-2 bg-ink px-6 text-xs font-semibold tracking-[0.14em] text-white uppercase hover:bg-gris-700"
                >
                    {{ t('projet.lien') }}
                    <ArrowUpRight class="size-4" />
                </a>
            </section>

            <aside>
                <h2 class="mb-4 text-lg titre">{{ t('projet.infos') }}</h2>
                <dl class="divide-y divide-gris-200 border-y border-gris-200">
                    <div
                        v-for="i in infos"
                        :key="i.libelle"
                        class="flex items-baseline justify-between gap-6 py-3 text-sm"
                    >
                        <dt class="shrink-0 text-gris-600">{{ i.libelle }}</dt>
                        <dd class="text-right font-semibold">{{ i.valeur }}</dd>
                    </div>
                    <div v-if="projet.technologies.length" class="py-4">
                        <dt class="text-sm text-gris-600">
                            {{ t('projet.technologies') }}
                        </dt>
                        <dd class="mt-3 flex flex-wrap gap-1.5">
                            <span
                                v-for="techno in projet.technologies"
                                :key="techno"
                                class="bg-gris-100 px-2.5 py-1 text-xs font-medium"
                                >{{ techno }}</span
                            >
                        </dd>
                    </div>
                </dl>
            </aside>
        </div>
    </article>

    <section
        v-if="autres.length"
        class="mx-auto mt-20 max-w-6xl border-t border-gris-200 px-4 pt-12 sm:px-6"
    >
        <EnTeteSection
            :titre="t('projet.autres')"
            accent="jaune"
            :lien="{ href: retour.href, libelle: t('commun.voir_tout') }"
        />
        <div class="mt-8 grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
            <CarteProjet v-for="p in autres" :key="p.slug" :projet="p" />
        </div>
    </section>
    <div class="h-24" aria-hidden="true" />
</template>
