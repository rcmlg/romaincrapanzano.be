<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { MessageCircle, Search } from '@lucide/vue';
import { reactive } from 'vue';
import EnTete from '@/components/admin/EnTete.vue';
import Pagination from '@/components/admin/Pagination.vue';
import BadgeCandidature from '@/components/recrutement/BadgeCandidature.vue';
import { useAdmin } from '@/composables/useAdmin';
import { STATUTS_CANDIDATURE } from '@/lib/recrutement';

const props = defineProps<{
    candidatures: {
        data: {
            id: number;
            statut: string;
            candidat: string;
            email: string;
            offre: string;
            score: number | null;
            score_min: number | null;
            assignee: string | null;
            non_lus: number;
            langue: string;
            envoyee_le: string;
        }[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
    };
    offres: { id: number; titre: string }[];
    filtres: {
        statut: string | null;
        offre: number | null;
        q: string;
        miennes: boolean;
    };
}>();

const { url, peut, dateCourte } = useAdmin();
const filtres = reactive({ ...props.filtres });

function appliquer() {
    router.get(
        url('admin/recrutement/candidatures'),
        Object.fromEntries(
            Object.entries({
                ...filtres,
                miennes: filtres.miennes ? 1 : null,
            }).filter(([, v]) => v !== null && v !== ''),
        ),
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
</script>

<template>
    <Head title="Candidatures" />

    <EnTete
        titre="Candidatures"
        :description="`${candidatures.total} candidature(s)`"
    >
        <Link
            v-if="peut('recrutement.gerer')"
            :href="url('admin/recrutement/offres')"
            class="bouton-contour"
            >Offres</Link
        >
    </EnTete>

    <form
        class="mb-4 flex flex-wrap items-end gap-2"
        @submit.prevent="appliquer"
    >
        <label class="relative min-w-56 flex-1">
            <span class="sr-only">Rechercher</span>
            <Search class="absolute top-3 left-3 size-4 text-gris-400" />
            <input
                v-model="filtres.q"
                type="search"
                class="champ pl-9"
                placeholder="Nom ou e-mail"
            />
        </label>
        <select
            v-model="filtres.offre"
            class="champ w-auto"
            aria-label="Offre"
            @change="appliquer"
        >
            <option :value="null">Toutes les offres</option>
            <option v-for="o in offres" :key="o.id" :value="o.id">
                {{ o.titre }}
            </option>
        </select>
        <select
            v-model="filtres.statut"
            class="champ w-auto"
            aria-label="Statut"
            @change="appliquer"
        >
            <option :value="null">Tous les statuts</option>
            <option
                v-for="(libelle, cle) in STATUTS_CANDIDATURE"
                :key="cle"
                :value="cle"
            >
                {{ libelle }}
            </option>
        </select>
        <label
            class="flex h-11 items-center gap-2 border border-gris-300 bg-white px-3 text-sm"
        >
            <input
                v-model="filtres.miennes"
                type="checkbox"
                class="size-4 accent-ink"
                @change="appliquer"
            />
            Qui me sont confiées
        </label>
    </form>

    <div
        v-if="candidatures.data.length"
        class="overflow-x-auto border border-gris-200 bg-white"
    >
        <table class="w-full text-sm">
            <thead
                class="border-b border-gris-200 bg-gris-50 text-left text-xs tracking-[0.08em] text-gris-600 uppercase"
            >
                <tr>
                    <th class="px-4 py-3 font-semibold">Candidat</th>
                    <th class="px-4 py-3 font-semibold">Offre</th>
                    <th class="px-4 py-3 font-semibold">Score</th>
                    <th class="px-4 py-3 font-semibold">Statut</th>
                    <th class="px-4 py-3 font-semibold">Suivi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gris-200">
                <tr
                    v-for="c in candidatures.data"
                    :key="c.id"
                    class="hover:bg-gris-50"
                >
                    <td class="px-4 py-3">
                        <Link
                            :href="
                                url(`admin/recrutement/candidatures/${c.id}`)
                            "
                            class="font-semibold hover:underline"
                        >
                            {{ c.candidat }}
                        </Link>
                        <p class="text-xs text-gris-600">
                            {{ c.email }} · {{ c.langue.toUpperCase() }} ·
                            {{ dateCourte(c.envoyee_le) }}
                        </p>
                    </td>
                    <td class="px-4 py-3 text-gris-700">{{ c.offre }}</td>
                    <td class="px-4 py-3">
                        <span
                            v-if="c.score !== null"
                            :class="[
                                'font-semibold tabular-nums',
                                c.score_min !== null && c.score < c.score_min
                                    ? 'text-rouge'
                                    : '',
                            ]"
                            >{{ c.score }}</span
                        >
                        <span v-else class="text-gris-400">—</span>
                    </td>
                    <td class="px-4 py-3">
                        <BadgeCandidature
                            :statut="c.statut"
                            :libelle="STATUTS_CANDIDATURE[c.statut]"
                        />
                    </td>
                    <td class="px-4 py-3 text-xs text-gris-600">
                        <span
                            v-if="c.non_lus"
                            class="mr-2 inline-flex items-center gap-1 font-semibold text-ink"
                        >
                            <MessageCircle class="size-3.5 fill-jaune" />
                            {{ c.non_lus }}
                        </span>
                        {{ c.assignee ?? 'Non assignée' }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <p v-else class="panneau text-sm text-gris-600">
        Aucune candidature avec ces filtres.
    </p>

    <Pagination :liens="candidatures.links" />
</template>
