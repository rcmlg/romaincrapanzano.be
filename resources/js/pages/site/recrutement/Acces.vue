<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRight, KeyRound, Link2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import { useTextes } from '@/composables/useTextes';

const props = defineProps<{
    code_envoye: string | null;
    lien_envoye: boolean;
    lien_invalide: boolean;
    code_minutes: number;
    liens: Record<string, string>;
    textes: Record<string, unknown>;
}>();

const { t } = useTextes(() => props.textes);

const etape = ref<'email' | 'code'>(props.code_envoye ? 'code' : 'email');
const formCode = useForm({ email: props.code_envoye ?? '' });
const formConnexion = useForm({
    email: props.code_envoye ?? '',
    code: '',
    rester: false,
});
const formLien = useForm({ email: '' });

watch(
    () => props.code_envoye,
    (email) => {
        if (email) {
            etape.value = 'code';
            formConnexion.email = email;
        }
    },
);

function demanderCode() {
    formCode.post(props.liens.code, { preserveScroll: true });
}

function valider() {
    formConnexion.post(props.liens.connexion, { preserveScroll: true });
}

function changer() {
    etape.value = 'email';
    formConnexion.reset('code');
}

function demanderLien() {
    formLien.email ||= formCode.email;
    formLien.post(props.liens.lien, { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('acces.titre')" />

    <section class="mx-auto max-w-xl px-4 py-12 sm:px-6 sm:py-16">
        <KeyRound class="size-8" aria-hidden="true" />
        <h1 class="mt-4 text-3xl titre sm:text-4xl">{{ t('acces.titre') }}</h1>
        <p class="mt-4 leading-relaxed text-gris-700">{{ t('acces.intro') }}</p>

        <p
            v-if="lien_invalide"
            class="mt-6 border-l-4 border-rouge bg-gris-50 px-4 py-3 text-sm font-semibold"
            role="alert"
        >
            {{ t('acces.lien_invalide') }}
        </p>

        <form
            v-if="etape === 'email'"
            class="mt-8 space-y-4"
            @submit.prevent="demanderCode"
        >
            <div>
                <label for="email" class="mb-1.5 block text-sm font-semibold">
                    {{ t('postuler.email') }}
                </label>
                <input
                    id="email"
                    v-model="formCode.email"
                    type="email"
                    class="champ"
                    autocomplete="email"
                    required
                />
                <p
                    v-if="formCode.errors.email"
                    class="mt-1 text-xs font-medium text-rouge"
                >
                    {{ formCode.errors.email }}
                </p>
            </div>
            <button
                type="submit"
                class="bouton-noir h-12 w-full"
                :disabled="formCode.processing"
            >
                {{ t('acces.recevoir_code') }}
            </button>
        </form>

        <form v-else class="mt-8 space-y-4" @submit.prevent="valider">
            <p
                class="border-l-4 border-jaune bg-gris-50 px-4 py-3 text-sm"
                role="status"
            >
                {{
                    t('acces.code_envoye', {
                        email: code_envoye ?? formConnexion.email,
                        minutes: code_minutes,
                    })
                }}
            </p>
            <div>
                <label for="code" class="mb-1.5 block text-sm font-semibold">
                    {{ t('acces.code') }}
                </label>
                <input
                    id="code"
                    v-model="formConnexion.code"
                    v-focus
                    type="text"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="6"
                    class="champ h-14 text-center text-2xl tracking-[0.5em]"
                    required
                />
                <p
                    v-if="formConnexion.errors.code"
                    class="mt-1 text-xs font-medium text-rouge"
                >
                    {{ formConnexion.errors.code }}
                </p>
            </div>
            <button
                type="submit"
                class="bouton-noir h-12 w-full"
                :disabled="
                    formConnexion.processing || formConnexion.code.length < 6
                "
            >
                {{ t('acces.valider') }}
            </button>
            <div
                class="flex flex-wrap justify-between gap-2 text-xs font-semibold"
            >
                <button type="button" class="underline" @click="changer">
                    {{ t('acces.autre_email') }}
                </button>
                <button
                    type="button"
                    class="underline"
                    :disabled="formCode.processing"
                    @click="
                        formCode.email = formConnexion.email;
                        demanderCode();
                    "
                >
                    {{ t('acces.renvoyer') }}
                </button>
            </div>
        </form>

        <div class="mt-12 border border-gris-200 p-6">
            <h2 class="flex items-center gap-2 text-lg titre">
                <Link2 class="size-5" aria-hidden="true" />
                {{ t('acces.lien_titre') }}
            </h2>
            <p class="mt-2 text-sm text-gris-700">
                {{ t('acces.lien_texte') }}
            </p>
            <p
                v-if="lien_envoye"
                class="mt-4 border-l-4 border-jaune bg-gris-50 px-4 py-3 text-sm"
                role="status"
            >
                {{ t('acces.lien_envoye') }}
            </p>
            <form
                v-else
                class="mt-4 flex flex-col gap-2 sm:flex-row"
                @submit.prevent="demanderLien"
            >
                <label for="email-lien" class="sr-only">{{
                    t('postuler.email')
                }}</label>
                <input
                    id="email-lien"
                    v-model="formLien.email"
                    type="email"
                    class="champ"
                    autocomplete="email"
                    :placeholder="t('postuler.email')"
                    required
                />
                <button
                    type="submit"
                    class="bouton-contour h-11 shrink-0"
                    :disabled="formLien.processing"
                >
                    {{ t('acces.lien_bouton') }}
                </button>
            </form>
            <p
                v-if="formLien.errors.email"
                class="mt-1 text-xs font-medium text-rouge"
            >
                {{ formLien.errors.email }}
            </p>
        </div>

        <p class="mt-10 text-sm text-gris-700">
            {{ t('acces.pas_de_dossier') }}
            <Link
                :href="liens.offres"
                class="inline-flex items-center gap-1 font-semibold underline"
            >
                {{ t('acces.voir_offres') }}
                <ArrowRight class="size-3.5" aria-hidden="true" />
            </Link>
        </p>
    </section>
</template>
