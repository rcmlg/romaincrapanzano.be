<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Search, Star } from '@lucide/vue';
import { onUnmounted, ref, watch } from 'vue';
import BadgeStatut from '@/components/admin/BadgeStatut.vue';
import EnTete from '@/components/admin/EnTete.vue';
import PastillesLangues from '@/components/admin/PastillesLangues.vue';
import Jauge from '@/components/site/Jauge.vue';
import { useAdmin } from '@/composables/useAdmin';
import { useSite } from '@/composables/useSite';
import type { ProjetResume } from '@/types/admin';

type Ligne = ProjetResume & {
    client: string | null;
    auteur: string | null;
    mis_en_avant: boolean;
};

const props = defineProps<{
    projets: {
        data: Ligne[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
    };
    filtres: { q: string; statut: string | null; categorie: string | null };
}>();

const { url, peut } = useAdmin();
const { t } = useSite();

const q = ref(props.filtres.q);
const statut = ref(props.filtres.statut ?? '');
const categorie = ref(props.filtres.categorie ?? '');

let minuteur: ReturnType<typeof setTimeout> | undefined;

function filtrer() {
    router.get(
        url('admin/projets'),
        Object.fromEntries(
            Object.entries({
                q: q.value,
                statut: statut.value,
                categorie: categorie.value,
            }).filter(([, v]) => v),
        ),
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

watch([statut, categorie], filtrer);
watch(q, () => {
    clearTimeout(minuteur);
    minuteur = setTimeout(filtrer, 300);
});
onUnmounted(() => clearTimeout(minuteur));
</script>

<template>
    <Head title="Projets" />

    <EnTete
        titre="Projets"
        :description="`${projets.total} projet${projets.total > 1 ? 's' : ''}, dans l'ordre du site.`"
    >
        <Link
            v-if="peut('projets.creer')"
            :href="url('admin/projets/create')"
            class="bouton-noir"
        >
            <Plus class="size-4" /> Nouveau projet
        </Link>
    </EnTete>

    <div class="mb-4 grid gap-2 sm:grid-cols-[minmax(0,1fr)_11rem_11rem]">
        <label class="relative">
            <span class="sr-only">Rechercher</span>
            <Search
                class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gris-500"
            />
            <input
                v-model="q"
                type="search"
                class="champ pl-9"
                placeholder="Rechercher un projet ou un client…"
            />
        </label>
        <select v-model="statut" class="champ" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <option value="brouillon">Brouillons</option>
            <option value="publie">En ligne</option>
        </select>
        <select v-model="categorie" class="champ" aria-label="Catégorie">
            <option value="">Pro et perso</option>
            <option value="pro">Pro</option>
            <option value="perso">Perso</option>
        </select>
    </div>

    <div class="overflow-x-auto border border-gris-200 bg-white">
        <table class="w-full min-w-[720px] text-sm">
            <thead
                class="border-b border-gris-200 text-left text-[11px] tracking-[0.1em] text-gris-600 uppercase"
            >
                <tr>
                    <th class="px-4 py-3 font-semibold">Projet</th>
                    <th class="px-4 py-3 font-semibold">Secteur</th>
                    <th class="px-4 py-3 font-semibold">Avancement</th>
                    <th class="px-4 py-3 font-semibold">Langues</th>
                    <th class="px-4 py-3 font-semibold">Statut</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gris-200">
                <tr
                    v-for="p in projets.data"
                    :key="p.id"
                    class="hover:bg-gris-50"
                >
                    <td class="px-4 py-3">
                        <Link
                            :href="url(`admin/projets/${p.id}/edit`)"
                            class="inline-flex items-center gap-1.5 font-semibold hover:underline"
                        >
                            {{ p.nom }}
                            <Star
                                v-if="p.mis_en_avant"
                                class="size-3.5 fill-jaune"
                                role="img"
                                aria-label="À la une"
                            />
                        </Link>
                        <span class="block text-xs text-gris-600">
                            {{ t(`categories.${p.categorie}`)
                            }}<template v-if="p.client">
                                · pour {{ p.client }}</template
                            ><template v-if="p.a_confirmer">
                                · notes à vérifier</template
                            >
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gris-700">
                        {{ t(`secteurs.${p.secteur}`) }}
                        <span v-if="p.etat !== 'actif'" class="block text-xs">
                            {{ t(`etats.${p.etat}`) }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <Jauge :niveau="p.avancement" taille="xs" />
                    </td>
                    <td class="px-4 py-3">
                        <PastillesLangues
                            :incompletes="p.langues_incompletes"
                        />
                    </td>
                    <td class="px-4 py-3">
                        <BadgeStatut :statut="p.statut" />
                    </td>
                </tr>
                <tr v-if="!projets.data.length">
                    <td
                        colspan="5"
                        class="px-4 py-10 text-center text-gris-600"
                    >
                        Aucun projet ne correspond.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <nav
        v-if="projets.links.length > 3"
        class="mt-4 flex flex-wrap gap-1"
        aria-label="Pagination"
    >
        <template v-for="(l, i) in projets.links" :key="i">
            <Link
                v-if="l.url"
                :href="l.url"
                preserve-scroll
                :class="[
                    'flex h-9 min-w-9 items-center justify-center border px-2 text-sm',
                    l.active
                        ? 'border-ink bg-ink text-white'
                        : 'border-gris-300 bg-white hover:border-ink',
                ]"
                ><span v-html="l.label"
            /></Link>
            <span
                v-else
                class="flex h-9 min-w-9 items-center justify-center px-2 text-sm text-gris-500"
                v-html="l.label"
            />
        </template>
    </nav>
</template>
