<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Download } from '@lucide/vue';
import EnTete from '@/components/admin/EnTete.vue';
import Pagination from '@/components/admin/Pagination.vue';
import { useAdmin } from '@/composables/useAdmin';

type Page<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
};

defineProps<{
    formulaire: { id: number; nom: string };
    colonnes: string[];
    reponses: Page<{
        id: number;
        statut: string;
        langue: string;
        recue_le: string;
        apercu: string[];
    }>;
    filtres: { statut: string | null };
}>();

const { url, dateCourte } = useAdmin();

const STATUTS: Record<string, [string, string]> = {
    nouvelle: ['Nouvelle', 'bg-jaune'],
    lue: ['Lue', 'bg-gris-100'],
    traitee: ['Traitée', 'bg-ink text-white'],
};
</script>

<template>
    <Head :title="`Réponses · ${formulaire.nom}`" />

    <Link
        :href="url('admin/formulaires')"
        class="mb-4 inline-flex items-center gap-2 text-xs font-semibold tracking-[0.1em] text-gris-600 uppercase hover:text-ink"
    >
        <ArrowLeft class="size-4" /> Formulaires
    </Link>

    <EnTete
        :titre="formulaire.nom"
        :description="`${reponses.total} réponse(s)`"
    >
        <a
            :href="url(`admin/formulaires/${formulaire.id}/reponses/export`)"
            class="bouton-contour"
        >
            <Download class="size-4" /> Export CSV
        </a>
    </EnTete>

    <nav class="mb-4 flex flex-wrap gap-1">
        <Link
            v-for="s in [null, 'nouvelle', 'lue', 'traitee']"
            :key="String(s)"
            :href="
                url(
                    `admin/formulaires/${formulaire.id}/reponses${s ? `?statut=${s}` : ''}`,
                )
            "
            :class="[
                'inline-flex h-9 items-center px-3 text-xs font-semibold tracking-[0.08em] uppercase',
                filtres.statut === s
                    ? 'bg-ink text-white'
                    : 'border border-gris-300 bg-white hover:border-ink',
            ]"
        >
            {{ s ? STATUTS[s][0] : 'Toutes' }}
        </Link>
    </nav>

    <div
        v-if="reponses.data.length"
        class="overflow-x-auto border border-gris-200 bg-white"
    >
        <table class="w-full text-sm">
            <thead
                class="border-b border-gris-200 bg-gris-50 text-left text-xs tracking-[0.08em] text-gris-600 uppercase"
            >
                <tr>
                    <th class="px-4 py-3 font-semibold">N°</th>
                    <th class="px-4 py-3 font-semibold">Reçue le</th>
                    <th
                        v-for="c in colonnes"
                        :key="c"
                        class="max-w-56 truncate px-4 py-3 font-semibold"
                    >
                        {{ c }}
                    </th>
                    <th class="px-4 py-3 font-semibold">Statut</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gris-200">
                <tr
                    v-for="r in reponses.data"
                    :key="r.id"
                    class="hover:bg-gris-50"
                >
                    <td class="px-4 py-3">
                        <Link
                            :href="
                                url(
                                    `admin/formulaires/${formulaire.id}/reponses/${r.id}`,
                                )
                            "
                            class="font-semibold hover:underline"
                        >
                            #{{ r.id }}
                        </Link>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-gris-700">
                        {{ dateCourte(r.recue_le) }} ·
                        {{ r.langue.toUpperCase() }}
                    </td>
                    <td
                        v-for="(v, i) in r.apercu"
                        :key="i"
                        class="max-w-56 truncate px-4 py-3"
                    >
                        {{ v || '—' }}
                    </td>
                    <td class="px-4 py-3">
                        <span
                            :class="[
                                'inline-flex h-6 items-center px-2 text-[10px] font-semibold tracking-[0.1em] uppercase',
                                STATUTS[r.statut]?.[1],
                            ]"
                        >
                            {{ STATUTS[r.statut]?.[0] }}
                        </span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <p v-else class="panneau text-sm text-gris-600">Aucune réponse.</p>

    <Pagination :liens="reponses.links" />
</template>
