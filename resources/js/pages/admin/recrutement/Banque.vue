<script setup lang="ts">
import { copie } from '@/lib/copie';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowLeft,
    ArrowUp,
    Check,
    ImagePlus,
    Plus,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Champ from '@/components/admin/Champ.vue';
import EnTete from '@/components/admin/EnTete.vue';
import { LANGUES, useAdmin } from '@/composables/useAdmin';
import type { Langue } from '@/composables/useAdmin';

type ContenuQuestion = {
    texte: string;
    options: string[];
    explication: string;
};

type QuestionEditee = {
    id: number | null;
    bonne_reponse: number;
    image: string | null;
    image_url: string | null;
    contenu: Record<Langue, ContenuQuestion>;
};

const props = defineProps<{
    banque: {
        id: number | null;
        slug: string;
        contenu: Record<Langue, { nom: string; description: string }>;
        questions: QuestionEditee[];
        tests: { id: number; titre: string }[];
    };
}>();

const { url } = useAdmin();

const form = useForm({
    slug: props.banque.slug,
    contenu: copie(props.banque.contenu),
    questions: copie(props.banque.questions),
});

const langue = ref<Langue>('fr');
const envoiImage = ref<number | null>(null);
const erreurs = computed(
    () => form.errors as Record<string, string | undefined>,
);

function vide(): Record<Langue, ContenuQuestion> {
    return Object.fromEntries(
        LANGUES.map((l) => [l, { texte: '', options: [], explication: '' }]),
    ) as unknown as Record<Langue, ContenuQuestion>;
}

function ajouter() {
    const contenu = vide();
    contenu[langue.value].options = ['', ''];
    form.questions.push({
        id: null,
        bonne_reponse: 0,
        image: null,
        image_url: null,
        contenu,
    });
}

function ajouterOption(q: QuestionEditee) {
    for (const l of LANGUES) {
        if (l === langue.value || q.contenu[l].options.length) {
            q.contenu[l].options.push('');
        }
    }
}

function retirerOption(q: QuestionEditee, j: number) {
    for (const l of LANGUES) {
        q.contenu[l].options.splice(j, 1);
    }

    if (q.bonne_reponse >= j && q.bonne_reponse > 0) {
        q.bonne_reponse--;
    }
}

function preparerLangue(q: QuestionEditee) {
    const reference =
        LANGUES.map((l) => q.contenu[l].options.length).find((n) => n > 0) ?? 2;

    if (!q.contenu[langue.value].options.length) {
        q.contenu[langue.value].options = Array.from(
            { length: reference },
            () => '',
        );
    }
}

function deplacer(i: number, sens: -1 | 1) {
    const [q] = form.questions.splice(i, 1);
    form.questions.splice(i + sens, 0, q);
}

function supprimerQuestion(i: number) {
    if (window.confirm(`Supprimer la question ${i + 1} ?`)) {
        form.questions.splice(i, 1);
    }
}

function referenceAutreLangue(q: QuestionEditee): ContenuQuestion | null {
    const l = LANGUES.find((x) => x !== langue.value && q.contenu[x].texte);

    return l ? q.contenu[l] : null;
}

async function envoyerImage(
    q: QuestionEditee,
    i: number,
    fichier: File | undefined,
) {
    if (!fichier || !props.banque.id) {
        return;
    }

    envoiImage.value = i;
    const donnees = new FormData();
    donnees.append('image', fichier);
    const jeton = decodeURIComponent(
        document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
    );

    try {
        const reponse = await fetch(
            url(`admin/recrutement/banques/${props.banque.id}/image`),
            {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': jeton,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: donnees,
            },
        );
        const json = await reponse.json();

        if (!reponse.ok) {
            throw new Error(json.message ?? 'Envoi impossible');
        }

        q.image = json.chemin;
        q.image_url = json.url;
    } catch (e) {
        window.alert((e as Error).message);
    } finally {
        envoiImage.value = null;
    }
}

function enregistrer() {
    if (props.banque.id) {
        form.put(url(`admin/recrutement/banques/${props.banque.id}`), {
            preserveScroll: true,
        });
    } else {
        form.post(url('admin/recrutement/banques'));
    }
}

function supprimer() {
    if (window.confirm('Supprimer cette banque et toutes ses questions ?')) {
        router.delete(url(`admin/recrutement/banques/${props.banque.id}`));
    }
}

const compte = computed(() =>
    Object.fromEntries(
        LANGUES.map((l) => [
            l,
            form.questions.filter((q) => q.contenu[l].texte.trim()).length,
        ]),
    ),
);
</script>

<template>
    <Head
        :title="banque.id ? form.contenu.fr.nom || 'Banque' : 'Nouvelle banque'"
    />

    <Link
        :href="url('admin/recrutement/tests')"
        class="mb-4 inline-flex items-center gap-2 text-xs font-semibold tracking-[0.1em] text-gris-600 uppercase hover:text-ink"
    >
        <ArrowLeft class="size-4" /> Tests
    </Link>

    <EnTete
        :titre="
            banque.id
                ? LANGUES.map((l) => form.contenu[l].nom).find(Boolean) ||
                  'Banque'
                : 'Nouvelle banque de questions'
        "
        :description="
            banque.tests.length
                ? `Utilisée par : ${banque.tests.map((t) => t.titre).join(', ')}`
                : 'QCM à une seule bonne réponse.'
        "
    >
        <button
            type="button"
            class="bouton-noir"
            :disabled="form.processing"
            @click="enregistrer"
        >
            Enregistrer
        </button>
    </EnTete>

    <p
        v-if="Object.keys(form.errors).length"
        class="mb-6 border-l-4 border-rouge bg-white p-4 text-sm"
        role="alert"
    >
        <span v-for="(e, k) in form.errors" :key="k" class="block">{{
            e
        }}</span>
    </p>

    <div
        class="sticky top-0 z-10 -mx-4 mb-6 flex flex-wrap items-center gap-2 border-b border-gris-200 bg-gris-50/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6"
    >
        <span
            class="text-xs font-semibold tracking-[0.08em] text-gris-600 uppercase"
            >Langue</span
        >
        <button
            v-for="l in LANGUES"
            :key="l"
            type="button"
            :class="[
                'h-8 px-3 text-xs font-semibold uppercase',
                langue === l
                    ? 'bg-ink text-white'
                    : 'border border-gris-300 bg-white hover:border-ink',
            ]"
            @click="langue = l"
        >
            {{ l }}
            <span class="ml-1 font-normal opacity-70"
                >{{ compte[l] }}/{{ form.questions.length }}</span
            >
        </button>
    </div>

    <section class="panneau mb-6 grid gap-4 sm:grid-cols-2">
        <Champ
            :libelle="`Nom (${langue.toUpperCase()})`"
            :erreur="erreurs.contenu"
        >
            <input
                v-model="form.contenu[langue].nom"
                class="champ"
                maxlength="150"
            />
        </Champ>
        <Champ libelle="Identifiant" :erreur="erreurs.slug">
            <input v-model="form.slug" class="champ font-mono" maxlength="80" />
        </Champ>
        <Champ
            :libelle="`Description interne (${langue.toUpperCase()})`"
            class="sm:col-span-2"
        >
            <input
                v-model="form.contenu[langue].description"
                class="champ"
                maxlength="2000"
            />
        </Champ>
    </section>

    <ol class="space-y-4">
        <li
            v-for="(q, i) in form.questions"
            :key="q.id ?? `n${i}`"
            :class="[
                'panneau',
                erreurs[`questions.${i}`] ? 'border-rouge' : '',
            ]"
            :lang="langue"
        >
            <div class="mb-3 flex items-center gap-2">
                <span
                    class="text-xs font-semibold tracking-[0.1em] text-gris-600 uppercase"
                    >Question {{ i + 1 }}</span
                >
                <span class="flex-1" />
                <button
                    type="button"
                    class="p-1.5 hover:bg-gris-100 disabled:opacity-30"
                    :disabled="i === 0"
                    title="Monter"
                    @click="deplacer(i, -1)"
                >
                    <ArrowUp class="size-4" />
                </button>
                <button
                    type="button"
                    class="p-1.5 hover:bg-gris-100 disabled:opacity-30"
                    :disabled="i === form.questions.length - 1"
                    title="Descendre"
                    @click="deplacer(i, 1)"
                >
                    <ArrowDown class="size-4" />
                </button>
                <button
                    type="button"
                    class="p-1.5 text-rouge hover:bg-gris-100"
                    title="Supprimer"
                    @click="supprimerQuestion(i)"
                >
                    <Trash2 class="size-4" />
                </button>
            </div>

            <p
                v-if="!q.contenu[langue].texte && referenceAutreLangue(q)"
                class="mb-2 text-xs text-gris-500"
            >
                À traduire : {{ referenceAutreLangue(q)?.texte }}
            </p>
            <textarea
                v-model="q.contenu[langue].texte"
                rows="2"
                class="champ"
                placeholder="Énoncé"
                maxlength="2000"
                @focus="preparerLangue(q)"
            />

            <div class="mt-3 space-y-2">
                <div
                    v-for="(_, j) in q.contenu[langue].options"
                    :key="j"
                    class="flex items-center gap-2"
                >
                    <button
                        type="button"
                        :class="[
                            'flex size-9 shrink-0 items-center justify-center border',
                            q.bonne_reponse === j
                                ? 'border-ink bg-ink text-white'
                                : 'border-gris-300 text-gris-400 hover:border-ink',
                        ]"
                        :title="
                            q.bonne_reponse === j
                                ? 'Bonne réponse'
                                : 'Marquer comme bonne réponse'
                        "
                        @click="q.bonne_reponse = j"
                    >
                        <Check class="size-4" />
                    </button>
                    <input
                        v-model="q.contenu[langue].options[j]"
                        class="champ h-9"
                        :placeholder="
                            referenceAutreLangue(q)?.options[j] ??
                            `Réponse ${j + 1}`
                        "
                        maxlength="500"
                    />
                    <button
                        type="button"
                        class="p-1.5 text-gris-500 hover:text-rouge disabled:opacity-30"
                        :disabled="q.contenu[langue].options.length <= 2"
                        title="Retirer cette réponse (dans toutes les langues)"
                        @click="retirerOption(q, j)"
                    >
                        <X class="size-4" />
                    </button>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-1 text-xs font-semibold underline"
                    @click="
                        preparerLangue(q);
                        ajouterOption(q);
                    "
                >
                    <Plus class="size-3.5" /> Ajouter une réponse
                </button>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-[1fr_auto]">
                <input
                    v-model="q.contenu[langue].explication"
                    class="champ h-9"
                    placeholder="Explication (visible seulement dans l'admin)"
                    maxlength="2000"
                />
                <div class="flex items-center gap-2">
                    <img
                        v-if="q.image_url"
                        :src="q.image_url"
                        alt=""
                        class="h-9 border border-gris-200"
                    />
                    <label
                        v-if="banque.id"
                        class="inline-flex h-9 cursor-pointer items-center gap-1 border border-gris-300 px-2.5 text-xs hover:border-ink"
                    >
                        <ImagePlus class="size-4" />
                        {{
                            envoiImage === i
                                ? 'Envoi…'
                                : q.image
                                  ? 'Changer'
                                  : 'Image'
                        }}
                        <input
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            class="sr-only"
                            @change="
                                envoyerImage(
                                    q,
                                    i,
                                    ($event.target as HTMLInputElement)
                                        .files?.[0],
                                )
                            "
                        />
                    </label>
                    <button
                        v-if="q.image"
                        type="button"
                        class="text-xs text-rouge underline"
                        @click="
                            q.image = null;
                            q.image_url = null;
                        "
                    >
                        Retirer
                    </button>
                </div>
            </div>
            <p
                v-if="erreurs[`questions.${i}`]"
                class="mt-2 text-xs font-medium text-rouge"
            >
                {{ erreurs[`questions.${i}`] }}
            </p>
        </li>
    </ol>

    <button
        type="button"
        class="mt-4 inline-flex h-12 w-full items-center justify-center gap-2 border border-dashed border-gris-400 text-sm font-semibold hover:border-ink"
        @click="ajouter"
    >
        <Plus class="size-4" /> Ajouter une question
    </button>
    <p v-if="!banque.id" class="mt-2 text-xs text-gris-600">
        Les images s'ajoutent après le premier enregistrement.
    </p>

    <div class="mt-8 flex flex-wrap gap-2">
        <button
            type="button"
            class="bouton-noir"
            :disabled="form.processing"
            @click="enregistrer"
        >
            Enregistrer
        </button>
        <button
            v-if="banque.id && !banque.tests.length"
            type="button"
            class="bouton-danger"
            @click="supprimer"
        >
            Supprimer la banque
        </button>
    </div>
</template>
