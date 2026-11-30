<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ExternalLink,
    Eye,
    Languages,
    RefreshCw,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import BadgeStatut from '@/components/admin/BadgeStatut.vue';
import Champ from '@/components/admin/Champ.vue';
import GestionPhotos from '@/components/admin/GestionPhotos.vue';
import PastillesLangues from '@/components/admin/PastillesLangues.vue';
import SelecteurNiveau from '@/components/admin/SelecteurNiveau.vue';
import { LANGUES, useAdmin } from '@/composables/useAdmin';
import type { Langue } from '@/composables/useAdmin';
import { useSite } from '@/composables/useSite';
import type { ProjetFormulaire } from '@/types/admin';
import type { Etat } from '@/types/site';

const props = defineProps<{
    projet: ProjetFormulaire | null;
    secteurs: string[];
    etats: Etat[];
    traductionDisponible: boolean;
    droits: {
        modifier: boolean;
        traduire: boolean;
        publier: boolean;
        supprimer: boolean;
        photos: boolean;
    };
}>();

const page = usePage();
const { url, postJson, traduitVide, dateCourte } = useAdmin();
const { t } = useSite();

const p = props.projet;

const form = useForm({
    nom: p?.nom ?? '',
    client: p?.client ?? '',
    categorie: p?.categorie ?? 'pro',
    secteur: p?.secteur ?? 'numerique',
    avancement: p?.avancement ?? 0,
    etat: p?.etat ?? ('actif' as Etat),
    technologies: (p?.technologies ?? []).join(', '),
    annee_debut: p?.annee_debut ?? '',
    annee_fin: p?.annee_fin ?? '',
    lien: p?.lien ?? '',
    mis_en_avant: p?.mis_en_avant ?? false,
    ordre: p?.ordre ?? 0,
    notes_internes: p?.notes_internes ?? '',
    accroche: { ...(p?.accroche ?? traduitVide()) },
    description: { ...(p?.description ?? traduitVide()) },
    role: { ...(p?.role ?? traduitVide()) },
    slug: { ...(p?.slug ?? traduitVide()) },
}).transform((d) => ({
    ...d,
    technologies: d.technologies
        .split(',')
        .map((x) => x.trim())
        .filter(Boolean),
}));

const langue = ref<Langue>('fr');

const lectureSeule = computed(
    () => !props.droits.modifier && !props.droits.traduire,
);
const verrou = computed(() => !props.droits.modifier);
const verrouTexte = computed(
    () => lectureSeule.value || (verrou.value && langue.value === 'fr'),
);

const complete = (l: Langue) =>
    Boolean(form.accroche[l]?.trim() && form.description[l]?.trim());

const erreurs = computed(() => page.props.errors as Record<string, string>);

const languesEnErreur = computed(() =>
    LANGUES.filter((l) =>
        Object.keys(erreurs.value).some((cle) => cle.endsWith(`.${l}`)),
    ),
);

const traduction = ref(false);
const images = ref(false);

function enregistrer() {
    if (props.projet) {
        form.put(url(`admin/projets/${props.projet.id}`), {
            preserveScroll: true,
            onSuccess: (pageRecue) =>
                Object.assign(
                    form.slug,
                    (pageRecue.props.projet as ProjetFormulaire).slug,
                ),
        });
    } else {
        form.post(url('admin/projets'));
    }
}

function action(chemin: 'publier' | 'depublier' | 'images', question?: string) {
    if (question && !confirm(question)) {
        return;
    }

    router.post(
        url(`admin/projets/${props.projet!.id}/${chemin}`),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (images.value = chemin === 'images'),
            onFinish: () => (images.value = false),
        },
    );
}

function supprimer() {
    if (
        confirm(
            'Supprimer définitivement ce projet, ses images et ses images de partage ?',
        )
    ) {
        router.delete(url(`admin/projets/${props.projet!.id}`));
    }
}

async function traduire() {
    const cibles = LANGUES.filter((l) => l !== 'fr');

    if (
        cibles.some((l) => form.accroche[l] || form.description[l]) &&
        !confirm('Remplacer les textes NL, DE et EN déjà saisis ?')
    ) {
        return;
    }

    traduction.value = true;

    try {
        const { traductions } = await postJson<{
            traductions: Record<string, Record<string, string>>;
        }>('admin/traduire', {
            accroche: form.accroche.fr,
            description: form.description.fr,
            role: form.role.fr,
        });

        for (const l of cibles) {
            form.accroche[l] = traductions[l]?.accroche ?? '';
            form.description[l] = traductions[l]?.description ?? '';
            form.role[l] = traductions[l]?.role ?? '';
        }

        langue.value = 'nl';
        toast.success('Traductions proposées : relis-les, puis enregistre.');
    } catch (e) {
        toast.error((e as Error).message);
    } finally {
        traduction.value = false;
    }
}
</script>

<template>
    <Head :title="projet?.nom ?? 'Nouveau projet'" />

    <Link
        :href="url('admin/projets')"
        class="mb-4 inline-flex items-center gap-2 text-xs font-semibold tracking-[0.1em] text-gris-600 uppercase hover:text-ink"
    >
        <ArrowLeft class="size-4" /> Tous les projets
    </Link>

    <div class="mb-8 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl titre break-words sm:text-3xl">
            {{ projet?.nom ?? 'Nouveau projet' }}
        </h1>
        <BadgeStatut v-if="projet" :statut="projet.statut" />
    </div>

    <p
        v-if="lectureSeule"
        class="mb-6 border-l-4 border-jaune bg-white p-4 text-sm"
    >
        Lecture seule : ce projet est en ligne, seul un admin peut le modifier.
    </p>
    <p
        v-else-if="verrou"
        class="mb-6 border-l-4 border-jaune bg-white p-4 text-sm"
    >
        Mode traduction : tu peux modifier les textes en
        <strong>NL, DE et EN</strong>. Le reste est en lecture seule.
    </p>

    <section
        v-if="projet?.notes_internes"
        class="mb-6 border-l-4 border-rouge bg-white p-4"
    >
        <h2 class="text-sm titre">À vérifier avant de publier</h2>
        <p class="mt-2 text-sm leading-relaxed whitespace-pre-line">
            {{ projet.notes_internes }}
        </p>
    </section>

    <form
        class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]"
        @submit.prevent="enregistrer"
    >
        <div class="min-w-0 space-y-6">
            <section class="panneau space-y-4">
                <h2 class="text-sm titre">1. Le projet</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Champ libelle="Nom" pour="nom" :erreur="form.errors.nom">
                        <input
                            id="nom"
                            v-model="form.nom"
                            class="champ"
                            maxlength="120"
                            required
                            :disabled="verrou"
                        />
                    </Champ>
                    <Champ
                        libelle="Réalisé pour"
                        pour="client"
                        :erreur="form.errors.client"
                        aide="Nom du client. Vide si c'est ton propre projet."
                    >
                        <input
                            id="client"
                            v-model="form.client"
                            class="champ"
                            maxlength="120"
                            :disabled="verrou"
                        />
                    </Champ>
                    <Champ
                        libelle="Catégorie"
                        pour="categorie"
                        :erreur="form.errors.categorie"
                    >
                        <select
                            id="categorie"
                            v-model="form.categorie"
                            class="champ"
                            :disabled="verrou"
                        >
                            <option value="pro">Pro</option>
                            <option value="perso">Perso</option>
                        </select>
                    </Champ>
                    <Champ
                        libelle="Secteur"
                        pour="secteur"
                        :erreur="form.errors.secteur"
                    >
                        <select
                            id="secteur"
                            v-model="form.secteur"
                            class="champ"
                            :disabled="verrou"
                        >
                            <option v-for="s in secteurs" :key="s" :value="s">
                                {{ t(`secteurs.${s}`) }}
                            </option>
                        </select>
                    </Champ>
                </div>
            </section>

            <section class="panneau">
                <h2 class="mb-4 text-sm titre">2. L'avancement</h2>
                <SelecteurNiveau
                    v-model="form.avancement"
                    :desactive="verrou"
                />
                <p
                    v-if="form.errors.avancement"
                    class="mt-2 text-xs font-medium text-rouge"
                >
                    {{ form.errors.avancement }}
                </p>
                <Champ
                    libelle="État"
                    pour="etat"
                    :erreur="form.errors.etat"
                    class="mt-5 max-w-xs"
                >
                    <select
                        id="etat"
                        v-model="form.etat"
                        class="champ"
                        :disabled="verrou"
                    >
                        <option v-for="e in etats" :key="e" :value="e">
                            {{ t(`etats.${e}`) }}
                        </option>
                    </select>
                </Champ>
            </section>

            <section class="panneau">
                <div
                    class="mb-4 flex flex-wrap items-center justify-between gap-3"
                >
                    <h2 class="text-sm titre">3. Les textes, en 4 langues</h2>
                    <button
                        v-if="traductionDisponible && droits.traduire"
                        type="button"
                        class="bouton-jaune"
                        :disabled="traduction || !form.accroche.fr"
                        @click="traduire"
                    >
                        <Languages class="size-4" />
                        {{
                            traduction ? 'Traduction…' : 'Traduire depuis le FR'
                        }}
                    </button>
                </div>

                <div
                    class="mb-5 flex border-b border-gris-200"
                    role="group"
                    aria-label="Langue des textes"
                >
                    <button
                        v-for="l in LANGUES"
                        :key="l"
                        type="button"
                        :aria-pressed="langue === l"
                        :class="[
                            'relative flex items-center gap-2 px-4 py-2.5 text-xs font-semibold tracking-[0.1em] uppercase',
                            langue === l
                                ? 'after:absolute after:inset-x-0 after:-bottom-px after:h-0.5 after:bg-ink'
                                : 'text-gris-600 hover:text-ink',
                            { 'text-rouge!': languesEnErreur.includes(l) },
                        ]"
                        @click="langue = l"
                    >
                        {{ l }}
                        <span
                            :class="[
                                'size-2 rounded-full',
                                complete(l)
                                    ? 'bg-ink'
                                    : 'border border-gris-500',
                            ]"
                            aria-hidden="true"
                        />
                        <span class="sr-only">{{
                            complete(l) ? '(complet)' : '(incomplet)'
                        }}</span>
                    </button>
                </div>

                <div class="space-y-4">
                    <Champ
                        libelle="Accroche, en une phrase"
                        :pour="`accroche-${langue}`"
                        :erreur="erreurs[`accroche.${langue}`]"
                        :aide="`${form.accroche[langue].length}/200, affichée en grand et sur les images de partage.`"
                    >
                        <textarea
                            :id="`accroche-${langue}`"
                            v-model="form.accroche[langue]"
                            rows="2"
                            maxlength="200"
                            class="champ"
                            :disabled="verrouTexte"
                        />
                    </Champ>
                    <Champ
                        libelle="Présentation"
                        :pour="`description-${langue}`"
                        :erreur="erreurs[`description.${langue}`]"
                        aide="Sépare les paragraphes par une ligne vide."
                    >
                        <textarea
                            :id="`description-${langue}`"
                            v-model="form.description[langue]"
                            rows="10"
                            class="champ"
                            :disabled="verrouTexte"
                        />
                    </Champ>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Champ
                            libelle="Mon rôle"
                            :pour="`role-${langue}`"
                            :erreur="erreurs[`role.${langue}`]"
                            aide="Facultatif, par exemple : conception et développement."
                        >
                            <input
                                :id="`role-${langue}`"
                                v-model="form.role[langue]"
                                class="champ"
                                maxlength="150"
                                :disabled="verrouTexte"
                            />
                        </Champ>
                        <Champ
                            libelle="Slug (adresse de la page)"
                            :pour="`slug-${langue}`"
                            :erreur="erreurs[`slug.${langue}`]"
                            aide="Vide = créé automatiquement."
                        >
                            <input
                                :id="`slug-${langue}`"
                                v-model="form.slug[langue]"
                                class="champ font-mono text-xs"
                                :disabled="verrou"
                            />
                        </Champ>
                    </div>
                </div>
            </section>

            <section class="panneau space-y-4">
                <h2 class="text-sm titre">4. Les détails</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Champ
                        libelle="Année de début"
                        pour="debut"
                        :erreur="form.errors.annee_debut"
                    >
                        <input
                            id="debut"
                            v-model="form.annee_debut"
                            type="number"
                            min="1980"
                            class="champ"
                            :disabled="verrou"
                        />
                    </Champ>
                    <Champ
                        libelle="Année de fin"
                        pour="fin"
                        :erreur="form.errors.annee_fin"
                        aide="Vide si le projet continue."
                    >
                        <input
                            id="fin"
                            v-model="form.annee_fin"
                            type="number"
                            min="1980"
                            class="champ"
                            :disabled="verrou"
                        />
                    </Champ>
                </div>
                <Champ
                    libelle="Lien public"
                    pour="lien"
                    :erreur="form.errors.lien"
                    aide="Vide = aucun bouton sur la page du projet."
                >
                    <input
                        id="lien"
                        v-model="form.lien"
                        type="url"
                        class="champ"
                        placeholder="https://…"
                        :disabled="verrou"
                    />
                </Champ>
                <Champ
                    libelle="Technologies"
                    pour="technologies"
                    :erreur="form.errors.technologies"
                    aide="Sépare-les par des virgules."
                >
                    <input
                        id="technologies"
                        v-model="form.technologies"
                        class="champ"
                        :disabled="verrou"
                    />
                </Champ>
            </section>

            <section class="panneau">
                <h2 class="mb-4 text-sm titre">5. Les images</h2>
                <GestionPhotos
                    v-if="projet"
                    :projet-id="projet.id"
                    :photos="projet.photos"
                    :modifiable="droits.photos"
                />
                <p v-else class="text-sm text-gris-600">
                    Enregistre d'abord le brouillon pour ajouter des images.
                </p>
            </section>

            <section class="panneau">
                <h2 class="mb-4 text-sm titre">6. Notes internes</h2>
                <Champ
                    libelle="Pour toi uniquement"
                    pour="notes"
                    :erreur="form.errors.notes_internes"
                    aide="Jamais affichées sur le site. Vide-les quand tout est vérifié."
                >
                    <textarea
                        id="notes"
                        v-model="form.notes_internes"
                        rows="4"
                        class="champ"
                        :disabled="verrou"
                    />
                </Champ>
            </section>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-6 lg:self-start">
            <section class="panneau space-y-4">
                <h2 class="text-sm titre">Publication</h2>
                <div v-if="projet" class="space-y-2 text-sm">
                    <p class="flex items-center justify-between">
                        Langues
                        <PastillesLangues
                            :incompletes="projet.langues_incompletes"
                        />
                    </p>
                    <p
                        v-if="projet.statut === 'publie' && projet.publie_le"
                        class="text-gris-600"
                    >
                        En ligne depuis le {{ dateCourte(projet.publie_le) }}
                    </p>
                </div>

                <button
                    v-if="!lectureSeule"
                    type="submit"
                    class="bouton-noir w-full"
                    :disabled="form.processing"
                >
                    {{
                        form.processing
                            ? 'Enregistrement…'
                            : projet
                              ? 'Enregistrer'
                              : 'Créer le brouillon'
                    }}
                </button>
                <p
                    v-if="erreurs.publication"
                    class="text-xs font-medium text-rouge"
                    role="alert"
                >
                    {{ erreurs.publication }}
                </p>
                <p
                    v-if="languesEnErreur.length"
                    class="text-xs font-medium text-rouge"
                    role="alert"
                >
                    Texte à corriger dans :
                    {{ languesEnErreur.join(', ').toUpperCase() }}
                </p>

                <template v-if="projet">
                    <p v-if="form.isDirty" class="text-xs text-rouge">
                        Modifications non enregistrées.
                    </p>
                    <template v-if="droits.publier">
                        <button
                            v-if="projet.statut === 'brouillon'"
                            type="button"
                            class="bouton-jaune w-full"
                            :disabled="form.isDirty"
                            @click="
                                action(
                                    'publier',
                                    projet.notes_internes
                                        ? 'Il reste des notes internes à vérifier. Publier quand même ?'
                                        : undefined,
                                )
                            "
                        >
                            Publier
                        </button>
                        <button
                            v-else
                            type="button"
                            class="bouton-contour w-full"
                            :disabled="form.isDirty"
                            @click="
                                action(
                                    'depublier',
                                    'Repasser ce projet en brouillon ? Il disparaîtra du site.',
                                )
                            "
                        >
                            Dépublier
                        </button>
                    </template>
                    <p
                        v-else-if="projet.statut === 'brouillon'"
                        class="text-xs text-gris-600"
                    >
                        Un admin publiera le projet après relecture.
                    </p>

                    <a
                        v-if="projet.url_publique"
                        :href="projet.url_publique"
                        target="_blank"
                        rel="noopener"
                        class="bouton-contour w-full"
                    >
                        <ExternalLink class="size-4" /> Voir sur le site
                    </a>
                    <button
                        v-else
                        type="button"
                        class="bouton-contour w-full"
                        :disabled="form.isDirty"
                        @click="router.post(url(`admin/apercu/${projet.id}`))"
                    >
                        <Eye class="size-4" /> Aperçu
                    </button>
                </template>
            </section>

            <section class="panneau space-y-4">
                <h2 class="text-sm titre">Sur le site</h2>
                <label class="flex items-start gap-3 text-sm">
                    <input
                        v-model="form.mis_en_avant"
                        type="checkbox"
                        class="mt-0.5 size-4 accent-ink"
                        :disabled="verrou"
                    />
                    <span>
                        À la une de l'accueil
                        <span class="block text-xs text-gris-600">
                            S'il y en a plusieurs, le premier dans l'ordre est
                            choisi.
                        </span>
                    </span>
                </label>
                <Champ
                    libelle="Ordre"
                    pour="ordre"
                    :erreur="form.errors.ordre"
                    aide="Le plus petit nombre s'affiche en premier."
                >
                    <input
                        id="ordre"
                        v-model="form.ordre"
                        type="number"
                        min="0"
                        max="9999"
                        class="champ"
                        :disabled="verrou"
                    />
                </Champ>
            </section>

            <section v-if="projet" class="panneau space-y-3">
                <h2 class="text-sm titre">Images de partage</h2>
                <template v-if="projet.images_partage">
                    <div class="grid grid-cols-[2fr_1fr] items-start gap-2">
                        <a
                            :href="projet.images_partage.og.fr"
                            target="_blank"
                            rel="noopener"
                        >
                            <img
                                :src="projet.images_partage.og.fr"
                                alt="Image pour les liens partagés"
                                class="w-full border border-gris-200"
                            />
                        </a>
                        <a
                            :href="projet.images_partage.story.fr"
                            target="_blank"
                            rel="noopener"
                        >
                            <img
                                :src="projet.images_partage.story.fr"
                                alt="Image pour une story"
                                class="w-full border border-gris-200"
                            />
                        </a>
                    </div>
                    <p class="text-xs text-gris-600">
                        Télécharger la story :
                        <a
                            v-for="l in LANGUES"
                            :key="l"
                            :href="projet.images_partage.story[l]"
                            download
                            class="ml-1 font-semibold uppercase underline"
                            >{{ l }}</a
                        >
                    </p>
                </template>
                <p v-else class="text-xs text-gris-600">
                    Créées à la publication, dans les 4 langues : une pour les
                    liens partagés, une pour les stories.
                </p>
                <button
                    v-if="droits.modifier || droits.publier"
                    type="button"
                    class="bouton-contour w-full"
                    :disabled="images || form.isDirty"
                    @click="action('images')"
                >
                    <RefreshCw
                        :class="['size-4', { 'animate-spin': images }]"
                    />
                    {{
                        images
                            ? 'Création…'
                            : projet.images_partage
                              ? 'Recréer'
                              : 'Créer maintenant'
                    }}
                </button>
            </section>

            <button
                v-if="projet && droits.supprimer"
                type="button"
                class="bouton-danger w-full"
                @click="supprimer"
            >
                <Trash2 class="size-4" /> Supprimer le projet
            </button>
        </aside>

        <div
            v-if="!lectureSeule"
            class="fixed inset-x-0 bottom-0 z-20 flex items-center gap-3 border-t border-gris-200 bg-white p-3 lg:hidden"
        >
            <p v-if="form.isDirty" class="flex-1 text-xs text-rouge">
                Modifications non enregistrées
            </p>
            <button
                type="submit"
                class="bouton-noir ml-auto"
                :disabled="form.processing"
            >
                {{ projet ? 'Enregistrer' : 'Créer le brouillon' }}
            </button>
        </div>
        <div class="h-16 lg:hidden" aria-hidden="true" />
    </form>
</template>
