<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowLeft,
    ArrowUp,
    Copy,
    ExternalLink,
    Eye,
    Plus,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Champ from '@/components/admin/Champ.vue';
import EnTete from '@/components/admin/EnTete.vue';
import RenduFormulaire from '@/components/formulaires/RenduFormulaire.vue';
import { LANGUES, useAdmin } from '@/composables/useAdmin';
import type { Langue } from '@/composables/useAdmin';
import type { ChampFormulaire, Reponses } from '@/types/recrutement';

type ChampEdite = {
    id: string;
    type: string;
    libelle: string;
    aide: string | null;
    indication: string | null;
    obligatoire: boolean;
    largeur: 'pleine' | 'demi';
    options: string[];
    min: number | null;
    max: number | null;
};

type TraductionChamp = {
    libelle?: string;
    aide?: string;
    indication?: string;
    options?: Record<string, string>;
};

type Traduction = {
    nom?: string;
    description?: string;
    libelle_bouton?: string;
    message_succes?: string;
    champs?: Record<string, TraductionChamp>;
};

const props = defineProps<{
    formulaire: {
        id: number | null;
        nom: string;
        slug: string;
        langue: Langue;
        description: string | null;
        statut: string;
        public: boolean;
        champs: Partial<ChampEdite>[];
        traductions: Partial<Record<Langue, Traduction>>;
        reglages: {
            max_reponses: number | null;
            ferme_le: string | null;
            message_succes: string | null;
            libelle_bouton: string | null;
        };
        reponses: number;
        offres: { id: number; slug: string }[];
        url: string | null;
    };
}>();

const { url, peut } = useAdmin();

const TYPES: { valeur: string; libelle: string; groupe: string }[] = [
    { valeur: 'texte', libelle: 'Texte court', groupe: 'Saisie' },
    { valeur: 'zone', libelle: 'Texte long', groupe: 'Saisie' },
    { valeur: 'email', libelle: 'E-mail', groupe: 'Saisie' },
    { valeur: 'nombre', libelle: 'Nombre', groupe: 'Saisie' },
    { valeur: 'url', libelle: 'Lien', groupe: 'Saisie' },
    { valeur: 'date', libelle: 'Date', groupe: 'Saisie' },
    { valeur: 'liste', libelle: 'Liste déroulante', groupe: 'Choix' },
    { valeur: 'choix', libelle: 'Choix unique', groupe: 'Choix' },
    { valeur: 'cases', libelle: 'Cases à cocher', groupe: 'Choix' },
    { valeur: 'oui_non', libelle: 'Oui / non', groupe: 'Choix' },
    { valeur: 'note', libelle: 'Note sur 5', groupe: 'Choix' },
    { valeur: 'titre', libelle: 'Titre de section', groupe: 'Mise en page' },
    { valeur: 'paragraphe', libelle: 'Paragraphe', groupe: 'Mise en page' },
];

const AVEC_OPTIONS = ['liste', 'choix', 'cases'];
const MISE_EN_PAGE = ['titre', 'paragraphe'];
const AVEC_LIMITES = ['texte', 'zone', 'nombre', 'cases'];
const NOMS_LANGUES: Record<Langue, string> = {
    fr: 'Français',
    nl: 'Néerlandais',
    de: 'Allemand',
    en: 'Anglais',
};

function normaliser(c: Partial<ChampEdite>): ChampEdite {
    return {
        id: c.id ?? nouvelId(),
        type: c.type ?? 'texte',
        libelle: c.libelle ?? '',
        aide: c.aide ?? null,
        indication: c.indication ?? null,
        obligatoire: c.obligatoire ?? false,
        largeur: c.largeur ?? 'pleine',
        options: c.options ?? [],
        min: c.min ?? null,
        max: c.max ?? null,
    };
}

function nouvelId(): string {
    return `c_${Math.random().toString(36).slice(2, 8)}`;
}

const form = useForm({
    nom: props.formulaire.nom,
    slug: props.formulaire.slug,
    langue: props.formulaire.langue,
    description: props.formulaire.description ?? '',
    statut: props.formulaire.statut,
    public: props.formulaire.public,
    champs: props.formulaire.champs.map(normaliser),
    traductions: Object.fromEntries(
        LANGUES.map((l) => [
            l,
            { champs: {}, ...props.formulaire.traductions[l] },
        ]),
    ) as Record<Langue, Traduction>,
    reglages: {
        ...props.formulaire.reglages,
        ferme_le: props.formulaire.reglages.ferme_le?.slice(0, 16) ?? null,
    },
});

const onglet = ref<'champs' | 'traductions' | 'reglages' | 'apercu'>('champs');
const ouvert = ref<string | null>(form.champs[0]?.id ?? null);
const langueTraduction = ref<Langue>(
    LANGUES.find((l) => l !== form.langue) ?? 'nl',
);
const reponsesApercu = ref<Reponses>({});

const erreurs = computed(
    () => form.errors as Record<string, string | undefined>,
);

function slugifier() {
    if (!props.formulaire.id && form.nom) {
        form.slug = form.nom
            .normalize('NFD')
            .replace(/[̀-ͯ]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '')
            .slice(0, 80);
    }
}

function ajouter(type: string) {
    const champ = normaliser({
        type,
        libelle: '',
        options: AVEC_OPTIONS.includes(type) ? ['Option 1', 'Option 2'] : [],
    });
    form.champs.push(champ);
    ouvert.value = champ.id;
}

function deplacer(i: number, sens: -1 | 1) {
    const j = i + sens;

    if (j < 0 || j >= form.champs.length) {
        return;
    }

    const [c] = form.champs.splice(i, 1);
    form.champs.splice(j, 0, c);
}

function dupliquer(i: number) {
    const copie = {
        ...form.champs[i],
        id: nouvelId(),
        options: [...form.champs[i].options],
    };
    form.champs.splice(i + 1, 0, copie);
    ouvert.value = copie.id;
}

function supprimer(i: number) {
    const c = form.champs[i];

    if (
        props.formulaire.reponses &&
        !window.confirm(
            'Des réponses existent déjà. Supprimer ce champ masquera ses valeurs. Continuer ?',
        )
    ) {
        return;
    }

    form.champs.splice(i, 1);

    for (const l of LANGUES) {
        delete form.traductions[l].champs?.[c.id];
    }
}

function renommer(c: ChampEdite, valeur: string) {
    const nouvel = valeur
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9_]+/g, '_')
        .slice(0, 40);

    if (
        !nouvel ||
        nouvel === c.id ||
        form.champs.some((x) => x.id === nouvel)
    ) {
        return;
    }

    for (const l of LANGUES) {
        const champs = form.traductions[l].champs;

        if (champs?.[c.id]) {
            champs[nouvel] = champs[c.id];
            delete champs[c.id];
        }
    }

    c.id = nouvel;
    ouvert.value = nouvel;
}

function libelleType(type: string): string {
    return TYPES.find((t) => t.valeur === type)?.libelle ?? type;
}

function trChamp(l: Langue, id: string): TraductionChamp {
    const tr = form.traductions[l];
    tr.champs ??= {};
    tr.champs[id] ??= {};

    return tr.champs[id];
}

function trOption(l: Langue, id: string, option: string): string {
    return form.traductions[l].champs?.[id]?.options?.[option] ?? '';
}

function majOption(l: Langue, id: string, option: string, valeur: string) {
    const c = trChamp(l, id);
    c.options = { ...c.options, [option]: valeur };
}

function languesManquantes(): Langue[] {
    return LANGUES.filter((l) => {
        if (l === form.langue) {
            return false;
        }

        const tr = form.traductions[l];

        return (
            !tr.nom ||
            form.champs.some((c) => c.libelle && !tr.champs?.[c.id]?.libelle)
        );
    });
}

const apercu = computed<ChampFormulaire[]>(() =>
    form.champs.map((c) => ({
        ...c,
        libelle: c.libelle || '(sans libellé)',
        options: c.options.map((o) => ({ valeur: o, libelle: o })),
    })),
);

function enregistrer() {
    const options = { preserveScroll: true };

    if (props.formulaire.id) {
        form.put(url(`admin/formulaires/${props.formulaire.id}`), options);
    } else {
        form.post(url('admin/formulaires'), options);
    }
}

function detruire() {
    if (
        window.confirm(
            `Supprimer « ${props.formulaire.nom} » et ses ${props.formulaire.reponses} réponse(s) ? C'est définitif.`,
        )
    ) {
        router.delete(url(`admin/formulaires/${props.formulaire.id}`));
    }
}

function erreurChamp(i: number): string | undefined {
    return Object.entries(erreurs.value).find(([k]) =>
        k.startsWith(`champs.${i}.`),
    )?.[1];
}
</script>

<template>
    <Head :title="formulaire.id ? formulaire.nom : 'Nouveau formulaire'" />

    <Link
        :href="url('admin/formulaires')"
        class="mb-4 inline-flex items-center gap-2 text-xs font-semibold tracking-[0.1em] text-gris-600 uppercase hover:text-ink"
    >
        <ArrowLeft class="size-4" /> Formulaires
    </Link>

    <EnTete
        :titre="formulaire.id ? formulaire.nom : 'Nouveau formulaire'"
        :description="
            formulaire.offres.length
                ? `Utilisé par ${formulaire.offres.length} offre(s) pour les candidatures.`
                : 'Construis ton formulaire, puis traduis-le et publie-le.'
        "
    >
        <a
            v-if="formulaire.url"
            :href="formulaire.url"
            target="_blank"
            rel="noopener"
            class="bouton-contour"
        >
            <ExternalLink class="size-4" /> Page publique
        </a>
        <Link
            v-if="
                formulaire.id &&
                peut('formulaires.reponses') &&
                formulaire.public
            "
            :href="url(`admin/formulaires/${formulaire.id}/reponses`)"
            class="bouton-contour"
        >
            Réponses ({{ formulaire.reponses }})
        </Link>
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
        <strong>Le formulaire n'est pas enregistré.</strong> Corrige les champs
        signalés.
        <span v-if="erreurs.formulaire" class="block">{{
            erreurs.formulaire
        }}</span>
    </p>

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
        <div>
            <nav class="mb-4 flex gap-1 border-b border-gris-200">
                <button
                    v-for="o in [
                        {
                            cle: 'champs',
                            libelle: `Champs (${form.champs.length})`,
                        },
                        { cle: 'traductions', libelle: 'Traductions' },
                        { cle: 'reglages', libelle: 'Réglages' },
                        { cle: 'apercu', libelle: 'Aperçu' },
                    ] as const"
                    :key="o.cle"
                    type="button"
                    :class="[
                        '-mb-px border-b-2 px-4 py-2.5 text-xs font-semibold tracking-[0.08em] uppercase',
                        onglet === o.cle
                            ? 'border-ink'
                            : 'border-transparent text-gris-600 hover:text-ink',
                    ]"
                    @click="onglet = o.cle"
                >
                    {{ o.libelle }}
                </button>
            </nav>

            <section v-if="onglet === 'champs'" class="space-y-2">
                <div
                    v-for="(c, i) in form.champs"
                    :key="c.id"
                    :class="[
                        'border bg-white',
                        ouvert === c.id ? 'border-ink' : 'border-gris-200',
                        erreurChamp(i) ? 'border-rouge' : '',
                    ]"
                >
                    <div class="flex items-center gap-2 px-3 py-2">
                        <button
                            type="button"
                            class="min-w-0 flex-1 py-1 text-left"
                            @click="ouvert = ouvert === c.id ? null : c.id"
                        >
                            <span
                                class="text-[10px] font-semibold tracking-[0.1em] text-gris-500 uppercase"
                            >
                                {{ libelleType(c.type)
                                }}<template v-if="c.obligatoire">
                                    · obligatoire</template
                                >
                            </span>
                            <span
                                class="block truncate text-sm font-semibold"
                                >{{ c.libelle || '(sans libellé)' }}</span
                            >
                        </button>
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
                            :disabled="i === form.champs.length - 1"
                            title="Descendre"
                            @click="deplacer(i, 1)"
                        >
                            <ArrowDown class="size-4" />
                        </button>
                        <button
                            type="button"
                            class="p-1.5 hover:bg-gris-100"
                            title="Dupliquer"
                            @click="dupliquer(i)"
                        >
                            <Copy class="size-4" />
                        </button>
                        <button
                            type="button"
                            class="p-1.5 text-rouge hover:bg-gris-100"
                            title="Supprimer"
                            @click="supprimer(i)"
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </div>

                    <div
                        v-if="ouvert === c.id"
                        class="grid gap-4 border-t border-gris-200 p-4 sm:grid-cols-2"
                    >
                        <Champ libelle="Type" :pour="`type-${c.id}`">
                            <select
                                :id="`type-${c.id}`"
                                v-model="c.type"
                                class="champ"
                            >
                                <optgroup
                                    v-for="g in [
                                        'Saisie',
                                        'Choix',
                                        'Mise en page',
                                    ]"
                                    :key="g"
                                    :label="g"
                                >
                                    <option
                                        v-for="t in TYPES.filter(
                                            (x) => x.groupe === g,
                                        )"
                                        :key="t.valeur"
                                        :value="t.valeur"
                                    >
                                        {{ t.libelle }}
                                    </option>
                                </optgroup>
                            </select>
                        </Champ>
                        <Champ
                            libelle="Identifiant"
                            :pour="`id-${c.id}`"
                            aide="Sert à l'export. Ne le change pas après des réponses."
                        >
                            <input
                                :id="`id-${c.id}`"
                                :value="c.id"
                                class="champ font-mono"
                                maxlength="40"
                                @change="
                                    renommer(
                                        c,
                                        ($event.target as HTMLInputElement)
                                            .value,
                                    )
                                "
                            />
                        </Champ>
                        <Champ
                            :libelle="
                                c.type === 'paragraphe'
                                    ? 'Texte'
                                    : c.type === 'titre'
                                      ? 'Titre'
                                      : 'Question'
                            "
                            :pour="`libelle-${c.id}`"
                            class="sm:col-span-2"
                            :erreur="erreurs[`champs.${i}.libelle`]"
                        >
                            <textarea
                                v-if="c.type === 'paragraphe'"
                                :id="`libelle-${c.id}`"
                                v-model="c.libelle"
                                rows="3"
                                class="champ"
                            />
                            <input
                                v-else
                                :id="`libelle-${c.id}`"
                                v-model="c.libelle"
                                class="champ"
                                maxlength="500"
                            />
                        </Champ>
                        <template v-if="!MISE_EN_PAGE.includes(c.type)">
                            <Champ
                                libelle="Aide (facultatif)"
                                :pour="`aide-${c.id}`"
                                class="sm:col-span-2"
                            >
                                <input
                                    :id="`aide-${c.id}`"
                                    v-model="c.aide"
                                    class="champ"
                                    maxlength="2000"
                                />
                            </Champ>
                            <Champ
                                v-if="
                                    [
                                        'texte',
                                        'zone',
                                        'email',
                                        'nombre',
                                        'url',
                                    ].includes(c.type)
                                "
                                libelle="Exemple dans le champ"
                                :pour="`indication-${c.id}`"
                            >
                                <input
                                    :id="`indication-${c.id}`"
                                    v-model="c.indication"
                                    class="champ"
                                    maxlength="200"
                                />
                            </Champ>
                            <Champ libelle="Largeur" :pour="`largeur-${c.id}`">
                                <select
                                    :id="`largeur-${c.id}`"
                                    v-model="c.largeur"
                                    class="champ"
                                >
                                    <option value="pleine">
                                        Toute la ligne
                                    </option>
                                    <option value="demi">Demi-ligne</option>
                                </select>
                            </Champ>
                            <template v-if="AVEC_LIMITES.includes(c.type)">
                                <Champ
                                    :libelle="
                                        c.type === 'nombre'
                                            ? 'Minimum'
                                            : c.type === 'cases'
                                              ? 'Cases minimum'
                                              : 'Caractères minimum'
                                    "
                                    :pour="`min-${c.id}`"
                                >
                                    <input
                                        :id="`min-${c.id}`"
                                        v-model.number="c.min"
                                        type="number"
                                        class="champ"
                                    />
                                </Champ>
                                <Champ
                                    :libelle="
                                        c.type === 'nombre'
                                            ? 'Maximum'
                                            : c.type === 'cases'
                                              ? 'Cases maximum'
                                              : 'Caractères maximum'
                                    "
                                    :pour="`max-${c.id}`"
                                >
                                    <input
                                        :id="`max-${c.id}`"
                                        v-model.number="c.max"
                                        type="number"
                                        class="champ"
                                    />
                                </Champ>
                            </template>
                            <label
                                class="flex items-center gap-2 text-sm sm:col-span-2"
                            >
                                <input
                                    v-model="c.obligatoire"
                                    type="checkbox"
                                    class="size-4 accent-ink"
                                />
                                Réponse obligatoire
                            </label>
                        </template>
                        <div
                            v-if="AVEC_OPTIONS.includes(c.type)"
                            class="sm:col-span-2"
                        >
                            <p
                                class="mb-1.5 text-xs font-semibold tracking-[0.08em] text-gris-600 uppercase"
                            >
                                Options
                            </p>
                            <div
                                v-for="(o, j) in c.options"
                                :key="j"
                                class="mb-2 flex gap-2"
                            >
                                <input
                                    v-model="c.options[j]"
                                    class="champ"
                                    maxlength="200"
                                    :aria-label="`Option ${j + 1}`"
                                />
                                <button
                                    type="button"
                                    class="px-2 text-rouge hover:bg-gris-100"
                                    title="Retirer"
                                    @click="c.options.splice(j, 1)"
                                >
                                    <Trash2 class="size-4" />
                                </button>
                            </div>
                            <button
                                type="button"
                                class="text-xs font-semibold underline"
                                @click="c.options.push('')"
                            >
                                Ajouter une option
                            </button>
                            <p
                                v-if="erreurs[`champs.${i}.options`]"
                                class="mt-1 text-xs text-rouge"
                            >
                                {{ erreurs[`champs.${i}.options`] }}
                            </p>
                        </div>
                        <p
                            v-if="erreurChamp(i)"
                            class="text-xs font-medium text-rouge sm:col-span-2"
                        >
                            {{ erreurChamp(i) }}
                        </p>
                    </div>
                </div>

                <div class="border border-dashed border-gris-300 bg-white p-4">
                    <p
                        class="mb-3 text-xs font-semibold tracking-[0.08em] text-gris-600 uppercase"
                    >
                        Ajouter un champ
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="t in TYPES"
                            :key="t.valeur"
                            type="button"
                            class="inline-flex h-8 items-center gap-1 border border-gris-300 px-2.5 text-xs font-medium hover:border-ink"
                            @click="ajouter(t.valeur)"
                        >
                            <Plus class="size-3.5" /> {{ t.libelle }}
                        </button>
                    </div>
                </div>
            </section>

            <section
                v-else-if="onglet === 'traductions'"
                class="panneau space-y-5"
            >
                <p class="text-sm text-gris-600">
                    Le formulaire est rédigé en
                    {{ NOMS_LANGUES[form.langue].toLowerCase() }}. Ajoute les
                    autres langues : un visiteur voit sa langue si elle est
                    complète, sinon la langue de base.
                </p>
                <div class="flex flex-wrap gap-1">
                    <button
                        v-for="l in LANGUES.filter((x) => x !== form.langue)"
                        :key="l"
                        type="button"
                        :class="[
                            'h-9 px-3 text-xs font-semibold uppercase',
                            langueTraduction === l
                                ? 'bg-ink text-white'
                                : 'border border-gris-300 hover:border-ink',
                        ]"
                        @click="langueTraduction = l"
                    >
                        {{ NOMS_LANGUES[l] }}
                        <span
                            v-if="languesManquantes().includes(l)"
                            class="ml-1 text-rouge"
                            >•</span
                        >
                    </button>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Champ libelle="Nom" :aide="form.nom">
                        <input
                            v-model="form.traductions[langueTraduction].nom"
                            class="champ"
                            maxlength="120"
                        />
                    </Champ>
                    <Champ
                        libelle="Texte du bouton"
                        :aide="form.reglages.libelle_bouton || 'Envoyer'"
                    >
                        <input
                            v-model="
                                form.traductions[langueTraduction]
                                    .libelle_bouton
                            "
                            class="champ"
                            maxlength="60"
                        />
                    </Champ>
                    <Champ
                        libelle="Description"
                        class="sm:col-span-2"
                        :aide="form.description || undefined"
                    >
                        <textarea
                            v-model="
                                form.traductions[langueTraduction].description
                            "
                            rows="3"
                            class="champ"
                        />
                    </Champ>
                    <Champ
                        libelle="Message après envoi"
                        class="sm:col-span-2"
                        :aide="form.reglages.message_succes || undefined"
                    >
                        <textarea
                            v-model="
                                form.traductions[langueTraduction]
                                    .message_succes
                            "
                            rows="2"
                            class="champ"
                        />
                    </Champ>
                </div>
                <div
                    v-for="c in form.champs.filter((x) => x.libelle)"
                    :key="c.id"
                    class="border-t border-gris-200 pt-4"
                >
                    <p class="text-xs text-gris-500">
                        {{ libelleType(c.type) }} · {{ c.libelle }}
                    </p>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        <textarea
                            v-if="c.type === 'paragraphe'"
                            v-model="trChamp(langueTraduction, c.id).libelle"
                            rows="2"
                            class="champ sm:col-span-2"
                            :placeholder="c.libelle"
                        />
                        <input
                            v-else
                            v-model="trChamp(langueTraduction, c.id).libelle"
                            class="champ sm:col-span-2"
                            :placeholder="c.libelle"
                        />
                        <input
                            v-if="c.aide"
                            v-model="trChamp(langueTraduction, c.id).aide"
                            class="champ sm:col-span-2"
                            :placeholder="c.aide"
                        />
                        <input
                            v-if="c.indication"
                            v-model="trChamp(langueTraduction, c.id).indication"
                            class="champ sm:col-span-2"
                            :placeholder="c.indication"
                        />
                        <input
                            v-for="o in c.options.filter(Boolean)"
                            :key="o"
                            :value="trOption(langueTraduction, c.id, o)"
                            class="champ"
                            :placeholder="o"
                            @input="
                                majOption(
                                    langueTraduction,
                                    c.id,
                                    o,
                                    ($event.target as HTMLInputElement).value,
                                )
                            "
                        />
                    </div>
                </div>
            </section>

            <section
                v-else-if="onglet === 'reglages'"
                class="panneau grid gap-4 sm:grid-cols-2"
            >
                <Champ
                    libelle="Nombre maximum de réponses"
                    :erreur="erreurs['reglages.max_reponses']"
                    aide="Vide = sans limite"
                >
                    <input
                        v-model.number="form.reglages.max_reponses"
                        type="number"
                        min="1"
                        class="champ"
                    />
                </Champ>
                <Champ
                    libelle="Fermeture automatique"
                    :erreur="erreurs['reglages.ferme_le']"
                    aide="Vide = jamais"
                >
                    <input
                        v-model="form.reglages.ferme_le"
                        type="datetime-local"
                        class="champ"
                    />
                </Champ>
                <Champ libelle="Texte du bouton" aide="Vide = « Envoyer »">
                    <input
                        v-model="form.reglages.libelle_bouton"
                        class="champ"
                        maxlength="60"
                    />
                </Champ>
                <Champ
                    libelle="Message après envoi"
                    class="sm:col-span-2"
                    aide="Vide = message par défaut"
                >
                    <textarea
                        v-model="form.reglages.message_succes"
                        rows="3"
                        class="champ"
                        maxlength="2000"
                    />
                </Champ>
                <p class="text-xs text-gris-600 sm:col-span-2">
                    Pour une offre, seuls les champs servent : la limite et la
                    fermeture suivent les réglages de l'offre.
                </p>
            </section>

            <section v-else class="panneau">
                <p
                    class="mb-6 flex items-center gap-2 text-xs font-semibold tracking-[0.08em] text-gris-600 uppercase"
                >
                    <Eye class="size-4" /> Aperçu dans la langue de base
                </p>
                <h2 class="text-2xl titre">{{ form.nom || 'Sans nom' }}</h2>
                <p
                    v-if="form.description"
                    class="mt-2 mb-6 whitespace-pre-line text-gris-700"
                >
                    {{ form.description }}
                </p>
                <RenduFormulaire
                    v-model="reponsesApercu"
                    :champs="apercu"
                    :textes="{
                        choisir: 'Choisir…',
                        oui: 'Oui',
                        non: 'Non',
                        facultatif: 'facultatif',
                        note: (n) => `${n} sur 5`,
                    }"
                />
                <button type="button" class="bouton-noir mt-8" disabled>
                    {{ form.reglages.libelle_bouton || 'Envoyer' }}
                </button>
            </section>
        </div>

        <aside class="panneau space-y-4 xl:sticky xl:top-6">
            <Champ libelle="Nom" pour="nom" :erreur="erreurs.nom">
                <input
                    id="nom"
                    v-model="form.nom"
                    class="champ"
                    maxlength="120"
                    @blur="slugifier"
                />
            </Champ>
            <Champ
                libelle="Adresse"
                pour="slug"
                :erreur="erreurs.slug"
                aide="Partie de l'URL publique"
            >
                <input
                    id="slug"
                    v-model="form.slug"
                    class="champ font-mono"
                    maxlength="80"
                />
            </Champ>
            <Champ libelle="Langue de base" pour="langue">
                <select id="langue" v-model="form.langue" class="champ">
                    <option v-for="l in LANGUES" :key="l" :value="l">
                        {{ NOMS_LANGUES[l] }}
                    </option>
                </select>
            </Champ>
            <Champ
                libelle="Description"
                pour="description"
                :erreur="erreurs.description"
            >
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="3"
                    class="champ"
                    maxlength="5000"
                />
            </Champ>
            <Champ libelle="Statut" pour="statut">
                <select id="statut" v-model="form.statut" class="champ">
                    <option value="brouillon">Brouillon</option>
                    <option value="publie">Publié</option>
                    <option value="ferme">
                        Fermé (visible, n'accepte plus de réponse)
                    </option>
                </select>
            </Champ>
            <label class="flex items-start gap-2 text-sm">
                <input
                    v-model="form.public"
                    type="checkbox"
                    class="mt-0.5 size-4 accent-ink"
                />
                <span>
                    Page publique
                    <span class="block text-xs text-gris-600"
                        >Décoche pour un formulaire qui ne sert qu'aux
                        candidatures.</span
                    >
                </span>
            </label>
            <p v-if="languesManquantes().length" class="text-xs text-gris-600">
                Traductions incomplètes :
                {{
                    languesManquantes()
                        .map((l) => l.toUpperCase())
                        .join(', ')
                }}
            </p>
            <button
                type="button"
                class="bouton-noir w-full"
                :disabled="form.processing"
                @click="enregistrer"
            >
                Enregistrer
            </button>
            <button
                v-if="formulaire.id"
                type="button"
                class="bouton-danger w-full"
                @click="detruire"
            >
                Supprimer
            </button>
        </aside>
    </div>
</template>
