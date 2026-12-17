<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowRight, LogOut, Mail, MessageCircle, Trash2 } from '@lucide/vue';
import BadgeCandidature from '@/components/recrutement/BadgeCandidature.vue';
import { useTextes } from '@/composables/useTextes';

type Resume = {
    id: number;
    statut: string;
    offre: { titre: string; type: string; recruteur: string };
    envoyee_le: string;
    url: string;
    non_lus: number;
};

const props = defineProps<{
    candidat: { nom: string; email: string; appareils: number };
    candidatures: Resume[];
    lien_envoye: boolean;
    conservation_mois: number;
    liens: Record<string, string>;
    textes: Record<string, unknown>;
}>();

const { t, date } = useTextes(() => props.textes);
const formLien = useForm({ email: props.candidat.email });

function deconnecter(partout: boolean) {
    router.post(props.liens.deconnexion, { partout });
}

function supprimer() {
    if (window.confirm(t('dossier.supprimer_confirmer'))) {
        router.delete(props.liens.supprimer);
    }
}
</script>

<template>
    <Head :title="t('dossier.titre')" />

    <section class="mx-auto max-w-4xl px-4 py-12 sm:px-6 sm:py-16">
        <p class="surtitre text-gris-600">{{ t('dossier.titre') }}</p>
        <h1 class="mt-4 text-3xl titre sm:text-4xl">
            {{ t('dossier.bonjour', { nom: candidat.nom }) }}
        </h1>
        <p class="mt-3 text-gris-700">{{ t('dossier.intro') }}</p>
        <p class="mt-1 text-sm text-gris-500">{{ candidat.email }}</p>

        <h2 class="mt-12 text-xl titre">{{ t('dossier.candidatures') }}</h2>
        <ul
            v-if="candidatures.length"
            class="mt-4 divide-y divide-gris-200 border border-gris-200"
        >
            <li v-for="c in candidatures" :key="c.id">
                <Link
                    :href="c.url"
                    class="flex flex-col gap-3 p-5 hover:bg-gris-50 sm:flex-row sm:items-center"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold">{{
                            c.offre.titre
                        }}</span>
                        <span class="text-sm text-gris-600">
                            {{ t(`types.${c.offre.type}`) }} ·
                            {{ c.offre.recruteur }} ·
                            {{
                                t('dossier.envoyee_le', {
                                    date: date(c.envoyee_le),
                                })
                            }}
                        </span>
                        <span
                            v-if="c.non_lus"
                            class="mt-1 flex items-center gap-1.5 text-sm font-semibold"
                        >
                            <MessageCircle
                                class="size-4 fill-jaune"
                                aria-hidden="true"
                            />
                            {{ t('dossier.non_lus', { n: c.non_lus }) }}
                        </span>
                    </span>
                    <BadgeCandidature
                        :statut="c.statut"
                        :libelle="t(`statuts.${c.statut}`)"
                    />
                    <ArrowRight
                        class="hidden size-4 sm:block"
                        aria-hidden="true"
                    />
                </Link>
            </li>
        </ul>
        <p v-else class="mt-4 border-l-4 border-jaune bg-gris-50 p-5">
            {{ t('dossier.vide') }}
            <Link :href="liens.offres" class="ml-1 font-semibold underline">{{
                t('acces.voir_offres')
            }}</Link>
        </p>

        <div
            class="mt-12 grid gap-px border border-gris-200 bg-gris-200 md:grid-cols-2"
        >
            <div class="bg-white p-6">
                <h2 class="flex items-center gap-2 text-lg titre">
                    <Mail class="size-5" aria-hidden="true" />
                    {{ t('dossier.lien_titre') }}
                </h2>
                <p class="mt-2 text-sm text-gris-700">
                    {{ t('dossier.lien_texte') }}
                </p>
                <p
                    v-if="lien_envoye"
                    class="mt-4 text-sm font-semibold"
                    role="status"
                >
                    {{ t('acces.lien_envoye') }}
                </p>
                <button
                    v-else
                    type="button"
                    class="bouton-contour mt-4"
                    :disabled="formLien.processing"
                    @click="formLien.post(liens.lien, { preserveScroll: true })"
                >
                    {{ t('dossier.lien_bouton') }}
                </button>
                <div class="mt-6 flex flex-col items-start gap-2 text-sm">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 font-semibold underline"
                        @click="deconnecter(false)"
                    >
                        <LogOut class="size-4" aria-hidden="true" />
                        {{ t('dossier.deconnexion') }}
                    </button>
                    <button
                        v-if="candidat.appareils > 1"
                        type="button"
                        class="text-gris-600 underline"
                        @click="deconnecter(true)"
                    >
                        {{
                            t('dossier.deconnexion_partout', {
                                n: candidat.appareils,
                            })
                        }}
                    </button>
                </div>
            </div>
            <div class="bg-white p-6">
                <h2 class="flex items-center gap-2 text-lg titre">
                    <Trash2 class="size-5" aria-hidden="true" />
                    {{ t('dossier.supprimer_titre') }}
                </h2>
                <p class="mt-2 text-sm text-gris-700">
                    {{ t('dossier.supprimer_texte') }}
                </p>
                <p class="mt-2 text-xs text-gris-600">
                    {{ t('dossier.conservation', { mois: conservation_mois }) }}
                </p>
                <button
                    type="button"
                    class="bouton-danger mt-4"
                    @click="supprimer"
                >
                    {{ t('dossier.supprimer_bouton') }}
                </button>
            </div>
        </div>
    </section>
</template>
