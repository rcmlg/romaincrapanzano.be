<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    CircleCheck,
    CircleDashed,
    CircleX,
    Lock,
    Send,
} from '@lucide/vue';
import BadgeCandidature from '@/components/recrutement/BadgeCandidature.vue';
import { useTextes } from '@/composables/useTextes';
import type {
    LigneReponse,
    MessageCandidature,
    TestCandidature,
} from '@/types/recrutement';

const props = defineProps<{
    candidature: {
        id: number;
        statut: string;
        offre: {
            titre: string;
            type: string;
            recruteur: string;
            url: string | null;
        };
        envoyee_le: string;
        peut_ecrire: boolean;
        peut_retirer: boolean;
        cloturee_le: string | null;
        suppression_le: string | null;
    };
    tests: TestCandidature[];
    messages: MessageCandidature[];
    reponses: LigneReponse[];
    liens: { dossier: string; message: string; retrait: string };
    textes: Record<string, unknown>;
}>();

const { t, date } = useTextes(() => props.textes);
const form = useForm({ contenu: '' });

function ecrire() {
    form.post(props.liens.message, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function retirer() {
    if (window.confirm(t('candidature.retirer_confirmer'))) {
        router.post(props.liens.retrait, {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="candidature.offre.titre" />

    <section class="mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-14">
        <Link
            :href="liens.dossier"
            class="inline-flex items-center gap-2 text-xs font-semibold tracking-[0.12em] text-gris-600 uppercase hover:text-ink"
        >
            <ArrowLeft class="size-4" aria-hidden="true" />
            {{ t('candidature.retour') }}
        </Link>

        <div class="mt-6 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="surtitre text-gris-600">
                    {{ t(`types.${candidature.offre.type}`) }} ·
                    {{ candidature.offre.recruteur }}
                </p>
                <h1 class="mt-3 text-3xl titre sm:text-4xl">
                    <Link
                        v-if="candidature.offre.url"
                        :href="candidature.offre.url"
                        class="hover:underline"
                        >{{ candidature.offre.titre }}</Link
                    >
                    <template v-else>{{ candidature.offre.titre }}</template>
                </h1>
                <p class="mt-2 text-sm text-gris-600">
                    {{
                        t('candidature.envoyee_le', {
                            date: date(candidature.envoyee_le),
                        })
                    }}
                </p>
            </div>
            <BadgeCandidature
                :statut="candidature.statut"
                :libelle="t(`statuts.${candidature.statut}`)"
            />
        </div>

        <p
            :class="[
                'mt-6 border-l-4 bg-gris-50 px-5 py-4',
                candidature.statut === 'acceptee'
                    ? 'border-ink'
                    : candidature.statut === 'refusee'
                      ? 'border-rouge'
                      : 'border-jaune',
            ]"
        >
            {{ t(`statuts_texte.${candidature.statut}`) }}
            <span
                v-if="candidature.suppression_le"
                class="mt-1 block text-xs text-gris-600"
            >
                {{
                    t('candidature.suppression', {
                        date: date(candidature.suppression_le),
                    })
                }}
            </span>
        </p>

        <section v-if="tests.length" class="mt-12">
            <h2 class="text-xl titre">{{ t('candidature.tests_titre') }}</h2>
            <p class="mt-1 text-sm text-gris-600">
                {{ t('candidature.tests_intro') }}
            </p>
            <ul class="mt-4 divide-y divide-gris-200 border border-gris-200">
                <li
                    v-for="test in tests"
                    :key="test.id"
                    class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center"
                >
                    <component
                        :is="
                            test.reussi === true
                                ? CircleCheck
                                : test.reussi === false
                                  ? CircleX
                                  : CircleDashed
                        "
                        :class="[
                            'size-6 shrink-0',
                            test.reussi === false ? 'text-rouge' : '',
                        ]"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ test.titre }}</p>
                        <p class="text-sm text-gris-600">
                            <template v-if="test.en_cours">{{
                                t('candidature.en_cours')
                            }}</template>
                            <template v-else-if="test.pourcentage !== null">
                                {{
                                    t('candidature.resultat', {
                                        pourcentage: test.pourcentage,
                                    })
                                }}
                                ·
                                {{
                                    test.reussi
                                        ? t('candidature.reussi')
                                        : t('candidature.echoue')
                                }}
                            </template>
                            <template v-else>{{
                                t('candidature.a_passer')
                            }}</template>
                            ·
                            {{
                                t('candidature.essais', {
                                    utilises: test.essais_utilises,
                                    max: test.essais_max,
                                })
                            }}
                        </p>
                    </div>
                    <Link
                        v-if="
                            test.en_cours && typeof test.en_cours === 'string'
                        "
                        :href="test.en_cours"
                        class="bouton-jaune"
                    >
                        {{ t('candidature.continuer') }}
                        <ArrowRight class="size-4" aria-hidden="true" />
                    </Link>
                    <Link
                        v-else-if="test.url"
                        :href="test.url"
                        :class="
                            test.pourcentage === null
                                ? 'bouton-noir'
                                : 'bouton-contour'
                        "
                    >
                        {{
                            test.pourcentage === null
                                ? t('candidature.passer')
                                : t('candidature.voir')
                        }}
                    </Link>
                </li>
            </ul>
        </section>

        <section class="mt-12">
            <h2 class="text-xl titre">{{ t('messages.titre') }}</h2>
            <ol v-if="messages.length" class="mt-4 space-y-3">
                <li
                    v-for="m in messages"
                    :key="m.id"
                    :class="[
                        'max-w-[85%] p-4',
                        m.du_candidat
                            ? 'ml-auto bg-gris-100'
                            : 'border-l-4 border-jaune bg-white shadow-sm',
                    ]"
                >
                    <p class="text-xs font-semibold text-gris-600">
                        {{ m.du_candidat ? t('messages.toi') : m.auteur }} ·
                        {{ date(m.envoye_le, true) }}
                    </p>
                    <p class="mt-1.5 leading-relaxed whitespace-pre-line">
                        {{ m.contenu }}
                    </p>
                </li>
            </ol>
            <p v-else class="mt-4 text-sm text-gris-600">
                {{ t('messages.vide') }}
            </p>

            <form
                v-if="candidature.peut_ecrire"
                class="mt-6"
                @submit.prevent="ecrire"
            >
                <label for="message" class="sr-only">{{
                    t('messages.placeholder')
                }}</label>
                <textarea
                    id="message"
                    v-model="form.contenu"
                    rows="3"
                    maxlength="3000"
                    class="champ"
                    :placeholder="t('messages.placeholder')"
                    required
                />
                <p
                    v-if="form.errors.contenu"
                    class="mt-1 text-xs font-medium text-rouge"
                >
                    {{ form.errors.contenu }}
                </p>
                <button
                    type="submit"
                    class="bouton-noir mt-2"
                    :disabled="form.processing || !form.contenu.trim()"
                >
                    <Send class="size-4" aria-hidden="true" />
                    {{ t('messages.envoyer') }}
                </button>
            </form>
            <p
                v-else
                class="mt-6 flex items-center gap-2 text-sm text-gris-600"
            >
                <Lock class="size-4" aria-hidden="true" />
                {{ t('messages.verrouille') }}
            </p>
        </section>

        <section v-if="reponses.length" class="mt-12">
            <details class="border border-gris-200">
                <summary class="cursor-pointer p-5 text-lg titre">
                    {{ t('candidature.reponses_titre') }}
                </summary>
                <dl class="divide-y divide-gris-200 border-t border-gris-200">
                    <template v-for="(r, i) in reponses" :key="i">
                        <h3
                            v-if="r.type === 'titre'"
                            class="bg-gris-50 px-5 py-3 font-semibold"
                        >
                            {{ r.libelle }}
                        </h3>
                        <div v-else class="px-5 py-4">
                            <dt class="text-sm font-semibold">
                                {{ r.libelle }}
                            </dt>
                            <dd
                                class="mt-1 text-sm whitespace-pre-line text-gris-700"
                            >
                                {{ r.valeur || '—' }}
                            </dd>
                        </div>
                    </template>
                </dl>
            </details>
        </section>

        <div
            v-if="candidature.peut_retirer"
            class="mt-12 border-t border-gris-200 pt-6"
        >
            <button type="button" class="bouton-danger" @click="retirer">
                {{ t('candidature.retirer') }}
            </button>
        </div>
    </section>
</template>
