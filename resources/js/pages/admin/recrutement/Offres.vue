<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ExternalLink, Pencil, Plus } from '@lucide/vue';
import EnTete from '@/components/admin/EnTete.vue';
import PastillesLangues from '@/components/admin/PastillesLangues.vue';
import { useAdmin } from '@/composables/useAdmin';
import { STATUTS_OFFRE, TYPES_OFFRE } from '@/lib/recrutement';

defineProps<{
    offres: {
        id: number;
        titre: string;
        slug: string;
        statut: string;
        type: string;
        mode: string;
        recruteur: string;
        langues: string[];
        langues_incompletes: string[];
        candidatures: number;
        a_examiner: number;
        acceptees: number;
        places: number | null;
        ferme_le: string | null;
        programmee_le: string | null;
        url: string | null;
    }[];
}>();

const { url, dateCourte, dateHeure } = useAdmin();

function statut(o: { statut: string; programmee_le: string | null }) {
    return STATUTS_OFFRE[o.programmee_le ? 'programmee' : o.statut];
}
</script>

<template>
    <Head title="Offres" />

    <EnTete
        titre="Offres"
        description="Bénévolat, stages et postes rémunérés, en session (avec date de clôture) ou en continu."
    >
        <Link :href="url('admin/recrutement/tests')" class="bouton-contour"
            >Tests</Link
        >
        <Link
            :href="url('admin/recrutement/offres/create')"
            class="bouton-noir"
        >
            <Plus class="size-4" /> Nouvelle offre
        </Link>
    </EnTete>

    <div
        v-if="offres.length"
        class="overflow-x-auto border border-gris-200 bg-white"
    >
        <table class="w-full text-sm">
            <thead
                class="border-b border-gris-200 bg-gris-50 text-left text-xs tracking-[0.08em] text-gris-600 uppercase"
            >
                <tr>
                    <th class="px-4 py-3 font-semibold">Offre</th>
                    <th class="px-4 py-3 font-semibold">Statut</th>
                    <th class="px-4 py-3 font-semibold">Candidatures</th>
                    <th class="px-4 py-3 font-semibold">Langues</th>
                    <th class="px-4 py-3" />
                </tr>
            </thead>
            <tbody class="divide-y divide-gris-200">
                <tr v-for="o in offres" :key="o.id" class="hover:bg-gris-50">
                    <td class="px-4 py-3">
                        <Link
                            :href="url(`admin/recrutement/offres/${o.id}/edit`)"
                            class="font-semibold hover:underline"
                        >
                            {{ o.titre }}
                        </Link>
                        <p class="text-xs text-gris-600">
                            {{ TYPES_OFFRE[o.type] }} · {{ o.recruteur }} ·
                            {{
                                o.mode === 'session'
                                    ? `session jusqu'au ${o.ferme_le ? dateCourte(o.ferme_le) : '?'}`
                                    : 'en continu'
                            }}
                        </p>
                    </td>
                    <td class="px-4 py-3">
                        <span
                            :class="[
                                'inline-flex h-6 items-center px-2 text-[10px] font-semibold tracking-[0.1em] uppercase',
                                statut(o)?.[1],
                            ]"
                        >
                            {{ statut(o)?.[0] }}
                        </span>
                        <p
                            v-if="o.programmee_le"
                            class="mt-1 text-xs text-gris-600"
                        >
                            candidatures le {{ dateHeure(o.programmee_le) }}
                        </p>
                    </td>
                    <td class="px-4 py-3">
                        <Link
                            :href="
                                url(
                                    `admin/recrutement/candidatures?offre=${o.id}`,
                                )
                            "
                            class="hover:underline"
                        >
                            {{ o.candidatures }}
                            <span
                                v-if="o.a_examiner"
                                class="ml-1 bg-jaune px-1.5 text-xs font-semibold"
                                >{{ o.a_examiner }} à examiner</span
                            >
                        </Link>
                        <p v-if="o.places" class="text-xs text-gris-600">
                            {{ o.acceptees }} / {{ o.places }} place(s)
                        </p>
                    </td>
                    <td class="px-4 py-3">
                        <PastillesLangues
                            :incompletes="o.langues_incompletes"
                            :langues="o.langues"
                        />
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-1">
                            <a
                                v-if="o.url"
                                :href="o.url"
                                target="_blank"
                                rel="noopener"
                                class="p-2 hover:bg-gris-100"
                                title="Voir sur le site"
                            >
                                <ExternalLink class="size-4" />
                            </a>
                            <Link
                                :href="
                                    url(`admin/recrutement/offres/${o.id}/edit`)
                                "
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
        Aucune offre. Commence par un formulaire de candidature et, si besoin,
        un test, puis crée l'offre.
    </p>
</template>
