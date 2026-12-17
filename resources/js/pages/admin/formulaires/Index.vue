<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Copy, ExternalLink, Inbox, Pencil, Plus } from '@lucide/vue';
import EnTete from '@/components/admin/EnTete.vue';
import { useAdmin } from '@/composables/useAdmin';

defineProps<{
    formulaires: {
        id: number;
        nom: string;
        slug: string;
        statut: string;
        public: boolean;
        langues: string[];
        champs: number;
        reponses: number;
        nouvelles: number;
        offres: number;
        url: string | null;
        modifie_le: string;
    }[];
}>();

const { url, peut, dateCourte } = useAdmin();

const statuts: Record<string, [string, string]> = {
    brouillon: ['Brouillon', 'bg-jaune'],
    publie: ['Publié', 'bg-ink text-white'],
    ferme: ['Fermé', 'border border-gris-400 text-gris-600'],
};
</script>

<template>
    <Head title="Formulaires" />

    <EnTete
        titre="Formulaires"
        description="Formulaires publics (contact, inscriptions, sondages) et formulaires de candidature liés aux offres."
    >
        <Link :href="url('admin/formulaires/create')" class="bouton-noir">
            <Plus class="size-4" /> Nouveau formulaire
        </Link>
    </EnTete>

    <div
        v-if="formulaires.length"
        class="overflow-x-auto border border-gris-200 bg-white"
    >
        <table class="w-full text-sm">
            <thead
                class="border-b border-gris-200 bg-gris-50 text-left text-xs tracking-[0.08em] text-gris-600 uppercase"
            >
                <tr>
                    <th class="px-4 py-3 font-semibold">Formulaire</th>
                    <th class="px-4 py-3 font-semibold">Statut</th>
                    <th class="px-4 py-3 font-semibold">Utilisation</th>
                    <th class="px-4 py-3 font-semibold">Réponses</th>
                    <th class="px-4 py-3" />
                </tr>
            </thead>
            <tbody class="divide-y divide-gris-200">
                <tr
                    v-for="f in formulaires"
                    :key="f.id"
                    class="hover:bg-gris-50"
                >
                    <td class="px-4 py-3">
                        <Link
                            :href="url(`admin/formulaires/${f.id}/edit`)"
                            class="font-semibold hover:underline"
                        >
                            {{ f.nom }}
                        </Link>
                        <p class="text-xs text-gris-600">
                            {{ f.champs }} champ(s) ·
                            {{
                                f.langues.map((l) => l.toUpperCase()).join(' ')
                            }}
                            · modifié le {{ dateCourte(f.modifie_le) }}
                        </p>
                    </td>
                    <td class="px-4 py-3">
                        <span
                            :class="[
                                'inline-flex h-6 items-center px-2 text-[10px] font-semibold tracking-[0.1em] uppercase',
                                statuts[f.statut]?.[1],
                            ]"
                            >{{ statuts[f.statut]?.[0] }}</span
                        >
                    </td>
                    <td class="px-4 py-3 text-gris-700">
                        <template v-if="f.offres"
                            >Candidature ({{ f.offres }} offre(s))</template
                        >
                        <template v-if="f.offres && f.public"> · </template>
                        <template v-if="f.public">Page publique</template>
                        <template v-if="!f.offres && !f.public">—</template>
                    </td>
                    <td class="px-4 py-3">
                        <Link
                            v-if="peut('formulaires.reponses') && f.public"
                            :href="url(`admin/formulaires/${f.id}/reponses`)"
                            class="inline-flex items-center gap-1.5 hover:underline"
                        >
                            <Inbox class="size-4" /> {{ f.reponses }}
                            <span
                                v-if="f.nouvelles"
                                class="bg-jaune px-1.5 text-xs font-semibold"
                            >
                                {{ f.nouvelles }} nouvelle(s)
                            </span>
                        </Link>
                        <span v-else class="text-gris-500">—</span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-1">
                            <a
                                v-if="f.url"
                                :href="f.url"
                                target="_blank"
                                rel="noopener"
                                class="p-2 hover:bg-gris-100"
                                title="Voir la page publique"
                            >
                                <ExternalLink class="size-4" />
                            </a>
                            <button
                                type="button"
                                class="p-2 hover:bg-gris-100"
                                title="Dupliquer"
                                @click="
                                    router.post(
                                        url(
                                            `admin/formulaires/${f.id}/dupliquer`,
                                        ),
                                    )
                                "
                            >
                                <Copy class="size-4" />
                            </button>
                            <Link
                                :href="url(`admin/formulaires/${f.id}/edit`)"
                                class="p-2 hover:bg-gris-100"
                                title="Modifier"
                            >
                                <Pencil class="size-4" />
                            </Link>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <p v-else class="panneau text-sm text-gris-600">
        Aucun formulaire. Crée-en un pour une page publique ou pour une offre.
    </p>
</template>
