<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { ArrowLeft, ArrowRight, ClipboardCheck } from '@lucide/vue';
import { useTextes } from '@/composables/useTextes';

const props = defineProps<{
    test: {
        id: number;
        titre: string;
        intro: string | null;
        duree_minutes: number | null;
        questions: number;
        seuil: number;
        essais_max: number;
        essais_utilises: number;
        langues: string[];
        langue: string;
    };
    tentatives: {
        id: number;
        rendue_le: string | null;
        pourcentage: number | null;
        bonnes: number | null;
        total: number | null;
        url: string;
    }[];
    blocage: string | null;
    offre: string;
    liens: { candidature: string; commencer: string };
    textes: Record<string, unknown>;
}>();

const { t, date } = useTextes(() => props.textes);
const form = useForm({ langue: props.test.langue });
const erreurs = computed(
    () => form.errors as Record<string, string | undefined>,
);

function commencer() {
    if (window.confirm(t('test.commencer_confirmer'))) {
        form.post(props.liens.commencer);
    }
}
</script>

<template>
    <Head :title="test.titre" />

    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6 sm:py-14">
        <Link
            :href="liens.candidature"
            class="inline-flex items-center gap-2 text-xs font-semibold tracking-[0.12em] text-gris-600 uppercase hover:text-ink"
        >
            <ArrowLeft class="size-4" aria-hidden="true" />
            {{ t('test.retour') }}
        </Link>

        <p class="mt-6 surtitre text-gris-600">{{ offre }}</p>
        <h1 class="mt-3 flex items-start gap-3 text-3xl titre sm:text-4xl">
            <ClipboardCheck class="mt-1 size-8 shrink-0" aria-hidden="true" />
            {{ test.titre }}
        </h1>
        <p
            v-if="test.intro"
            class="mt-6 leading-relaxed whitespace-pre-line text-gris-700"
        >
            {{ test.intro }}
        </p>

        <dl
            class="mt-8 grid grid-cols-2 gap-px border border-gris-200 bg-gris-200 sm:grid-cols-4"
        >
            <div
                v-for="(v, i) in [
                    t('test.questions', { n: test.questions }),
                    test.duree_minutes
                        ? t('test.duree', { n: test.duree_minutes })
                        : t('test.sans_limite'),
                    t('test.seuil', { n: test.seuil }),
                    t('test.essais', {
                        utilises: test.essais_utilises,
                        max: test.essais_max,
                    }),
                ]"
                :key="i"
                class="bg-white p-4 text-sm font-semibold"
            >
                {{ v }}
            </div>
        </dl>

        <ul class="mt-6 space-y-1 text-sm text-gris-700">
            <li>{{ t('test.regle') }}</li>
            <li v-if="test.duree_minutes">{{ t('test.regle_chrono') }}</li>
        </ul>

        <p
            v-if="blocage"
            class="mt-8 border-l-4 border-rouge bg-gris-50 px-5 py-4 font-semibold"
        >
            {{ t(`test.blocage.${blocage}`) }}
        </p>
        <form
            v-else
            class="mt-8 flex flex-wrap items-end gap-3"
            @submit.prevent="commencer"
        >
            <div v-if="test.langues.length > 1">
                <label
                    for="langue"
                    class="mb-1.5 block text-sm font-semibold"
                    >{{ t('test.langue') }}</label
                >
                <select id="langue" v-model="form.langue" class="champ w-48">
                    <option v-for="l in test.langues" :key="l" :value="l">
                        {{ t(`langues.${l}`) }}
                    </option>
                </select>
            </div>
            <button
                type="submit"
                class="bouton-jaune h-11"
                :disabled="form.processing"
            >
                {{ t('test.commencer') }}
                <ArrowRight class="size-4" aria-hidden="true" />
            </button>
        </form>
        <p v-if="erreurs.test" class="mt-2 text-sm font-medium text-rouge">
            {{ erreurs.test }}
        </p>

        <section v-if="tentatives.length" class="mt-12">
            <h2 class="text-lg titre">{{ t('test.tentatives') }}</h2>
            <ul class="mt-3 divide-y divide-gris-200 border border-gris-200">
                <li v-for="x in tentatives" :key="x.id">
                    <Link
                        :href="x.url"
                        class="flex items-center justify-between gap-4 px-5 py-3 text-sm hover:bg-gris-50"
                    >
                        <span>
                            {{
                                x.rendue_le
                                    ? date(x.rendue_le, true)
                                    : t('test.tentative_en_cours')
                            }}
                        </span>
                        <span class="font-semibold">
                            <template v-if="x.rendue_le">
                                {{
                                    t('test.score', {
                                        bonnes: x.bonnes ?? 0,
                                        total: x.total ?? 0,
                                    })
                                }}
                                · {{ x.pourcentage }} %
                            </template>
                            <template v-else>{{
                                t('test.reprendre')
                            }}</template>
                        </span>
                    </Link>
                </li>
            </ul>
        </section>
    </section>
</template>
