<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, ArrowUpRight } from '@lucide/vue';
import { computed } from 'vue';
import Bandeau from '@/components/site/accueil/Bandeau.vue';
import Chiffres from '@/components/site/accueil/Chiffres.vue';
import HeroAccueil from '@/components/site/accueil/HeroAccueil.vue';
import IndexProjets from '@/components/site/accueil/IndexProjets.vue';
import SectionAvancement from '@/components/site/accueil/SectionAvancement.vue';
import SectionPro from '@/components/site/accueil/SectionPro.vue';
import Badge from '@/components/site/Badge.vue';
import Jauge from '@/components/site/Jauge.vue';
import Photo from '@/components/site/Photo.vue';
import { useSite } from '@/composables/useSite';
import type { ProjetCarte, SecteurResume } from '@/types/site';

const props = defineProps<{
    une: ProjetCarte | null;
    bandeau: ProjetCarte[];
    pro: ProjetCarte[];
    perso: ProjetCarte[];
    secteurs: SecteurResume[];
    chiffres: { projets: number; pro: number; perso: number; secteurs: number };
}>();

const { t, stade, periode, liens } = useSite();

const chiffres = computed(() => [
    { valeur: props.chiffres.projets, libelle: t('accueil.chiffres_projets') },
    { valeur: props.chiffres.pro, libelle: t('accueil.chiffres_pro') },
    { valeur: props.chiffres.perso, libelle: t('accueil.chiffres_perso') },
    {
        valeur: props.chiffres.secteurs,
        libelle: t('accueil.chiffres_secteurs'),
        accent: true,
    },
]);
</script>

<template>
    <Head :title="t('accueil.titre')" />

    <HeroAccueil :une="une" />

    <Bandeau v-if="bandeau.length" :projets="bandeau" />

    <section
        v-if="une"
        id="a-la-une"
        class="mx-auto max-w-6xl scroll-mt-24 px-4 pt-20 sm:px-6 sm:pt-28"
    >
        <p v-reveal class="surtitre text-gris-500">
            (01) · {{ t('accueil.a_la_une') }}
        </p>

        <Link
            :href="une.url"
            class="group mt-8 grid gap-8 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:gap-14"
        >
            <div class="relative">
                <div v-reveal class="rideau">
                    <Photo
                        :photo="une.photos[0]"
                        :alt="une.nom"
                        entiere
                        :class="
                            une.photos[0]?.src
                                ? 'aspect-[16/10]'
                                : 'aspect-[4/5] sm:aspect-[4/3] lg:aspect-[4/5]'
                        "
                    >
                        <div class="absolute top-4 left-4 flex gap-1.5">
                            <Badge>{{ t(`secteurs.${une.secteur}`) }}</Badge>
                            <Badge v-if="une.brouillon" variante="jaune">
                                {{ t('apercu.brouillon') }}
                            </Badge>
                        </div>
                    </Photo>
                </div>
                <span
                    class="absolute right-4 -bottom-6 flex rounded-full bg-white p-2 sm:-bottom-8 sm:p-3"
                >
                    <Jauge :niveau="une.avancement" taille="lg" />
                </span>
            </div>

            <div class="flex flex-col justify-end pt-4 lg:pt-0">
                <p v-reveal class="surtitre text-gris-500">
                    {{ t(`categories.${une.categorie}`) }}
                </p>
                <h2 class="mt-4 text-4xl titre leading-[0.95] sm:text-6xl">
                    <span v-reveal class="ligne"
                        ><span
                            class="decoration-[3px] underline-offset-8 group-hover:underline"
                            >{{ une.nom }}</span
                        ></span
                    >
                </h2>
                <p v-reveal="100" class="mt-6 text-xl titre text-rouge">
                    {{ stade(une.avancement)?.libelle }}
                    <template v-if="une.etat !== 'actif'">
                        · {{ t(`etats.${une.etat}`) }}
                    </template>
                </p>
                <p
                    v-reveal="150"
                    class="mt-4 text-2xl leading-snug font-medium sm:text-3xl"
                >
                    {{ une.accroche }}
                </p>
                <div
                    v-reveal="200"
                    class="mt-8 flex items-center justify-between gap-4 border-t border-ink pt-5"
                >
                    <span class="text-sm text-gris-500">{{
                        periode(une)
                    }}</span>
                    <span
                        class="inline-flex items-center gap-3 text-xs font-semibold tracking-[0.14em] uppercase"
                    >
                        {{ t('commun.voir_projet') }}
                        <span
                            class="flex size-11 items-center justify-center rounded-full bg-ink text-white transition-transform duration-500 group-hover:-rotate-45"
                        >
                            <ArrowRight class="size-4" />
                        </span>
                    </span>
                </div>
            </div>
        </Link>

        <Chiffres :chiffres="chiffres" class="mt-24 sm:mt-32" />
    </section>

    <section v-else class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
        <h2 v-reveal class="text-3xl titre sm:text-5xl">
            {{ t('accueil.vide_titre') }}
        </h2>
        <p v-reveal="100" class="mt-5 max-w-md text-lg text-gris-600">
            {{ t('accueil.vide_texte') }}
        </p>
    </section>

    <div v-if="pro.length" class="mt-8 sm:mt-16">
        <SectionPro :projets="pro" />
    </div>

    <SectionAvancement />

    <section
        v-if="perso.length"
        class="mx-auto max-w-6xl px-4 pt-20 sm:px-6 sm:pt-28"
    >
        <div
            class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <p v-reveal class="surtitre text-gris-500">
                    (04) · {{ String(perso.length).padStart(2, '0') }}
                    {{ t('accueil.chiffres_projets') }}
                </p>
                <h2 class="mt-4 text-4xl titre leading-[0.95] sm:text-6xl">
                    <span v-reveal class="ligne"
                        ><span>{{ t('accueil.perso_titre') }}</span></span
                    >
                </h2>
                <p
                    v-reveal="100"
                    class="mt-4 max-w-md text-gris-600 sm:text-lg"
                >
                    {{ t('accueil.perso_intro') }}
                </p>
            </div>
            <Link
                :href="liens.perso"
                class="group inline-flex shrink-0 items-center gap-2 text-xs font-semibold tracking-[0.14em] uppercase"
            >
                {{ t('commun.voir_tout') }}
                <ArrowRight
                    class="size-4 transition-transform group-hover:translate-x-1"
                />
            </Link>
        </div>
        <IndexProjets :projets="perso" class="mt-10" />
    </section>

    <section
        v-if="secteurs.length"
        class="mx-auto max-w-6xl px-4 pt-20 sm:px-6 sm:pt-28"
    >
        <p v-reveal class="surtitre text-gris-500">
            (05) · {{ t('accueil.secteurs_titre') }}
        </p>
        <ul class="mt-8">
            <li v-for="(s, i) in secteurs" :key="s.cle" v-reveal="i * 60">
                <Link
                    :href="s.url"
                    class="group flex items-center justify-between gap-6 border-b border-gris-200 py-4 sm:py-5"
                >
                    <span class="flex min-w-0 items-start gap-2">
                        <span
                            class="text-[length:clamp(1.5rem,6vw,5rem)] titre leading-[1.05] transition-colors duration-300 sm:texte-contour sm:group-hover:text-ink"
                            >{{ t(`secteurs.${s.cle}`) }}</span
                        >
                        <sup
                            class="mt-1 text-sm font-semibold text-gris-500 tabular-nums sm:mt-2 sm:text-lg"
                            >{{ s.nombre }}</sup
                        >
                    </span>
                    <span class="flex shrink-0 items-center gap-5">
                        <span
                            class="hidden max-w-56 text-right text-sm text-gris-500 lg:block"
                            >{{ s.noms.join(', ') }}</span
                        >
                        <ArrowUpRight
                            class="size-5 transition-transform duration-500 group-hover:rotate-45 sm:size-8"
                        />
                    </span>
                </Link>
            </li>
        </ul>
    </section>

    <section v-if="une" class="mx-auto max-w-6xl px-4 py-24 sm:px-6 sm:py-36">
        <Link
            :href="liens.projets"
            class="group grid items-end gap-8 md:grid-cols-[minmax(0,1fr)_auto]"
        >
            <div>
                <h2
                    class="text-[length:clamp(2.5rem,9vw,7.5rem)] titre leading-[0.95]"
                >
                    <span v-reveal class="ligne"
                        ><span>{{ t('accueil.fin_titre') }}</span></span
                    >
                </h2>
                <p v-reveal="100" class="mt-6 max-w-md text-lg text-gris-600">
                    {{ t('accueil.fin_texte') }}
                </p>
            </div>
            <span
                v-reveal="200"
                class="flex size-36 shrink-0 flex-col items-center justify-center gap-2 rounded-full bg-ink text-center text-white sm:size-48"
            >
                <ArrowRight
                    class="size-7 transition-transform duration-500 group-hover:-rotate-45"
                />
                <span
                    class="max-w-[7rem] text-[11px] font-semibold tracking-[0.14em] uppercase"
                    >{{ t('accueil.fin_lien') }}</span
                >
            </span>
        </Link>
    </section>
</template>
