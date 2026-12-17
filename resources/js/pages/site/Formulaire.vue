<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { CircleCheck } from '@lucide/vue';
import RenduFormulaire from '@/components/formulaires/RenduFormulaire.vue';
import { useTextes } from '@/composables/useTextes';
import type { FormulairePresente, Reponses } from '@/types/recrutement';

const props = defineProps<{
    formulaire: FormulairePresente;
    blocage: string | null;
    envoye: boolean;
    conservation_mois: number;
    textes: Record<string, unknown>;
}>();

const { t } = useTextes(() => props.textes);

const form = useForm<{
    reponses: Reponses;
    consentement: boolean;
    site_web: string;
}>({ reponses: {}, consentement: false, site_web: '' });
const erreurs = computed(
    () => form.errors as Record<string, string | undefined>,
);

function envoyer() {
    form.post(window.location.pathname, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function recommencer() {
    window.location.reload();
}

const textesRendu = {
    choisir: t('formulaire.choisir'),
    oui: t('formulaire.oui'),
    non: t('formulaire.non'),
    facultatif: t('formulaire.facultatif'),
    note: (n: number) => t('formulaire.note', { n }),
};
</script>

<template>
    <Head :title="formulaire.nom" />

    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6 sm:py-14">
        <h1 class="text-3xl titre sm:text-4xl">{{ formulaire.nom }}</h1>
        <p
            v-if="formulaire.description"
            class="mt-4 text-lg leading-relaxed whitespace-pre-line text-gris-700"
        >
            {{ formulaire.description }}
        </p>

        <div
            v-if="envoye"
            class="mt-10 border-l-4 border-ink bg-gris-50 p-6"
            role="status"
        >
            <CircleCheck class="size-8" aria-hidden="true" />
            <h2 class="mt-3 text-xl titre">
                {{ t('formulaire.merci_titre') }}
            </h2>
            <p class="mt-2 whitespace-pre-line text-gris-700">
                {{ formulaire.message_succes || t('formulaire.merci') }}
            </p>
            <button
                v-if="!blocage"
                type="button"
                class="bouton-contour mt-6"
                @click="recommencer"
            >
                {{ t('formulaire.nouvelle_reponse') }}
            </button>
        </div>

        <p
            v-else-if="blocage"
            class="mt-10 border-l-4 border-rouge bg-gris-50 p-6 font-semibold"
        >
            {{ t(`formulaire.${blocage}`) }}
        </p>

        <form
            v-else
            class="mt-10 space-y-8"
            novalidate
            @submit.prevent="envoyer"
        >
            <RenduFormulaire
                v-model="form.reponses"
                :champs="formulaire.champs"
                :erreurs="erreurs"
                :textes="textesRendu"
                :desactive="form.processing"
            />

            <div class="hidden" aria-hidden="true">
                <label>
                    Site web
                    <input
                        v-model="form.site_web"
                        type="text"
                        tabindex="-1"
                        autocomplete="off"
                    />
                </label>
            </div>

            <div class="border-t border-gris-200 pt-6">
                <label class="flex items-start gap-3 text-sm">
                    <input
                        v-model="form.consentement"
                        type="checkbox"
                        class="mt-1 size-4 accent-ink"
                        required
                    />
                    <span>
                        {{ t('consentement.case') }}
                        <span class="mt-1 block text-xs text-gris-600">
                            {{
                                t('consentement.formulaire', {
                                    mois: conservation_mois,
                                })
                            }}
                        </span>
                    </span>
                </label>
                <p
                    v-if="form.errors.consentement"
                    class="mt-1 text-xs font-medium text-rouge"
                >
                    {{ form.errors.consentement }}
                </p>
                <p
                    v-if="erreurs.formulaire"
                    class="mt-4 text-sm font-semibold text-rouge"
                >
                    {{ erreurs.formulaire }}
                </p>
            </div>

            <button
                type="submit"
                class="bouton-noir h-12 px-8"
                :disabled="form.processing"
            >
                {{
                    form.processing
                        ? t('formulaire.envoi')
                        : formulaire.libelle_bouton || t('formulaire.envoyer')
                }}
            </button>
        </form>
    </section>
</template>
