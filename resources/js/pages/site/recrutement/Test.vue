<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Check,
    CircleCheck,
    CircleX,
    Timer,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useTextes } from '@/composables/useTextes';

type QuestionTest = {
    id: number;
    numero: number;
    texte: string;
    image: string | null;
    options: string[];
    reponse: number | null;
};

const props = defineProps<{
    tentative: {
        id: number;
        titre: string;
        langue: string;
        rendue: boolean;
        automatique: boolean;
        expire_le: string | null;
        maintenant: string;
        bonnes: number | null;
        total: number | null;
        pourcentage: number | null;
        seuil: number;
        essais_restants: number;
    };
    questions: QuestionTest[];
    liens: {
        repondre: string;
        rendre: string;
        test: string;
        candidature: string;
    };
    textes: Record<string, unknown>;
}>();

const { t } = useTextes(() => props.textes);

const choix = ref<Record<number, number | null>>(
    Object.fromEntries(props.questions.map((q) => [q.id, q.reponse])),
);
const index = ref(
    Math.max(
        0,
        props.questions.findIndex((q) => q.reponse === null),
    ),
);
const enregistre = ref<number | null>(null);
const erreur = ref(false);
const envoi = ref(false);

const decalage = new Date(props.tentative.maintenant).getTime() - Date.now();
const restant = ref<number | null>(null);
let minuteur: ReturnType<typeof setInterval> | undefined;

function calculer() {
    if (!props.tentative.expire_le) {
        return;
    }

    restant.value = Math.max(
        0,
        Math.floor(
            (new Date(props.tentative.expire_le).getTime() -
                (Date.now() + decalage)) /
                1000,
        ),
    );

    if (restant.value === 0) {
        clearInterval(minuteur);
        rendre(true);
    }
}

onMounted(() => {
    if (!props.tentative.rendue && props.tentative.expire_le) {
        calculer();
        minuteur = setInterval(calculer, 1000);
    }
});

onBeforeUnmount(() => clearInterval(minuteur));

const chrono = computed(() => {
    if (restant.value === null) {
        return '';
    }

    const m = Math.floor(restant.value / 60);
    const s = restant.value % 60;

    return `${m}:${String(s).padStart(2, '0')}`;
});

const sansReponse = computed(
    () =>
        props.questions.filter(
            (q) =>
                choix.value[q.id] === null || choix.value[q.id] === undefined,
        ).length,
);

const question = computed(() => props.questions[index.value]);

function jetonXsrf(): string {
    const ligne = document.cookie
        .split('; ')
        .find((c) => c.startsWith('XSRF-TOKEN='));

    return ligne ? decodeURIComponent(ligne.split('=')[1]) : '';
}

async function choisir(q: QuestionTest, position: number) {
    const avant = choix.value[q.id];
    choix.value[q.id] = position;
    erreur.value = false;

    try {
        const reponse = await fetch(props.liens.repondre, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': jetonXsrf(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ question: q.id, position }),
        });

        if (reponse.status === 409) {
            router.reload();

            return;
        }

        if (!reponse.ok) {
            throw new Error(String(reponse.status));
        }

        enregistre.value = q.id;
        setTimeout(() => {
            if (enregistre.value === q.id) {
                enregistre.value = null;
            }
        }, 1500);
    } catch {
        choix.value[q.id] = avant;
        erreur.value = true;
    }
}

function rendre(automatique = false) {
    if (envoi.value) {
        return;
    }

    if (!automatique) {
        const message = sansReponse.value
            ? t('test.rendre_confirmer', { n: sansReponse.value })
            : t('test.rendre_confirmer_tout');

        if (!window.confirm(message)) {
            return;
        }
    }

    envoi.value = true;
    router.post(
        props.liens.rendre,
        {},
        { onFinish: () => (envoi.value = false) },
    );
}
</script>

<template>
    <Head :title="tentative.titre" />

    <section
        class="mx-auto max-w-3xl px-4 py-10 sm:px-6 sm:py-14"
        :lang="tentative.langue"
    >
        <template v-if="tentative.rendue">
            <component
                :is="
                    (tentative.pourcentage ?? 0) >= tentative.seuil
                        ? CircleCheck
                        : CircleX
                "
                :class="[
                    'size-10',
                    (tentative.pourcentage ?? 0) >= tentative.seuil
                        ? ''
                        : 'text-rouge',
                ]"
                aria-hidden="true"
            />
            <h1 class="mt-4 text-3xl titre">{{ t('test.rendu_titre') }}</h1>
            <p class="mt-1 text-gris-600">{{ tentative.titre }}</p>
            <p
                v-if="tentative.automatique"
                class="mt-4 border-l-4 border-jaune bg-gris-50 px-4 py-3 text-sm"
            >
                {{ t('test.rendu_auto') }}
            </p>
            <p class="mt-8 text-6xl titre">{{ tentative.pourcentage }} %</p>
            <p class="mt-2 font-semibold">
                {{
                    t('test.score', {
                        bonnes: tentative.bonnes ?? 0,
                        total: tentative.total ?? 0,
                    })
                }}
                ·
                {{
                    (tentative.pourcentage ?? 0) >= tentative.seuil
                        ? t('test.reussi')
                        : t('test.echoue')
                }}
            </p>
            <p
                v-if="tentative.essais_restants > 0"
                class="mt-2 text-sm text-gris-600"
            >
                {{ t('test.encore', { n: tentative.essais_restants }) }}
            </p>
            <div class="mt-10 flex flex-wrap gap-3">
                <Link :href="liens.candidature" class="bouton-noir">
                    {{ t('test.retour_candidature') }}
                </Link>
                <Link :href="liens.test" class="bouton-contour">{{
                    t('test.retour_test')
                }}</Link>
            </div>
        </template>

        <template v-else-if="question">
            <div
                class="sticky top-20 z-10 -mx-4 flex items-center justify-between gap-4 border-b border-gris-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6"
            >
                <p class="min-w-0 truncate text-sm font-semibold">
                    {{ tentative.titre }}
                </p>
                <p
                    v-if="restant !== null"
                    :class="[
                        'flex items-center gap-1.5 font-mono text-lg font-semibold tabular-nums',
                        restant < 60 ? 'text-rouge' : '',
                    ]"
                    role="timer"
                    :aria-label="t('test.temps_restant')"
                >
                    <Timer class="size-5" aria-hidden="true" /> {{ chrono }}
                </p>
            </div>

            <nav
                class="mt-6 flex flex-wrap gap-1.5"
                :aria-label="
                    t('test.question', {
                        n: index + 1,
                        total: questions.length,
                    })
                "
            >
                <button
                    v-for="(q, i) in questions"
                    :key="q.id"
                    type="button"
                    :class="[
                        'size-9 text-xs font-semibold',
                        i === index
                            ? 'bg-ink text-white'
                            : choix[q.id] !== null && choix[q.id] !== undefined
                              ? 'bg-jaune'
                              : 'border border-gris-300 hover:border-ink',
                    ]"
                    :aria-current="i === index ? 'step' : undefined"
                    @click="index = i"
                >
                    {{ q.numero }}
                </button>
            </nav>

            <article class="mt-8">
                <p
                    class="text-xs font-semibold tracking-[0.12em] text-gris-600 uppercase"
                >
                    {{
                        t('test.question', {
                            n: index + 1,
                            total: questions.length,
                        })
                    }}
                </p>
                <h1
                    class="mt-2 text-xl leading-snug font-semibold whitespace-pre-line sm:text-2xl"
                >
                    {{ question.texte }}
                </h1>
                <img
                    v-if="question.image"
                    :src="question.image"
                    alt=""
                    class="mt-6 max-h-80 border border-gris-200"
                />
                <fieldset class="mt-6 space-y-2">
                    <legend class="sr-only">{{ question.texte }}</legend>
                    <label
                        v-for="(o, p) in question.options"
                        :key="p"
                        class="flex cursor-pointer items-start gap-3 border border-gris-300 px-4 py-3 hover:border-ink has-checked:border-ink has-checked:bg-gris-50"
                    >
                        <input
                            type="radio"
                            :name="`q-${question.id}`"
                            :checked="choix[question.id] === p"
                            class="mt-1 accent-ink"
                            @change="choisir(question, p)"
                        />
                        <span class="leading-relaxed">{{ o }}</span>
                    </label>
                </fieldset>
                <p class="mt-3 h-5 text-xs" aria-live="polite">
                    <span v-if="erreur" class="font-medium text-rouge">{{
                        t('test.erreur')
                    }}</span>
                    <span
                        v-else-if="enregistre === question.id"
                        class="inline-flex items-center gap-1 text-gris-600"
                    >
                        <Check class="size-3.5" aria-hidden="true" />
                        {{ t('test.enregistre') }}
                    </span>
                </p>
            </article>

            <div
                class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-gris-200 pt-6"
            >
                <button
                    type="button"
                    class="bouton-contour"
                    :disabled="index === 0"
                    @click="index--"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    {{ t('test.precedente') }}
                </button>
                <button
                    v-if="index < questions.length - 1"
                    type="button"
                    class="bouton-noir"
                    @click="index++"
                >
                    {{ t('test.suivante') }}
                    <ArrowRight class="size-4" aria-hidden="true" />
                </button>
                <button
                    v-else
                    type="button"
                    class="bouton-jaune"
                    :disabled="envoi"
                    @click="rendre()"
                >
                    {{ t('test.rendre') }}
                </button>
            </div>
            <p v-if="index < questions.length - 1" class="mt-6 text-right">
                <button
                    type="button"
                    class="text-xs font-semibold underline"
                    :disabled="envoi"
                    @click="rendre()"
                >
                    {{ t('test.rendre') }}
                </button>
            </p>
        </template>

        <p v-else class="border-l-4 border-rouge bg-gris-50 px-5 py-4">
            {{ t('test.ferme') }}
        </p>
    </section>
</template>
