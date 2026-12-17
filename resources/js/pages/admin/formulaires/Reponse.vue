<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import Champ from '@/components/admin/Champ.vue';
import EnTete from '@/components/admin/EnTete.vue';
import { useAdmin } from '@/composables/useAdmin';
import type { LigneReponse } from '@/types/recrutement';

const props = defineProps<{
    formulaire: { id: number; nom: string };
    reponse: {
        id: number;
        statut: string;
        langue: string;
        notes_internes: string | null;
        recue_le: string;
        traite_par: string | null;
        traite_le: string | null;
        lignes: LigneReponse[];
    };
}>();

const { url, dateCourte } = useAdmin();
const base = `admin/formulaires/${props.formulaire.id}/reponses`;

const form = useForm({
    statut: props.reponse.statut,
    notes_internes: props.reponse.notes_internes ?? '',
});

function supprimer() {
    if (window.confirm('Supprimer définitivement cette réponse ?')) {
        router.delete(url(`${base}/${props.reponse.id}`));
    }
}
</script>

<template>
    <Head :title="`Réponse #${reponse.id}`" />

    <Link
        :href="url(base)"
        class="mb-4 inline-flex items-center gap-2 text-xs font-semibold tracking-[0.1em] text-gris-600 uppercase hover:text-ink"
    >
        <ArrowLeft class="size-4" /> {{ formulaire.nom }}
    </Link>

    <EnTete
        :titre="`Réponse #${reponse.id}`"
        :description="`Reçue le ${dateCourte(reponse.recue_le)} · ${reponse.langue.toUpperCase()}`"
    />

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <dl class="divide-y divide-gris-200 border border-gris-200 bg-white">
            <template v-for="(l, i) in reponse.lignes" :key="i">
                <h2
                    v-if="l.type === 'titre'"
                    class="bg-gris-50 px-5 py-3 font-semibold"
                >
                    {{ l.libelle }}
                </h2>
                <p
                    v-else-if="l.type === 'paragraphe'"
                    class="px-5 py-3 text-xs text-gris-500"
                >
                    {{ l.libelle }}
                </p>
                <div v-else class="px-5 py-4">
                    <dt class="text-sm font-semibold">{{ l.libelle }}</dt>
                    <dd class="mt-1 text-sm whitespace-pre-line text-gris-700">
                        {{ l.valeur || '—' }}
                    </dd>
                </div>
            </template>
        </dl>

        <form
            class="panneau space-y-4"
            @submit.prevent="
                form.put(url(`${base}/${reponse.id}`), { preserveScroll: true })
            "
        >
            <Champ libelle="Statut" pour="statut">
                <select id="statut" v-model="form.statut" class="champ">
                    <option value="nouvelle">Nouvelle</option>
                    <option value="lue">Lue</option>
                    <option value="traitee">Traitée</option>
                </select>
            </Champ>
            <Champ
                libelle="Notes internes"
                pour="notes"
                :erreur="form.errors.notes_internes"
            >
                <textarea
                    id="notes"
                    v-model="form.notes_internes"
                    rows="5"
                    class="champ"
                    maxlength="5000"
                />
            </Champ>
            <p v-if="reponse.traite_par" class="text-xs text-gris-600">
                Traitée par {{ reponse.traite_par }} le
                {{ dateCourte(reponse.traite_le as string) }}
            </p>
            <button
                type="submit"
                class="bouton-noir w-full"
                :disabled="form.processing"
            >
                Enregistrer
            </button>
            <button
                type="button"
                class="bouton-danger w-full"
                @click="supprimer"
            >
                Supprimer
            </button>
        </form>
    </div>
</template>
