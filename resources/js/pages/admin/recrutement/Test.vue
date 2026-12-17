<script setup lang="ts">
import { copie } from '@/lib/copie';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed, ref } from 'vue';
import Champ from '@/components/admin/Champ.vue';
import EnTete from '@/components/admin/EnTete.vue';
import { LANGUES, useAdmin } from '@/composables/useAdmin';
import type { Langue } from '@/composables/useAdmin';
import { NOMS_LANGUES } from '@/lib/recrutement';

const props = defineProps<{
    test: {
        id: number | null;
        slug: string;
        langues: Langue[];
        contenu: Record<Langue, { titre: string; intro: string }>;
        duree_minutes: number | null;
        essais_max: number;
        seuil: number;
        nombre_questions: number | null;
        melanger: boolean;
        banques: number[];
        tentatives: number;
    };
    banques: {
        id: number;
        nom: string;
        questions: number;
        langues: string[];
    }[];
}>();

const { url } = useAdmin();
const form = useForm({
    ...props.test,
    contenu: copie(props.test.contenu),
});
const langue = ref<Langue>(props.test.langues[0] ?? 'fr');
const erreurs = computed(
    () => form.errors as Record<string, string | undefined>,
);

const disponibles = computed(() =>
    props.banques
        .filter((b) => form.banques.includes(b.id))
        .reduce((n, b) => n + b.questions, 0),
);

function basculerLangue(l: Langue) {
    if (form.langues.includes(l)) {
        if (form.langues.length > 1) {
            form.langues = form.langues.filter((x) => x !== l);
            langue.value = form.langues[0];
        }
    } else {
        form.langues = LANGUES.filter(
            (x) => x === l || form.langues.includes(x),
        );
        langue.value = l;
    }
}

function slugifier() {
    if (!props.test.id && !form.slug) {
        form.slug = form.contenu[form.langues[0]].titre
            .normalize('NFD')
            .replace(/[̀-ͯ]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '')
            .slice(0, 80);
    }
}

function enregistrer() {
    if (props.test.id) {
        form.put(url(`admin/recrutement/tests/${props.test.id}`), {
            preserveScroll: true,
        });
    } else {
        form.post(url('admin/recrutement/tests'));
    }
}

function supprimer() {
    if (window.confirm('Supprimer ce test ?')) {
        router.delete(url(`admin/recrutement/tests/${props.test.id}`));
    }
}
</script>

<template>
    <Head
        :title="
            test.id
                ? form.contenu[form.langues[0]]?.titre || 'Test'
                : 'Nouveau test'
        "
    />

    <Link
        :href="url('admin/recrutement/tests')"
        class="mb-4 inline-flex items-center gap-2 text-xs font-semibold tracking-[0.1em] text-gris-600 uppercase hover:text-ink"
    >
        <ArrowLeft class="size-4" /> Tests
    </Link>

    <EnTete
        :titre="
            test.id
                ? form.contenu[form.langues[0]]?.titre || 'Test'
                : 'Nouveau test'
        "
        :description="
            test.tentatives
                ? `${test.tentatives} passage(s) : évite de changer les questions en cours de recrutement.`
                : 'QCM chronométré, avec questions tirées au hasard.'
        "
    />

    <p
        v-if="Object.keys(form.errors).length"
        class="mb-6 border-l-4 border-rouge bg-white p-4 text-sm"
        role="alert"
    >
        <span v-for="(e, k) in form.errors" :key="k" class="block">{{
            e
        }}</span>
    </p>

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
        <div class="space-y-6">
            <section class="panneau space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-sm titre">Présentation</h2>
                    <div class="flex gap-1">
                        <button
                            v-for="l in LANGUES"
                            :key="l"
                            type="button"
                            :class="[
                                'h-8 px-3 text-xs font-semibold uppercase',
                                !form.langues.includes(l)
                                    ? 'border border-dashed border-gris-300 text-gris-400'
                                    : langue === l
                                      ? 'bg-ink text-white'
                                      : 'border border-gris-300 hover:border-ink',
                            ]"
                            @click="
                                form.langues.includes(l)
                                    ? (langue = l)
                                    : basculerLangue(l)
                            "
                        >
                            {{ l }}
                        </button>
                    </div>
                </div>
                <Champ
                    libelle="Titre"
                    :erreur="erreurs[`contenu.${langue}.titre`]"
                >
                    <input
                        v-model="form.contenu[langue].titre"
                        class="champ"
                        maxlength="150"
                        @blur="slugifier"
                    />
                </Champ>
                <Champ libelle="Consignes" aide="Affichées avant de commencer">
                    <textarea
                        v-model="form.contenu[langue].intro"
                        rows="4"
                        class="champ"
                        maxlength="5000"
                    />
                </Champ>
                <button
                    v-if="form.langues.length > 1"
                    type="button"
                    class="text-xs text-rouge underline"
                    @click="basculerLangue(langue)"
                >
                    Retirer le {{ NOMS_LANGUES[langue].toLowerCase() }}
                </button>
            </section>

            <section class="panneau">
                <h2 class="text-sm titre">Banques de questions</h2>
                <p class="mt-1 text-sm text-gris-600">
                    Chaque question doit exister dans la langue choisie par le
                    candidat, sinon elle est ignorée.
                </p>
                <ul
                    class="mt-4 divide-y divide-gris-200 border border-gris-200"
                >
                    <li v-for="b in banques" :key="b.id">
                        <label
                            class="flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-gris-50"
                        >
                            <input
                                v-model="form.banques"
                                type="checkbox"
                                :value="b.id"
                                class="size-4 accent-ink"
                            />
                            <span class="flex-1">
                                <span class="font-semibold">{{ b.nom }}</span>
                                <span class="block text-xs text-gris-600">
                                    {{ b.questions }} question(s) ·
                                    {{
                                        b.langues
                                            .map((l) => l.toUpperCase())
                                            .join(' ')
                                    }}
                                </span>
                            </span>
                            <Link
                                :href="
                                    url(
                                        `admin/recrutement/banques/${b.id}/edit`,
                                    )
                                "
                                class="text-xs underline"
                                @click.stop
                            >
                                Modifier
                            </Link>
                        </label>
                    </li>
                </ul>
                <Link
                    :href="url('admin/recrutement/banques/create')"
                    class="mt-3 inline-block text-xs font-semibold underline"
                >
                    Créer une banque
                </Link>
            </section>
        </div>

        <aside class="panneau space-y-4 xl:sticky xl:top-6">
            <Champ
                libelle="Durée (minutes)"
                aide="Vide = sans limite"
                :erreur="erreurs.duree_minutes"
            >
                <input
                    v-model.number="form.duree_minutes"
                    type="number"
                    min="1"
                    max="600"
                    class="champ"
                />
            </Champ>
            <Champ
                libelle="Questions par passage"
                :aide="`Vide = toutes (${disponibles} disponible(s))`"
                :erreur="erreurs.nombre_questions"
            >
                <input
                    v-model.number="form.nombre_questions"
                    type="number"
                    min="1"
                    class="champ"
                />
            </Champ>
            <Champ libelle="Seuil de réussite (%)" :erreur="erreurs.seuil">
                <input
                    v-model.number="form.seuil"
                    type="number"
                    min="0"
                    max="100"
                    class="champ"
                />
            </Champ>
            <Champ
                libelle="Essais autorisés"
                aide="Le dernier essai rendu compte"
                :erreur="erreurs.essais_max"
            >
                <input
                    v-model.number="form.essais_max"
                    type="number"
                    min="1"
                    max="10"
                    class="champ"
                />
            </Champ>
            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="form.melanger"
                    type="checkbox"
                    class="size-4 accent-ink"
                />
                Mélanger questions et réponses
            </label>
            <Champ libelle="Identifiant" :erreur="erreurs.slug">
                <input
                    v-model="form.slug"
                    class="champ font-mono"
                    maxlength="80"
                />
            </Champ>
            <button
                type="button"
                class="bouton-noir w-full"
                :disabled="form.processing"
                @click="enregistrer"
            >
                Enregistrer
            </button>
            <button
                v-if="test.id && !test.tentatives"
                type="button"
                class="bouton-danger w-full"
                @click="supprimer"
            >
                Supprimer
            </button>
        </aside>
    </div>
</template>
