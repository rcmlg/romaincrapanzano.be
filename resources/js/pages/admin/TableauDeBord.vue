<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, Eye, Plus } from '@lucide/vue';
import EnTete from '@/components/admin/EnTete.vue';
import PastillesLangues from '@/components/admin/PastillesLangues.vue';
import Jauge from '@/components/site/Jauge.vue';
import { useAdmin } from '@/composables/useAdmin';
import type { ProjetResume } from '@/types/admin';

defineProps<{
    stats: {
        publies: number;
        brouillons: number;
        a_confirmer: number;
        a_traduire: number;
    } | null;
    recrutement: {
        a_examiner: number;
        miennes: number;
        non_lus: number;
        offres_ouvertes: number;
    } | null;
    brouillons: ProjetResume[];
    publies: ProjetResume[];
}>();

const { url, peut, dateCourte } = useAdmin();
</script>

<template>
    <Head title="Tableau de bord" />

    <EnTete
        titre="Tableau de bord"
        description="Où en est ton portfolio, et ce qu'il reste à faire."
    >
        <button
            v-if="stats"
            type="button"
            class="bouton-contour"
            @click="router.post(url('admin/apercu'))"
        >
            <Eye class="size-4" /> Aperçu du site
        </button>
        <Link
            v-if="peut('projets.creer')"
            :href="url('admin/projets/create')"
            class="bouton-noir"
        >
            <Plus class="size-4" /> Nouveau projet
        </Link>
    </EnTete>

    <section v-if="recrutement" class="mb-8">
        <div class="mb-3 flex items-center justify-between gap-4">
            <h2 class="text-sm titre">Recrutement</h2>
            <Link
                :href="url('admin/recrutement/candidatures')"
                class="inline-flex items-center gap-1 text-xs font-semibold hover:underline"
            >
                Voir les candidatures <ArrowRight class="size-3.5" />
            </Link>
        </div>
        <dl
            class="grid grid-cols-2 gap-px border border-gris-200 bg-gris-200 lg:grid-cols-4"
        >
            <div
                v-for="s in [
                    {
                        libelle: 'À examiner',
                        valeur: recrutement.a_examiner,
                        lien: 'admin/recrutement/candidatures',
                    },
                    {
                        libelle: 'Qui me sont confiées',
                        valeur: recrutement.miennes,
                        lien: 'admin/recrutement/candidatures?miennes=1',
                    },
                    {
                        libelle: 'Messages non lus',
                        valeur: recrutement.non_lus,
                        lien: 'admin/recrutement/candidatures',
                    },
                    {
                        libelle: 'Offres ouvertes',
                        valeur: recrutement.offres_ouvertes,
                        lien: peut('recrutement.gerer')
                            ? 'admin/recrutement/offres'
                            : 'admin/recrutement/candidatures',
                    },
                ]"
                :key="s.libelle"
                class="bg-white"
            >
                <Link :href="url(s.lien)" class="block p-5 hover:bg-gris-50">
                    <dt
                        class="text-xs font-semibold tracking-[0.1em] text-gris-600 uppercase"
                    >
                        {{ s.libelle }}
                    </dt>
                    <dd class="mt-2 text-4xl titre">{{ s.valeur }}</dd>
                </Link>
            </div>
        </dl>
    </section>

    <template v-if="stats">
        <p
            v-if="!stats.publies"
            class="mb-6 border-l-4 border-jaune bg-white p-4 text-sm leading-relaxed"
        >
            <strong>Aucun projet n'est en ligne.</strong> Relis chaque brouillon
            et ses notes internes, puis publie ceux que tu veux montrer. En
            attendant, « Aperçu du site » te montre le résultat avec les
            brouillons.
        </p>

        <dl
            class="grid grid-cols-2 gap-px border border-gris-200 bg-gris-200 lg:grid-cols-4"
        >
            <div
                v-for="s in [
                    { libelle: 'En ligne', valeur: stats.publies },
                    { libelle: 'Brouillons', valeur: stats.brouillons },
                    { libelle: 'À vérifier', valeur: stats.a_confirmer },
                    { libelle: 'À traduire', valeur: stats.a_traduire },
                ]"
                :key="s.libelle"
                class="bg-white p-5"
            >
                <dt
                    class="text-xs font-semibold tracking-[0.1em] text-gris-600 uppercase"
                >
                    {{ s.libelle }}
                </dt>
                <dd class="mt-2 text-4xl titre">{{ s.valeur }}</dd>
            </div>
        </dl>

        <div class="mt-8 grid items-start gap-6 lg:grid-cols-2">
            <section
                v-for="bloc in [
                    {
                        titre: 'Brouillons',
                        liste: brouillons,
                        vide: 'Aucun brouillon.',
                    },
                    {
                        titre: 'En ligne',
                        liste: publies,
                        vide: 'Aucun projet publié pour l\'instant.',
                    },
                ]"
                :key="bloc.titre"
                class="panneau"
            >
                <h2 class="text-sm titre">{{ bloc.titre }}</h2>
                <ul
                    v-if="bloc.liste.length"
                    class="mt-4 divide-y divide-gris-200"
                >
                    <li v-for="p in bloc.liste" :key="p.id">
                        <Link
                            :href="url(`admin/projets/${p.id}/edit`)"
                            class="flex items-center gap-3 py-3 hover:bg-gris-50"
                        >
                            <Jauge :niveau="p.avancement" taille="sm" />
                            <span class="min-w-0 flex-1">
                                <span
                                    class="block truncate text-sm font-semibold"
                                    >{{ p.nom }}</span
                                >
                                <span class="text-xs text-gris-600">
                                    {{
                                        p.a_confirmer
                                            ? 'Notes à vérifier'
                                            : `Modifié le ${dateCourte(p.modifie_le)}`
                                    }}
                                </span>
                            </span>
                            <PastillesLangues
                                :incompletes="p.langues_incompletes"
                                class="hidden sm:inline-flex"
                            />
                        </Link>
                    </li>
                </ul>
                <p v-else class="mt-4 text-sm text-gris-600">{{ bloc.vide }}</p>
            </section>
        </div>
    </template>
</template>
