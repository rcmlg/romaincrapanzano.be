<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowUpRight } from '@lucide/vue';
import { useSite } from '@/composables/useSite';

const { t, brut, asset, contacts } = useSite();

const accents = ['bg-ink', 'bg-jaune', 'bg-rouge'];
</script>

<template>
    <Head :title="t('holding.titre')" />

    <section
        class="mx-auto grid max-w-6xl gap-12 px-4 pt-10 sm:px-6 sm:pt-14 lg:grid-cols-[minmax(0,1fr)_320px] lg:gap-20"
    >
        <div>
            <p class="surtitre text-gris-600">{{ t('holding.titre') }}</p>
            <h1 class="mt-4 text-3xl titre sm:text-5xl">
                {{ t('holding.accroche') }}
            </h1>

            <div class="mt-10 max-w-2xl border-l-4 border-jaune bg-gris-50 p-6">
                <h2 class="text-sm titre">{{ t('holding.statut_titre') }}</h2>
                <p class="mt-2 leading-relaxed text-gris-700">
                    {{ t('holding.statut_texte') }}
                </p>
            </div>

            <div class="mt-10 max-w-2xl space-y-6 text-lg leading-relaxed">
                <p
                    v-for="(p, i) in brut<string[]>('holding.paragraphes')"
                    :key="i"
                >
                    {{ p }}
                </p>
            </div>
        </div>

        <div class="order-first lg:order-none">
            <img
                :src="asset('brand/logo-vertical.svg')"
                alt="Crapanzano Martin"
                class="w-48 sm:w-64 lg:w-full"
                width="712"
                height="520"
            />
        </div>
    </section>

    <section class="mx-auto my-20 max-w-6xl px-4 sm:my-24 sm:px-6">
        <h2 class="text-2xl titre">{{ t('holding.principes_titre') }}</h2>
        <ul
            class="mt-8 grid gap-px border border-gris-200 bg-gris-200 md:grid-cols-3"
        >
            <li
                v-for="(p, i) in brut<{ titre: string; texte: string }[]>(
                    'holding.principes',
                )"
                :key="i"
                class="bg-white p-6 sm:p-8"
            >
                <span
                    :class="['block size-4', accents[i % accents.length]]"
                    aria-hidden="true"
                />
                <h3 class="mt-6 text-lg titre">{{ p.titre }}</h3>
                <p class="mt-2 text-gris-600">{{ p.texte }}</p>
            </li>
        </ul>
    </section>

    <section
        v-if="contacts.length"
        class="mx-auto mb-20 max-w-6xl px-4 sm:mb-24 sm:px-6"
    >
        <div
            class="flex flex-col gap-6 bg-ink p-8 text-white sm:p-12 md:flex-row md:items-center md:justify-between"
        >
            <div class="max-w-xl">
                <h2 class="text-2xl titre">{{ t('holding.contact_titre') }}</h2>
                <p class="mt-3 text-gris-300">
                    {{ t('holding.contact_texte') }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a
                    v-for="(c, i) in contacts"
                    :key="c.href"
                    :href="c.href"
                    :target="c.externe ? '_blank' : undefined"
                    :rel="c.externe ? 'noopener' : undefined"
                    :class="[
                        'inline-flex h-12 items-center gap-2 px-6 text-xs font-semibold tracking-[0.14em] uppercase',
                        i === 0
                            ? 'bg-jaune text-ink'
                            : 'border border-white hover:bg-white hover:text-ink',
                    ]"
                >
                    {{ c.externe ? c.libelle : t('holding.email') }}
                    <ArrowUpRight class="size-4" />
                </a>
            </div>
        </div>
    </section>
</template>
