<script setup lang="ts">
import { copie } from '@/lib/copie';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import Champ from '@/components/admin/Champ.vue';
import EnTete from '@/components/admin/EnTete.vue';
import { LANGUES, useAdmin } from '@/composables/useAdmin';
import type { Langue } from '@/composables/useAdmin';
import { STATUTS_CANDIDATURE } from '@/lib/recrutement';

type Contenu = Record<Langue, { titre: string; texte: string }>;

type ReponseType = {
    id: number;
    statut: string | null;
    ordre: number;
    contenu: Contenu;
};

defineProps<{ reponses: ReponseType[] }>();

const { url } = useAdmin();

function vide(): Contenu {
    return Object.fromEntries(
        LANGUES.map((l) => [l, { titre: '', texte: '' }]),
    ) as Contenu;
}

const edition = ref<number | 'nouvelle' | null>(null);
const langue = ref<Langue>('fr');
const form = useForm<{
    statut: string | null;
    ordre: number;
    contenu: Contenu;
}>({ statut: null, ordre: 0, contenu: vide() });
const erreurs = computed(
    () => form.errors as Record<string, string | undefined>,
);

function ouvrir(r?: ReponseType) {
    form.clearErrors();
    form.statut = r?.statut ?? null;
    form.ordre = r?.ordre ?? 0;
    form.contenu = r ? copie(r.contenu) : vide();
    edition.value = r?.id ?? 'nouvelle';
    langue.value = 'fr';
}

function enregistrer() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (edition.value = null),
    };

    if (edition.value === 'nouvelle') {
        form.post(url('admin/recrutement/reponses-types'), options);
    } else {
        form.put(
            url(`admin/recrutement/reponses-types/${edition.value}`),
            options,
        );
    }
}

function supprimer(r: ReponseType) {
    if (
        window.confirm(
            `Supprimer « ${r.contenu.fr.titre || LANGUES.map((l) => r.contenu[l].titre).find(Boolean)} » ?`,
        )
    ) {
        router.delete(url(`admin/recrutement/reponses-types/${r.id}`), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head title="Réponses types" />

    <EnTete
        titre="Réponses types"
        description="Textes prêts à l'emploi pour écrire aux candidats, dans leur langue. :nom et :offre sont remplacés automatiquement."
    >
        <button type="button" class="bouton-noir" @click="ouvrir()">
            <Plus class="size-4" /> Nouvelle réponse
        </button>
    </EnTete>

    <form
        v-if="edition !== null"
        class="panneau mb-6 space-y-4"
        @submit.prevent="enregistrer"
    >
        <div class="flex flex-wrap items-end gap-4">
            <Champ libelle="Pour quel statut" pour="statut" class="w-64">
                <select id="statut" v-model="form.statut" class="champ">
                    <option :value="null">Tous (messages)</option>
                    <option
                        v-for="(libelle, cle) in STATUTS_CANDIDATURE"
                        :key="cle"
                        :value="cle"
                    >
                        {{ libelle }}
                    </option>
                </select>
            </Champ>
            <Champ libelle="Ordre" pour="ordre" class="w-24">
                <input
                    id="ordre"
                    v-model.number="form.ordre"
                    type="number"
                    min="0"
                    class="champ"
                />
            </Champ>
            <div class="flex gap-1">
                <button
                    v-for="l in LANGUES"
                    :key="l"
                    type="button"
                    :class="[
                        'h-11 px-3 text-xs font-semibold uppercase',
                        langue === l
                            ? 'bg-ink text-white'
                            : 'border border-gris-300 hover:border-ink',
                    ]"
                    @click="langue = l"
                >
                    {{ l
                    }}<span
                        v-if="!form.contenu[l].texte"
                        class="ml-1 text-gris-400"
                        >○</span
                    >
                </button>
            </div>
        </div>
        <Champ :libelle="`Titre (${langue.toUpperCase()})`">
            <input
                v-model="form.contenu[langue].titre"
                class="champ"
                maxlength="120"
            />
        </Champ>
        <Champ
            :libelle="`Texte (${langue.toUpperCase()})`"
            :erreur="erreurs.contenu"
        >
            <textarea
                v-model="form.contenu[langue].texte"
                rows="6"
                class="champ"
                maxlength="5000"
            />
        </Champ>
        <div class="flex gap-2">
            <button
                type="submit"
                class="bouton-noir"
                :disabled="form.processing"
            >
                Enregistrer
            </button>
            <button
                type="button"
                class="bouton-contour"
                @click="edition = null"
            >
                Annuler
            </button>
        </div>
    </form>

    <ul
        v-if="reponses.length"
        class="divide-y divide-gris-200 border border-gris-200 bg-white"
    >
        <li
            v-for="r in reponses"
            :key="r.id"
            class="flex items-start gap-3 px-4 py-3"
        >
            <div class="min-w-0 flex-1">
                <p class="font-semibold">
                    {{
                        r.contenu.fr.titre ||
                        LANGUES.map((l) => r.contenu[l].titre).find(Boolean)
                    }}
                </p>
                <p class="text-xs text-gris-600">
                    {{
                        r.statut
                            ? STATUTS_CANDIDATURE[r.statut]
                            : 'Tous statuts'
                    }}
                    ·
                    {{
                        LANGUES.filter((l) => r.contenu[l].texte)
                            .map((l) => l.toUpperCase())
                            .join(' ')
                    }}
                </p>
                <p class="mt-1 line-clamp-2 text-sm text-gris-700">
                    {{ LANGUES.map((l) => r.contenu[l].texte).find(Boolean) }}
                </p>
            </div>
            <button
                type="button"
                class="p-2 hover:bg-gris-100"
                title="Modifier"
                @click="ouvrir(r)"
            >
                <Pencil class="size-4" />
            </button>
            <button
                type="button"
                class="p-2 text-rouge hover:bg-gris-100"
                title="Supprimer"
                @click="supprimer(r)"
            >
                <Trash2 class="size-4" />
            </button>
        </li>
    </ul>
    <p v-else-if="edition === null" class="panneau text-sm text-gris-600">
        Aucune réponse type.
    </p>
</template>
