<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Clock, MapPin, Wallet } from '@lucide/vue';
import { useOffre } from '@/composables/useOffre';
import { useTextes } from '@/composables/useTextes';
import type { OffreCarte } from '@/types/recrutement';

const props = defineProps<{
    offres: OffreCarte[];
    types: string[];
    filtres: { type: string | null };
    dossier: string;
    connecte: boolean;
    textes: Record<string, unknown>;
}>();

const textes = useTextes(() => props.textes);
const { t, date } = textes;
const { salaire, organisation } = useOffre(textes);

const accents = ['bg-ink', 'bg-jaune', 'bg-rouge'];
</script>

<template>
    <Head :title="t('liste.titre')" />

    <section class="mx-auto max-w-6xl px-4 pt-10 sm:px-6 sm:pt-14">
        <p class="surtitre text-gris-600">{{ t('liste.surtitre') }}</p>
        <h1 class="mt-4 max-w-3xl text-3xl titre sm:text-5xl">
            {{ t('liste.titre') }}
        </h1>
        <p class="mt-6 max-w-2xl text-lg leading-relaxed text-gris-700">
            {{ t('liste.intro') }}
        </p>

        <nav
            v-if="types.length > 1"
            class="mt-10 flex flex-wrap gap-2"
            :aria-label="t('liste.surtitre')"
        >
            <Link
                :href="$page.url.split('?')[0]"
                preserve-scroll
                :class="[
                    'inline-flex h-10 items-center border px-4 text-xs font-semibold tracking-[0.1em] uppercase',
                    !filtres.type
                        ? 'border-ink bg-ink text-white'
                        : 'border-gris-300 hover:border-ink',
                ]"
                >{{ t('liste.tous') }}</Link
            >
            <Link
                v-for="type in types"
                :key="type"
                :href="`${$page.url.split('?')[0]}?type=${type}`"
                preserve-scroll
                :class="[
                    'inline-flex h-10 items-center border px-4 text-xs font-semibold tracking-[0.1em] uppercase',
                    filtres.type === type
                        ? 'border-ink bg-ink text-white'
                        : 'border-gris-300 hover:border-ink',
                ]"
                >{{ t(`types.${type}`) }}</Link
            >
        </nav>
    </section>

    <section class="mx-auto mt-8 max-w-6xl px-4 sm:px-6">
        <ul
            v-if="offres.length"
            :class="[
                'grid gap-px border border-gris-200 bg-gris-200',
                offres.length > 1 ? 'md:grid-cols-2' : '',
            ]"
        >
            <li v-for="(o, i) in offres" :key="o.id" class="bg-white">
                <Link
                    :href="o.url"
                    class="group flex h-full flex-col p-6 hover:bg-gris-50 sm:p-8"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            :class="['size-3', accents[i % accents.length]]"
                            aria-hidden="true"
                        />
                        <span
                            class="text-xs font-semibold tracking-[0.12em] uppercase"
                            >{{ t(`types.${o.type}`) }}</span
                        >
                        <span class="text-xs text-gris-500">·</span>
                        <span class="text-xs text-gris-600">{{
                            o.recruteur
                        }}</span>
                    </div>
                    <h2 class="mt-4 text-xl titre sm:text-2xl">
                        {{ o.titre }}
                    </h2>
                    <p class="mt-3 leading-relaxed text-gris-700">
                        {{ o.resume }}
                    </p>
                    <ul class="mt-6 space-y-1.5 text-sm text-gris-700">
                        <li class="flex items-center gap-2">
                            <MapPin
                                class="size-4 shrink-0"
                                aria-hidden="true"
                            />
                            {{
                                [o.lieu, organisation(o)]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </li>
                        <li class="flex items-center gap-2">
                            <Wallet
                                class="size-4 shrink-0"
                                aria-hidden="true"
                            />
                            {{ salaire(o) }}
                        </li>
                        <li v-if="o.ferme_le" class="flex items-center gap-2">
                            <Clock class="size-4 shrink-0" aria-hidden="true" />
                            {{ t('offre.cloture', { date: date(o.ferme_le) }) }}
                        </li>
                    </ul>
                    <p
                        v-if="o.blocage"
                        :class="[
                            'mt-4 text-sm font-semibold',
                            o.blocage === 'bientot'
                                ? 'border-l-4 border-jaune pl-3'
                                : 'text-rouge',
                        ]"
                    >
                        {{
                            t(`offre.blocage.${o.blocage}`, {
                                date: date(o.ouvre_le, true),
                            })
                        }}
                    </p>
                    <span
                        class="mt-auto inline-flex items-center gap-2 pt-6 text-xs font-semibold tracking-[0.12em] uppercase group-hover:underline"
                    >
                        {{ t('liste.voir') }}
                        <ArrowRight class="size-4" aria-hidden="true" />
                    </span>
                </Link>
            </li>
        </ul>
        <div v-else class="border-l-4 border-jaune bg-gris-50 p-8">
            <h2 class="text-xl titre">{{ t('liste.vide') }}</h2>
            <p class="mt-2 text-gris-700">{{ t('liste.vide_texte') }}</p>
        </div>
    </section>

    <section class="mx-auto my-16 max-w-6xl px-4 sm:my-20 sm:px-6">
        <div
            class="flex flex-col gap-6 bg-ink p-8 text-white sm:p-12 md:flex-row md:items-center md:justify-between"
        >
            <div class="max-w-xl">
                <h2 class="text-2xl titre">{{ t('liste.dossier_titre') }}</h2>
                <p class="mt-3 text-gris-300">{{ t('liste.dossier_texte') }}</p>
            </div>
            <Link
                :href="dossier"
                class="inline-flex h-12 items-center gap-2 bg-jaune px-6 text-xs font-semibold tracking-[0.14em] text-ink uppercase"
            >
                {{ t('liste.dossier_bouton') }}
                <ArrowRight class="size-4" aria-hidden="true" />
            </Link>
        </div>
    </section>
</template>
