<script setup lang="ts">
import { copie } from '@/lib/copie';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowLeft,
    ArrowUp,
    ExternalLink,
    Plus,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Champ from '@/components/admin/Champ.vue';
import EnTete from '@/components/admin/EnTete.vue';
import { LANGUES, useAdmin } from '@/composables/useAdmin';
import type { Langue } from '@/composables/useAdmin';
import {
    NOMS_LANGUES,
    STATUTS_OFFRE,
    TYPES_OFFRE,
    TYPES_REMUNERES,
} from '@/lib/recrutement';

type Contenu = {
    titre: string;
    resume: string;
    description: string;
    missions: string[];
    profil: string[];
    avantages: string[];
};

const props = defineProps<{
    offre: {
        id: number | null;
        slug: string;
        mode: string;
        statut: string;
        type: string;
        projet_id: number | null;
        employeur: string;
        lieu: string;
        teletravail: string;
        temps: string;
        heures_semaine: number | null;
        salaire_min: number | null;
        salaire_max: number | null;
        salaire_periode: string | null;
        langues: Langue[];
        contenu: Record<Langue, Contenu>;
        formulaire_id: number | null;
        tests: number[];
        places: number | null;
        ouvre_le: string | null;
        ferme_le: string | null;
        programmee_le: string | null;
        score_min: number | null;
        candidatures: number;
        url: string | null;
    };
    projets: { id: number; nom: string }[];
    formulaires: {
        id: number;
        nom: string;
        statut: string;
        langues: string[];
    }[];
    tests: {
        id: number;
        titre: string;
        langues: string[];
        questions: number;
    }[];
}>();

const { url, dateHeure } = useAdmin();

const badge = computed(
    () =>
        STATUTS_OFFRE[
            props.offre.programmee_le ? 'programmee' : props.offre.statut
        ],
);

const form = useForm({
    ...props.offre,
    contenu: copie(props.offre.contenu),
});
const langue = ref<Langue>(props.offre.langues[0] ?? 'fr');
const erreurs = computed(
    () => form.errors as Record<string, string | undefined>,
);
const remunere = computed(() => TYPES_REMUNERES.includes(form.type));

const projet = computed(() =>
    props.projets.find((p) => p.id === form.projet_id),
);

function slugifier() {
    if (!props.offre.id && !form.slug) {
        const titre = form.contenu[form.langues[0] ?? 'fr'].titre;
        form.slug = titre
            .normalize('NFD')
            .replace(/[̀-ͯ]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '')
            .slice(0, 80);
    }
}

function basculerLangue(l: Langue) {
    if (form.langues.includes(l)) {
        if (form.langues.length > 1) {
            form.langues = form.langues.filter((x) => x !== l);

            if (langue.value === l) {
                langue.value = form.langues[0];
            }
        }
    } else {
        form.langues = LANGUES.filter(
            (x) => x === l || form.langues.includes(x),
        );
        langue.value = l;
    }
}

function incomplete(l: Langue): boolean {
    const c = form.contenu[l];

    return !c.titre.trim() || !c.resume.trim() || !c.description.trim();
}

function basculerTest(id: number) {
    form.tests = form.tests.includes(id)
        ? form.tests.filter((x) => x !== id)
        : [...form.tests, id];
}

function deplacerTest(i: number, sens: -1 | 1) {
    const liste = [...form.tests];
    const j = i + sens;
    [liste[i], liste[j]] = [liste[j], liste[i]];
    form.tests = liste;
}

function enregistrer(statut?: string) {
    const avant = form.statut;

    if (statut) {
        form.statut = statut;
    }

    const options = {
        preserveScroll: true,
        onError: () => {
            form.statut = avant;
        },
    };

    if (props.offre.id) {
        form.put(url(`admin/recrutement/offres/${props.offre.id}`), options);
    } else {
        form.post(url('admin/recrutement/offres'), options);
    }
}

function supprimer() {
    if (window.confirm("Supprimer cette offre ? C'est définitif.")) {
        router.delete(url(`admin/recrutement/offres/${props.offre.id}`));
    }
}

const avertissementsLangues = computed(() =>
    form.langues.filter((l) => {
        const f = props.formulaires.find((x) => x.id === form.formulaire_id);

        return (
            (f && !f.langues.includes(l)) ||
            form.tests.some(
                (id) =>
                    !props.tests.find((t) => t.id === id)?.langues.includes(l),
            )
        );
    }),
);
</script>

<template>
    <Head
        :title="
            offre.id
                ? form.contenu[form.langues[0]]?.titre || 'Offre'
                : 'Nouvelle offre'
        "
    />

    <Link
        :href="url('admin/recrutement/offres')"
        class="mb-4 inline-flex items-center gap-2 text-xs font-semibold tracking-[0.1em] text-gris-600 uppercase hover:text-ink"
    >
        <ArrowLeft class="size-4" /> Offres
    </Link>

    <EnTete
        :titre="
            offre.id
                ? form.contenu[form.langues[0]]?.titre || 'Offre sans titre'
                : 'Nouvelle offre'
        "
        :description="
            offre.id
                ? `${offre.candidatures} candidature(s)`
                : 'Rédige l\'offre, choisis son formulaire et ses tests, puis ouvre-la.'
        "
    >
        <span
            :class="[
                'inline-flex h-6 items-center px-2 text-[10px] font-semibold tracking-[0.1em] uppercase',
                badge?.[1],
            ]"
        >
            {{ badge?.[0] }}
        </span>
        <a
            v-if="offre.url"
            :href="offre.url"
            target="_blank"
            rel="noopener"
            class="bouton-contour"
        >
            <ExternalLink class="size-4" /> Voir sur le site
        </a>
        <Link
            v-if="offre.candidatures"
            :href="url(`admin/recrutement/candidatures?offre=${offre.id}`)"
            class="bouton-contour"
        >
            Candidatures
        </Link>
    </EnTete>

    <p
        v-if="Object.keys(form.errors).length"
        class="mb-6 border-l-4 border-rouge bg-white p-4 text-sm"
        role="alert"
    >
        <strong>L'offre n'est pas enregistrée.</strong>
        <span v-for="(e, k) in form.errors" :key="k" class="block">{{
            e
        }}</span>
    </p>

    <p
        v-if="offre.programmee_le"
        class="mb-6 border-l-4 border-jaune bg-white p-4 text-sm"
    >
        <strong>Visible sur le site, candidatures pas encore ouvertes.</strong>
        On pourra postuler à partir du {{ dateHeure(offre.programmee_le) }}.
    </p>

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-6">
            <section class="panneau">
                <div
                    class="mb-5 flex flex-wrap items-center justify-between gap-3"
                >
                    <h2 class="text-sm titre">Texte de l'offre</h2>
                    <div class="flex flex-wrap gap-1">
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
                            :title="
                                form.langues.includes(l)
                                    ? NOMS_LANGUES[l]
                                    : `Ajouter le ${NOMS_LANGUES[l].toLowerCase()}`
                            "
                            @click="
                                form.langues.includes(l)
                                    ? (langue = l)
                                    : basculerLangue(l)
                            "
                        >
                            {{ l
                            }}<span
                                v-if="form.langues.includes(l) && incomplete(l)"
                                class="ml-1 text-rouge"
                                >•</span
                            >
                        </button>
                    </div>
                </div>

                <div class="grid gap-4" :lang="langue">
                    <Champ
                        libelle="Titre"
                        :pour="`titre-${langue}`"
                        :erreur="erreurs[`contenu.${langue}.titre`]"
                    >
                        <input
                            :id="`titre-${langue}`"
                            v-model="form.contenu[langue].titre"
                            class="champ"
                            maxlength="150"
                            @blur="slugifier"
                        />
                    </Champ>
                    <Champ
                        libelle="Résumé"
                        :pour="`resume-${langue}`"
                        aide="Une ou deux phrases, visibles dans la liste"
                        :erreur="erreurs[`contenu.${langue}.resume`]"
                    >
                        <textarea
                            :id="`resume-${langue}`"
                            v-model="form.contenu[langue].resume"
                            rows="2"
                            class="champ"
                            maxlength="300"
                        />
                    </Champ>
                    <Champ
                        libelle="Description"
                        :pour="`description-${langue}`"
                        :erreur="erreurs[`contenu.${langue}.description`]"
                    >
                        <textarea
                            :id="`description-${langue}`"
                            v-model="form.contenu[langue].description"
                            rows="8"
                            class="champ"
                            maxlength="20000"
                        />
                    </Champ>
                    <div class="grid gap-4 lg:grid-cols-3">
                        <div
                            v-for="bloc in [
                                { cle: 'missions', libelle: 'Missions' },
                                { cle: 'profil', libelle: 'Profil recherché' },
                                { cle: 'avantages', libelle: 'Avantages' },
                            ] as const"
                            :key="bloc.cle"
                        >
                            <p
                                class="mb-1.5 text-xs font-semibold tracking-[0.08em] text-gris-600 uppercase"
                            >
                                {{ bloc.libelle }}
                            </p>
                            <div
                                v-for="(_, i) in form.contenu[langue][bloc.cle]"
                                :key="i"
                                class="mb-2 flex gap-1"
                            >
                                <input
                                    v-model="form.contenu[langue][bloc.cle][i]"
                                    class="champ h-9"
                                    maxlength="300"
                                />
                                <button
                                    type="button"
                                    class="px-1.5 text-rouge hover:bg-gris-100"
                                    title="Retirer"
                                    @click="
                                        form.contenu[langue][bloc.cle].splice(
                                            i,
                                            1,
                                        )
                                    "
                                >
                                    <Trash2 class="size-4" />
                                </button>
                            </div>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 text-xs font-semibold underline"
                                @click="form.contenu[langue][bloc.cle].push('')"
                            >
                                <Plus class="size-3.5" /> Ajouter
                            </button>
                        </div>
                    </div>
                    <button
                        v-if="form.langues.length > 1"
                        type="button"
                        class="justify-self-start text-xs text-rouge underline"
                        @click="basculerLangue(langue)"
                    >
                        Retirer le {{ NOMS_LANGUES[langue].toLowerCase() }} de
                        cette offre
                    </button>
                </div>
            </section>

            <section class="panneau grid gap-4 sm:grid-cols-2">
                <h2 class="text-sm titre sm:col-span-2">Poste</h2>
                <Champ libelle="Type" pour="type">
                    <select id="type" v-model="form.type" class="champ">
                        <option
                            v-for="(libelle, cle) in TYPES_OFFRE"
                            :key="cle"
                            :value="cle"
                        >
                            {{ libelle }}
                        </option>
                    </select>
                </Champ>
                <Champ libelle="Projet lié" pour="projet">
                    <select id="projet" v-model="form.projet_id" class="champ">
                        <option :value="null">La holding (aucun projet)</option>
                        <option v-for="p in projets" :key="p.id" :value="p.id">
                            {{ p.nom }}
                        </option>
                    </select>
                </Champ>
                <Champ
                    libelle="Employeur"
                    pour="employeur"
                    :erreur="erreurs.employeur"
                    :aide="
                        remunere
                            ? 'Obligatoire pour ouvrir une offre rémunérée'
                            : `Vide = ${projet?.nom ?? 'Crapanzano Martin'}`
                    "
                    class="sm:col-span-2"
                >
                    <div class="flex gap-2">
                        <input
                            id="employeur"
                            v-model="form.employeur"
                            class="champ"
                            maxlength="150"
                            :placeholder="projet?.nom ?? 'Crapanzano Martin'"
                        />
                        <button
                            v-if="!form.employeur"
                            type="button"
                            class="bouton-contour h-11 shrink-0"
                            @click="
                                form.employeur =
                                    projet?.nom ?? 'Crapanzano Martin'
                            "
                        >
                            Reprendre
                        </button>
                    </div>
                </Champ>
                <Champ
                    libelle="Lieu"
                    pour="lieu"
                    aide="Ville, région ou « Belgique »"
                >
                    <input
                        id="lieu"
                        v-model="form.lieu"
                        class="champ"
                        maxlength="150"
                    />
                </Champ>
                <Champ libelle="Télétravail" pour="teletravail">
                    <select
                        id="teletravail"
                        v-model="form.teletravail"
                        class="champ"
                    >
                        <option value="sur_place">Sur place</option>
                        <option value="hybride">Hybride</option>
                        <option value="distance">À distance</option>
                    </select>
                </Champ>
                <Champ libelle="Temps de travail" pour="temps">
                    <select id="temps" v-model="form.temps" class="champ">
                        <option value="plein">Temps plein</option>
                        <option value="partiel">Temps partiel</option>
                        <option value="flexible">Horaires libres</option>
                    </select>
                </Champ>
                <Champ
                    libelle="Heures par semaine"
                    pour="heures"
                    :erreur="erreurs.heures_semaine"
                >
                    <input
                        id="heures"
                        v-model.number="form.heures_semaine"
                        type="number"
                        min="1"
                        max="80"
                        class="champ"
                    />
                </Champ>
                <template v-if="remunere">
                    <Champ
                        libelle="Salaire minimum (€ brut)"
                        pour="smin"
                        :erreur="erreurs.salaire_min"
                    >
                        <input
                            id="smin"
                            v-model.number="form.salaire_min"
                            type="number"
                            min="0"
                            step="0.01"
                            class="champ"
                        />
                    </Champ>
                    <Champ
                        libelle="Salaire maximum (€ brut)"
                        pour="smax"
                        :erreur="erreurs.salaire_max"
                    >
                        <input
                            id="smax"
                            v-model.number="form.salaire_max"
                            type="number"
                            min="0"
                            step="0.01"
                            class="champ"
                        />
                    </Champ>
                    <Champ
                        libelle="Par"
                        pour="periode"
                        :erreur="erreurs.salaire_periode"
                    >
                        <select
                            id="periode"
                            v-model="form.salaire_periode"
                            class="champ"
                        >
                            <option :value="null">—</option>
                            <option value="heure">heure</option>
                            <option value="jour">jour</option>
                            <option value="mois">mois</option>
                            <option value="an">an</option>
                            <option value="mission">mission</option>
                        </select>
                    </Champ>
                </template>
            </section>

            <section class="panneau space-y-5">
                <h2 class="text-sm titre">Candidature</h2>
                <Champ
                    libelle="Formulaire de candidature"
                    pour="formulaire"
                    aide="Nom et e-mail sont toujours demandés. Le formulaire ajoute tes questions."
                >
                    <select
                        id="formulaire"
                        v-model="form.formulaire_id"
                        class="champ"
                    >
                        <option :value="null">
                            Aucun (nom et e-mail seulement)
                        </option>
                        <option
                            v-for="f in formulaires"
                            :key="f.id"
                            :value="f.id"
                        >
                            {{ f.nom }} ·
                            {{ f.langues.map((l) => l.toUpperCase()).join(' ')
                            }}{{
                                f.statut === 'brouillon' ? ' · brouillon' : ''
                            }}
                        </option>
                    </select>
                </Champ>
                <div>
                    <p
                        class="mb-1.5 text-xs font-semibold tracking-[0.08em] text-gris-600 uppercase"
                    >
                        Tests à passer après l'envoi
                    </p>
                    <ol
                        v-if="form.tests.length"
                        class="mb-3 divide-y divide-gris-200 border border-gris-200"
                    >
                        <li
                            v-for="(id, i) in form.tests"
                            :key="id"
                            class="flex items-center gap-2 px-3 py-2 text-sm"
                        >
                            <span class="w-5 text-gris-500">{{ i + 1 }}.</span>
                            <span class="flex-1">{{
                                tests.find((t) => t.id === id)?.titre
                            }}</span>
                            <button
                                type="button"
                                class="p-1 disabled:opacity-30"
                                :disabled="i === 0"
                                title="Monter"
                                @click="deplacerTest(i, -1)"
                            >
                                <ArrowUp class="size-4" />
                            </button>
                            <button
                                type="button"
                                class="p-1 disabled:opacity-30"
                                :disabled="i === form.tests.length - 1"
                                title="Descendre"
                                @click="deplacerTest(i, 1)"
                            >
                                <ArrowDown class="size-4" />
                            </button>
                            <button
                                type="button"
                                class="p-1 text-rouge"
                                title="Retirer"
                                @click="basculerTest(id)"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </li>
                    </ol>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="t in tests.filter(
                                (x) => !form.tests.includes(x.id),
                            )"
                            :key="t.id"
                            type="button"
                            class="inline-flex h-8 items-center gap-1 border border-gris-300 px-2.5 text-xs hover:border-ink"
                            @click="basculerTest(t.id)"
                        >
                            <Plus class="size-3.5" /> {{ t.titre }} ({{
                                t.questions
                            }}
                            q.)
                        </button>
                        <Link
                            :href="url('admin/recrutement/tests/create')"
                            class="inline-flex h-8 items-center text-xs font-semibold underline"
                        >
                            Créer un test
                        </Link>
                    </div>
                </div>
                <p
                    v-if="avertissementsLangues.length"
                    class="border-l-4 border-jaune bg-gris-50 px-4 py-3 text-sm"
                >
                    Le formulaire ou un test n'existe pas en
                    {{
                        avertissementsLangues
                            .map((l) => l.toUpperCase())
                            .join(', ')
                    }}
                    : ces candidats le verront dans une autre langue.
                </p>
                <Champ
                    libelle="Score minimum conseillé (%)"
                    pour="score"
                    aide="Sert seulement de repère : les candidatures sous ce score sont signalées, jamais refusées automatiquement."
                    :erreur="erreurs.score_min"
                >
                    <input
                        id="score"
                        v-model.number="form.score_min"
                        type="number"
                        min="0"
                        max="100"
                        class="champ w-32"
                    />
                </Champ>
            </section>
        </div>

        <aside class="panneau space-y-4 xl:sticky xl:top-6">
            <Champ libelle="Mode" pour="mode">
                <select id="mode" v-model="form.mode" class="champ">
                    <option value="continue">En continu</option>
                    <option value="session">Session (avec clôture)</option>
                </select>
            </Champ>
            <Champ
                libelle="Ouverture"
                pour="ouvre"
                aide="Début des candidatures, heure belge. Vide = tout de suite"
                :erreur="erreurs.ouvre_le"
            >
                <input
                    id="ouvre"
                    v-model="form.ouvre_le"
                    type="datetime-local"
                    class="champ"
                />
            </Champ>
            <Champ
                libelle="Clôture"
                pour="ferme"
                :aide="
                    form.mode === 'session'
                        ? 'Obligatoire pour une session'
                        : 'Facultatif'
                "
                :erreur="erreurs.ferme_le"
            >
                <input
                    id="ferme"
                    v-model="form.ferme_le"
                    type="datetime-local"
                    class="champ"
                />
            </Champ>
            <Champ
                libelle="Places"
                pour="places"
                aide="Ferme l'offre quand ce nombre de candidatures est accepté"
                :erreur="erreurs.places"
            >
                <input
                    id="places"
                    v-model.number="form.places"
                    type="number"
                    min="1"
                    class="champ"
                />
            </Champ>
            <Champ libelle="Adresse" pour="slug" :erreur="erreurs.slug">
                <input
                    id="slug"
                    v-model="form.slug"
                    class="champ font-mono"
                    maxlength="80"
                />
            </Champ>
            <div class="space-y-2 border-t border-gris-200 pt-4">
                <button
                    v-if="offre.statut !== 'ouverte'"
                    type="button"
                    class="bouton-jaune w-full"
                    :disabled="form.processing"
                    @click="enregistrer('ouverte')"
                >
                    Enregistrer et ouvrir
                </button>
                <button
                    type="button"
                    class="bouton-noir w-full"
                    :disabled="form.processing"
                    @click="enregistrer()"
                >
                    Enregistrer
                </button>
                <button
                    v-if="offre.statut === 'ouverte'"
                    type="button"
                    class="bouton-contour w-full"
                    :disabled="form.processing"
                    @click="enregistrer('fermee')"
                >
                    Fermer l'offre
                </button>
                <button
                    v-if="offre.id && !offre.candidatures"
                    type="button"
                    class="bouton-danger w-full"
                    @click="supprimer"
                >
                    Supprimer
                </button>
            </div>
        </aside>
    </div>
</template>
