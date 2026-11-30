<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowUpRight, Check, Copy, Download, X } from '@lucide/vue';
import { computed, onUnmounted, ref } from 'vue';
import CarteLogo from '@/components/site/charte/CarteLogo.vue';
import SchemaEspace from '@/components/site/charte/SchemaEspace.vue';
import EnTeteSection from '@/components/site/EnTeteSection.vue';
import Jauge from '@/components/site/Jauge.vue';
import { useSite } from '@/composables/useSite';
import type { CouleurCharte, LogoCharte, TextesCharte } from '@/types/site';

const props = defineProps<{
    textes: TextesCharte;
    logos: LogoCharte[];
    couleurs: CouleurCharte[];
    archive: string;
}>();

const { asset, jauge, contacts } = useSite();

const c = computed(() => props.textes);
const annee = new Date().getFullYear();

const sections = computed(() => [
    { id: 'logo', libelle: c.value.logo.titre },
    { id: 'symbole', libelle: c.value.symbole.titre },
    { id: 'espace', libelle: c.value.espace.titre },
    { id: 'couleurs', libelle: c.value.couleurs.titre },
    { id: 'typographie', libelle: c.value.typographie.titre },
    { id: 'regles', libelle: c.value.regles.titre },
    { id: 'protection', libelle: c.value.protection.titre },
]);

const parGroupe = (groupe: LogoCharte['groupe']) =>
    props.logos.filter((l) => l.groupe === groupe);

const GRAISSES = [400, 500, 600, 700];

const ERREURS: {
    cle: string;
    fond: string;
    image: string;
    style: Record<string, string>;
}[] = [
    {
        cle: 'etirer',
        fond: 'bg-gris-50',
        image: 'brand/symbole.svg',
        style: { transform: 'scaleX(1.6)' },
    },
    {
        cle: 'incliner',
        fond: 'bg-gris-50',
        image: 'brand/symbole.svg',
        style: { transform: 'rotate(-24deg)' },
    },
    {
        cle: 'recolorer',
        fond: 'bg-gris-50',
        image: 'brand/symbole.svg',
        style: { filter: 'invert(0.45) hue-rotate(150deg) saturate(3)' },
    },
    {
        cle: 'effets',
        fond: 'bg-gris-50',
        image: 'brand/symbole.svg',
        style: { filter: 'drop-shadow(6px 8px 4px rgb(0 0 0 / 0.55))' },
    },
    {
        cle: 'contraste',
        fond: 'bg-gris-700',
        image: 'brand/symbole.svg',
        style: {},
    },
    {
        cle: 'recadrer',
        fond: 'bg-gris-50',
        image: 'brand/symbole.svg',
        style: { transform: 'translate(38%, 30%) scale(2.1)' },
    },
];

function rvb(hex: string): string {
    return [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16)).join(', ');
}

const copiee = ref('');
let minuterie: ReturnType<typeof setTimeout> | undefined;

async function copier(hex: string) {
    try {
        await navigator.clipboard.writeText(hex);
    } catch {
        return;
    }

    copiee.value = hex;
    clearTimeout(minuterie);
    minuterie = setTimeout(() => (copiee.value = ''), 2000);
}

onUnmounted(() => clearTimeout(minuterie));
</script>

<template>
    <Head :title="c.titre" />

    <section class="bg-ink text-white">
        <div
            class="mx-auto grid max-w-6xl gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[minmax(0,1fr)_300px] lg:items-center"
        >
            <div>
                <p class="surtitre text-gris-400">{{ c.surtitre }}</p>
                <h1
                    class="mt-5 text-[1.65rem] titre break-words sm:text-6xl lg:text-7xl"
                >
                    {{ c.titre }}
                </h1>
                <p
                    class="mt-6 max-w-xl text-lg leading-relaxed text-gris-300 sm:text-xl"
                >
                    {{ c.intro }}
                </p>
                <a
                    :href="asset(archive)"
                    download
                    class="mt-10 inline-flex min-h-14 items-center gap-4 bg-jaune px-6 py-3 text-ink hover:brightness-95"
                >
                    <Download class="size-5 shrink-0" aria-hidden="true" />
                    <span>
                        <span
                            class="block text-xs font-semibold tracking-[0.14em] uppercase"
                            >{{ c.telecharger }}</span
                        >
                        <span class="block text-xs">{{
                            c.telecharger_detail
                        }}</span>
                    </span>
                </a>
            </div>
            <img
                :src="asset('brand/symbole-sur-noir-B-blanc.svg')"
                alt=""
                class="mx-auto hidden w-full lg:block"
                width="512"
                height="512"
            />
        </div>
        <div class="grid h-2 grid-cols-3" aria-hidden="true">
            <span class="bg-white" />
            <span class="bg-jaune" />
            <span class="bg-rouge" />
        </div>
    </section>

    <nav
        :aria-label="c.sommaire"
        class="border-b border-gris-200 bg-white lg:sticky lg:top-20 lg:z-30"
    >
        <ul
            class="mx-auto no-scrollbar flex max-w-6xl gap-7 overflow-x-auto px-4 sm:px-6"
        >
            <li v-for="s in sections" :key="s.id" class="shrink-0">
                <a
                    :href="`#${s.id}`"
                    class="flex h-14 items-center text-xs font-semibold text-gris-600 hover:text-ink"
                    >{{ s.libelle }}</a
                >
            </li>
        </ul>
    </nav>

    <div
        class="mx-auto max-w-6xl space-y-24 px-4 py-16 sm:space-y-32 sm:px-6 sm:py-24"
    >
        <section id="logo" class="scroll-mt-40">
            <EnTeteSection
                :titre="c.logo.titre"
                :intro="c.logo.intro"
                accent="ink"
            />
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                <CarteLogo
                    v-for="l in parGroupe('logo')"
                    :key="l.cle"
                    :logo="l"
                    :nom="c.logo[l.cle] ?? l.cle"
                    :gabarit="c.telecharger_format"
                />
            </div>
        </section>

        <section id="symbole" class="scroll-mt-40">
            <EnTeteSection
                :titre="c.symbole.titre"
                :intro="c.symbole.intro"
                accent="jaune"
            />
            <div class="mt-8 grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3">
                <CarteLogo
                    v-for="l in parGroupe('symbole')"
                    :key="l.cle"
                    :logo="l"
                    :nom="c.symbole[l.cle] ?? l.cle"
                    :gabarit="c.telecharger_format"
                />
            </div>

            <div
                class="mt-10 grid gap-8 border-t-2 border-ink bg-gris-50 p-6 sm:p-10 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center"
            >
                <div class="max-w-xl">
                    <h3 class="text-lg titre">{{ c.jauge.titre }}</h3>
                    <p class="mt-3 leading-relaxed text-gris-700">
                        {{ c.jauge.texte }}
                    </p>
                </div>
                <div class="flex items-end gap-3 sm:gap-5" aria-hidden="true">
                    <Jauge
                        v-for="n in jauge.niveaux"
                        :key="n.niveau"
                        :niveau="n.niveau"
                        taille="md"
                    />
                </div>
            </div>
        </section>

        <section id="espace" class="scroll-mt-40">
            <EnTeteSection
                :titre="c.espace.titre"
                :intro="c.espace.intro"
                accent="rouge"
            />
            <div
                class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)]"
            >
                <SchemaEspace
                    :image="asset('brand/logo-horizontal.svg')"
                    :dimensions="[1121, 360]"
                    :zone="[55, 55, 1034, 250]"
                    :marge="62.5"
                    :alt="c.espace.alt_logo"
                />
                <SchemaEspace
                    :image="asset('brand/symbole.svg')"
                    :dimensions="[512, 512]"
                    :zone="[56, 56, 400, 400]"
                    :marge="100"
                    :alt="c.espace.alt_symbole"
                />
            </div>
            <h3 class="mt-12 text-base titre">{{ c.espace.taille_titre }}</h3>
            <dl
                class="mt-4 grid divide-y divide-gris-200 border-y border-gris-200 sm:grid-cols-3 sm:divide-x sm:divide-y-0"
            >
                <div
                    v-for="taille in c.espace.tailles"
                    :key="taille.nom"
                    class="py-5 sm:px-6 sm:first:pl-0"
                >
                    <dt class="text-sm text-gris-600">{{ taille.nom }}</dt>
                    <dd class="mt-1 font-semibold">{{ taille.valeur }}</dd>
                </div>
            </dl>
        </section>

        <section id="couleurs" class="scroll-mt-40">
            <EnTeteSection
                :titre="c.couleurs.titre"
                :intro="c.couleurs.intro"
                accent="jaune"
            />
            <div class="mt-8 grid grid-cols-2 lg:grid-cols-4">
                <button
                    v-for="couleur in couleurs"
                    :key="couleur.hex"
                    type="button"
                    :aria-label="c.couleurs.copier.replace(':hex', couleur.hex)"
                    :class="[
                        'group flex aspect-square flex-col justify-between border border-gris-200 p-4 text-left sm:p-6',
                        couleur.texte === 'clair' ? 'text-white' : 'text-ink',
                    ]"
                    :style="{ backgroundColor: couleur.hex }"
                    @click="copier(couleur.hex)"
                >
                    <span class="flex justify-end">
                        <Check
                            v-if="copiee === couleur.hex"
                            class="size-5"
                            aria-hidden="true"
                        />
                        <Copy v-else class="size-5" aria-hidden="true" />
                    </span>
                    <span>
                        <span class="block text-base titre sm:text-xl">{{
                            c.couleurs[couleur.cle]
                        }}</span>
                        <span class="mt-2 block text-sm font-semibold">{{
                            copiee === couleur.hex
                                ? c.couleurs.copie
                                : couleur.hex
                        }}</span>
                        <span class="block text-xs sm:text-sm"
                            >RGB {{ rvb(couleur.hex) }}</span
                        >
                    </span>
                </button>
            </div>
            <p class="sr-only" role="status">
                {{ copiee ? `${c.couleurs.copie} : ${copiee}` : '' }}
            </p>
        </section>

        <section id="typographie" class="scroll-mt-40">
            <EnTeteSection
                :titre="c.typographie.titre"
                :intro="c.typographie.intro"
                accent="ink"
            />
            <div class="mt-8 border-t-2 border-ink">
                <p
                    class="border-b border-gris-200 py-10 text-2xl titre sm:text-5xl"
                >
                    {{ c.typographie.exemple }}
                </p>
                <ul>
                    <li
                        v-for="(graisse, i) in GRAISSES"
                        :key="graisse"
                        class="flex items-baseline justify-between gap-6 border-b border-gris-200 py-5"
                    >
                        <span
                            class="text-2xl sm:text-4xl"
                            :style="{ fontWeight: graisse }"
                            >Poppins</span
                        >
                        <span class="text-right text-sm text-gris-600"
                            >{{ c.typographie.graisses[i] }} ·
                            {{ graisse }}</span
                        >
                    </li>
                </ul>
            </div>
            <p class="mt-5 max-w-3xl text-sm text-gris-600">
                {{ c.typographie.licence }}
            </p>
        </section>

        <section id="regles" class="scroll-mt-40">
            <EnTeteSection :titre="c.regles.titre" accent="rouge" />

            <h3 class="mt-8 text-base titre">{{ c.regles.faire_titre }}</h3>
            <ul class="mt-4 grid gap-x-10 border-t border-ink sm:grid-cols-2">
                <li
                    v-for="regle in c.regles.faire"
                    :key="regle"
                    class="flex gap-3 border-b border-gris-200 py-4"
                >
                    <Check class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                    {{ regle }}
                </li>
            </ul>

            <h3 class="mt-12 text-base titre">{{ c.regles.eviter_titre }}</h3>
            <ul class="mt-4 grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3">
                <li v-for="erreur in ERREURS" :key="erreur.cle">
                    <div
                        :class="[
                            'flex aspect-[4/3] items-center justify-center overflow-hidden border-b-4 border-rouge',
                            erreur.fond,
                        ]"
                    >
                        <img
                            :src="asset(erreur.image)"
                            alt=""
                            class="w-2/5"
                            :style="erreur.style"
                            width="512"
                            height="512"
                            loading="lazy"
                        />
                    </div>
                    <p class="mt-3 flex gap-2 text-sm font-medium">
                        <X
                            class="mt-0.5 size-4 shrink-0 text-rouge"
                            aria-hidden="true"
                        />
                        {{ c.regles.eviter[erreur.cle] }}
                    </p>
                </li>
            </ul>
        </section>
    </div>

    <section id="protection" class="scroll-mt-36 bg-gris-50">
        <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24">
            <div
                class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] lg:gap-16"
            >
                <div>
                    <h2 class="text-2xl titre sm:text-4xl">
                        {{ c.protection.titre }}
                    </h2>
                    <p class="mt-6 border-l-4 border-jaune pl-4 font-semibold">
                        {{
                            c.protection.mention.replace(
                                ':annee',
                                String(annee),
                            )
                        }}
                    </p>
                </div>
                <div class="space-y-5 text-lg leading-relaxed">
                    <p v-for="p in c.protection.paragraphes" :key="p">
                        {{ p }}
                    </p>
                </div>
            </div>

            <div class="mt-14 grid gap-6 lg:grid-cols-2">
                <div class="border-t-4 border-ink bg-white p-6 sm:p-8">
                    <h3 class="text-base titre">
                        {{ c.protection.autorise_titre }}
                    </h3>
                    <ul class="mt-5 space-y-4">
                        <li
                            v-for="usage in c.protection.autorise"
                            :key="usage"
                            class="flex gap-3"
                        >
                            <Check
                                class="mt-0.5 size-5 shrink-0"
                                aria-hidden="true"
                            />
                            {{ usage }}
                        </li>
                    </ul>
                    <p
                        class="mt-6 border-t border-gris-200 pt-5 text-sm font-semibold"
                    >
                        {{ c.protection.condition }}
                    </p>
                </div>
                <div class="border-t-4 border-rouge bg-white p-6 sm:p-8">
                    <h3 class="text-base titre">
                        {{ c.protection.accord_titre }}
                    </h3>
                    <ul class="mt-5 space-y-4">
                        <li
                            v-for="usage in c.protection.accord"
                            :key="usage"
                            class="flex gap-3"
                        >
                            <X
                                class="mt-0.5 size-5 shrink-0 text-rouge"
                                aria-hidden="true"
                            />
                            {{ usage }}
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mt-8 max-w-3xl space-y-2 text-sm text-gris-600">
                <p>{{ c.protection.autres }}</p>
                <p>{{ c.protection.loi }}</p>
            </div>

            <div
                v-if="contacts.length"
                class="mt-12 flex flex-col gap-6 bg-ink p-8 text-white sm:p-10 md:flex-row md:items-center md:justify-between"
            >
                <div class="max-w-xl">
                    <h3 class="text-xl titre">
                        {{ c.protection.contact_titre }}
                    </h3>
                    <p class="mt-3 text-gris-300">
                        {{ c.protection.contact_texte }}
                    </p>
                </div>
                <a
                    :href="contacts[0].href"
                    :target="contacts[0].externe ? '_blank' : undefined"
                    :rel="contacts[0].externe ? 'noopener' : undefined"
                    class="inline-flex h-12 shrink-0 items-center gap-2 bg-jaune px-6 text-sm font-semibold text-ink"
                >
                    {{ contacts[0].libelle }}
                    <ArrowUpRight class="size-4" aria-hidden="true" />
                </a>
            </div>
        </div>
    </section>
</template>
