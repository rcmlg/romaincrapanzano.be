<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Building2,
    CalendarClock,
    ClipboardCheck,
    FolderKanban,
    MapPin,
    Users,
    Wallet,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import RenduFormulaire from '@/components/formulaires/RenduFormulaire.vue';
import { useOffre } from '@/composables/useOffre';
import { useTextes } from '@/composables/useTextes';
import type {
    FormulairePresente,
    OffreComplete,
    Reponses,
} from '@/types/recrutement';

const props = defineProps<{
    offre: OffreComplete;
    formulaire: FormulairePresente | null;
    candidat: { nom: string; email: string } | null;
    candidature: string | null;
    conservation_mois: number;
    code_minutes: number;
    acces: { email_connu: boolean; code_envoye: string | null };
    liens: { liste: string; dossier: string; code: string; connexion: string };
    textes: Record<string, unknown>;
}>();

const textes = useTextes(() => props.textes);
const { t, date } = textes;
const { salaire, organisation } = useOffre(textes);

const form = useForm<{
    nom: string;
    email: string;
    reponses: Reponses;
    consentement: boolean;
    site_web: string;
}>({
    nom: '',
    email: '',
    reponses: {},
    consentement: false,
    site_web: '',
});

const identification = ref(false);
const formCode = useForm({ email: '' });
const formConnexion = useForm({ email: '', code: '', rester: true });

watch(
    () => props.acces.email_connu,
    (v) => {
        if (v) {
            identification.value = true;
        }
    },
    { immediate: true },
);

const codeEnvoye = computed(
    () =>
        !!props.acces.code_envoye &&
        props.acces.code_envoye === form.email.trim().toLowerCase(),
);

function postuler() {
    form.post(window.location.pathname, { preserveScroll: 'errors' });
}

function demanderCode() {
    formCode.email = form.email;
    formCode.post(props.liens.code, {
        preserveScroll: true,
        preserveState: true,
    });
}

function valider() {
    formConnexion.email = form.email;
    formConnexion.post(props.liens.connexion, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            identification.value = false;
            form.clearErrors('email');
        },
    });
}

const textesRendu = {
    choisir: t('formulaire.choisir'),
    oui: t('formulaire.oui'),
    non: t('formulaire.non'),
    facultatif: t('formulaire.facultatif'),
    note: (n: number) => t('formulaire.note', { n }),
};

const erreurs = computed(
    () => form.errors as Record<string, string | undefined>,
);

const texteBlocage = computed(() =>
    props.offre.blocage
        ? t(`offre.blocage.${props.offre.blocage}`, {
              date: date(props.offre.ouvre_le, true),
          })
        : '',
);

const infos = computed(() =>
    [
        {
            icone: Building2,
            libelle: t('offre.recruteur'),
            valeur: props.offre.recruteur,
        },
        props.offre.projet
            ? {
                  icone: FolderKanban,
                  libelle: t('offre.projet'),
                  valeur: props.offre.projet.nom,
                  url: props.offre.projet.url,
              }
            : null,
        {
            icone: MapPin,
            libelle: t('offre.organisation'),
            valeur: [props.offre.lieu, organisation(props.offre)]
                .filter(Boolean)
                .join(' · '),
        },
        {
            icone: Wallet,
            libelle: t('offre.remuneration'),
            valeur: salaire(props.offre),
        },
        props.offre.ferme_le
            ? {
                  icone: CalendarClock,
                  libelle: t('modes.' + props.offre.mode),
                  valeur: t('offre.cloture', {
                      date: date(props.offre.ferme_le),
                  }),
              }
            : null,
        props.offre.places
            ? {
                  icone: Users,
                  libelle: t('offre.places', { n: props.offre.places }),
                  valeur: t('offre.places_restantes', {
                      n: props.offre.places_restantes ?? 0,
                  }),
              }
            : null,
        props.offre.tests
            ? {
                  icone: ClipboardCheck,
                  libelle: t('offre.tests_titre'),
                  valeur: t('offre.tests_texte', { n: props.offre.tests }),
              }
            : null,
    ].filter((i): i is NonNullable<typeof i> => i !== null),
);
</script>

<template>
    <Head :title="offre.titre" />

    <article class="mx-auto max-w-6xl px-4 pt-8 pb-20 sm:px-6 sm:pt-12">
        <Link
            :href="liens.liste"
            class="inline-flex items-center gap-2 text-xs font-semibold tracking-[0.12em] text-gris-600 uppercase hover:text-ink"
        >
            <ArrowLeft class="size-4" aria-hidden="true" />
            {{ t('offre.retour') }}
        </Link>

        <div
            class="mt-6 grid gap-12 lg:grid-cols-[minmax(0,1fr)_340px] lg:gap-16"
        >
            <div :lang="offre.langue">
                <p class="surtitre text-gris-600">
                    {{ t(`types.${offre.type}`) }}
                </p>
                <h1 class="mt-3 text-3xl titre sm:text-5xl">
                    {{ offre.titre }}
                </h1>
                <p class="mt-6 text-lg leading-relaxed text-gris-700">
                    {{ offre.resume }}
                </p>
                <p
                    v-if="offre.langue !== $page.props.locale"
                    class="mt-4 border-l-4 border-jaune bg-gris-50 px-4 py-3 text-sm"
                    :lang="$page.props.locale"
                >
                    {{
                        t('offre.langue_unique', {
                            langue: t(`langues.${offre.langue}`),
                        })
                    }}
                </p>

                <section class="mt-12">
                    <h2 class="text-xl titre">{{ t('offre.description') }}</h2>
                    <div
                        class="mt-4 space-y-4 leading-relaxed whitespace-pre-line text-gris-800"
                    >
                        {{ offre.description }}
                    </div>
                </section>

                <section
                    v-for="bloc in (
                        ['missions', 'profil', 'avantages'] as const
                    ).filter((b) => offre[b].length)"
                    :key="bloc"
                    class="mt-10"
                >
                    <h2 class="text-xl titre">{{ t(`offre.${bloc}`) }}</h2>
                    <ul class="mt-4 space-y-2">
                        <li
                            v-for="(ligne, i) in offre[bloc]"
                            :key="i"
                            class="flex gap-3 leading-relaxed"
                        >
                            <span
                                class="mt-2.5 size-2 shrink-0 bg-jaune"
                                aria-hidden="true"
                            />
                            {{ ligne }}
                        </li>
                    </ul>
                </section>
            </div>

            <aside class="lg:sticky lg:top-28 lg:self-start">
                <dl class="divide-y divide-gris-200 border border-gris-200">
                    <div
                        v-for="info in infos"
                        :key="info.libelle"
                        class="flex gap-3 p-4"
                    >
                        <component
                            :is="info.icone"
                            class="mt-0.5 size-5 shrink-0"
                            aria-hidden="true"
                        />
                        <div class="min-w-0">
                            <dt
                                class="text-xs font-semibold tracking-[0.1em] text-gris-600 uppercase"
                            >
                                {{ info.libelle }}
                            </dt>
                            <dd class="mt-0.5 text-sm">
                                <Link
                                    v-if="'url' in info && info.url"
                                    :href="info.url"
                                    class="font-semibold underline-offset-2 hover:underline"
                                    >{{ info.valeur }}</Link
                                >
                                <template v-else>{{ info.valeur }}</template>
                            </dd>
                        </div>
                    </div>
                </dl>
                <a
                    v-if="!offre.blocage && !candidature"
                    href="#postuler"
                    class="bouton-jaune mt-4 h-12 w-full"
                >
                    {{ t('postuler.titre') }}
                    <ArrowRight class="size-4" aria-hidden="true" />
                </a>
                <p
                    v-else-if="offre.blocage === 'bientot'"
                    class="mt-4 border-l-4 border-jaune bg-gris-50 p-4 text-sm font-semibold"
                >
                    {{ texteBlocage }}
                </p>
            </aside>
        </div>

        <section
            id="postuler"
            class="mt-16 scroll-mt-28 border-t-4 border-ink pt-10 lg:max-w-3xl"
        >
            <h2 class="text-2xl titre sm:text-3xl">
                {{ t('postuler.titre') }}
            </h2>

            <div
                v-if="candidature"
                class="mt-6 flex flex-col gap-4 border-l-4 border-ink bg-gris-50 p-6 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="font-semibold">{{ t('offre.deja') }}</p>
                <Link :href="candidature" class="bouton-noir">
                    {{ t('offre.voir_candidature') }}
                </Link>
            </div>

            <p
                v-else-if="offre.blocage"
                :class="[
                    'mt-6 border-l-4 bg-gris-50 p-6 font-semibold',
                    offre.blocage === 'bientot'
                        ? 'border-jaune'
                        : 'border-rouge',
                ]"
            >
                {{ texteBlocage }}
            </p>

            <form
                v-else
                class="mt-6 space-y-8"
                novalidate
                @submit.prevent="postuler"
            >
                <p class="text-gris-700">{{ t('postuler.intro') }}</p>

                <p
                    v-if="candidat"
                    class="border-l-4 border-jaune bg-gris-50 px-4 py-3 text-sm"
                >
                    {{
                        t('postuler.connecte', {
                            nom: candidat.nom,
                            email: candidat.email,
                        })
                    }}
                </p>
                <div v-else class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            for="nom"
                            class="mb-1.5 block text-sm font-semibold"
                        >
                            {{ t('postuler.nom') }}
                            <span class="text-rouge" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="nom"
                            v-model="form.nom"
                            type="text"
                            class="champ"
                            autocomplete="name"
                            maxlength="120"
                            required
                        />
                        <p
                            v-if="form.errors.nom"
                            class="mt-1 text-xs font-medium text-rouge"
                        >
                            {{ form.errors.nom }}
                        </p>
                    </div>
                    <div>
                        <label
                            for="email"
                            class="mb-1.5 block text-sm font-semibold"
                        >
                            {{ t('postuler.email') }}
                            <span class="text-rouge" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            class="champ"
                            autocomplete="email"
                            maxlength="255"
                            required
                        />
                        <p class="mt-1 text-xs text-gris-600">
                            {{ t('postuler.email_aide') }}
                        </p>
                        <p
                            v-if="form.errors.email"
                            class="mt-1 text-xs font-medium text-rouge"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="identification && !candidat"
                    class="border border-ink p-5"
                >
                    <h3 class="text-lg titre">
                        {{ t('postuler.code_titre') }}
                    </h3>
                    <template v-if="!codeEnvoye">
                        <p class="mt-2 text-sm text-gris-700">
                            {{
                                t('postuler.code_texte', { email: form.email })
                            }}
                        </p>
                        <button
                            type="button"
                            class="bouton-noir mt-4"
                            :disabled="formCode.processing"
                            @click="demanderCode"
                        >
                            {{ t('postuler.recevoir_code') }}
                        </button>
                        <p
                            v-if="formCode.errors.email"
                            class="mt-2 text-xs font-medium text-rouge"
                        >
                            {{ formCode.errors.email }}
                        </p>
                    </template>
                    <template v-else>
                        <p class="mt-2 text-sm text-gris-700">
                            {{
                                t('acces.code_envoye', {
                                    email: form.email,
                                    minutes: code_minutes,
                                })
                            }}
                        </p>
                        <div class="mt-4 flex flex-wrap items-end gap-2">
                            <div>
                                <label
                                    for="code"
                                    class="mb-1.5 block text-sm font-semibold"
                                    >{{ t('postuler.code') }}</label
                                >
                                <input
                                    id="code"
                                    v-model="formConnexion.code"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="one-time-code"
                                    maxlength="6"
                                    class="champ w-40 text-center text-lg tracking-[0.4em]"
                                />
                            </div>
                            <button
                                type="button"
                                class="bouton-noir h-11"
                                :disabled="
                                    formConnexion.processing ||
                                    formConnexion.code.length < 6
                                "
                                @click="valider"
                            >
                                {{ t('postuler.valider') }}
                            </button>
                            <button
                                type="button"
                                class="h-11 px-2 text-xs font-semibold underline"
                                :disabled="formCode.processing"
                                @click="demanderCode"
                            >
                                {{ t('acces.renvoyer') }}
                            </button>
                        </div>
                        <p
                            v-if="formConnexion.errors.code"
                            class="mt-2 text-xs font-medium text-rouge"
                        >
                            {{ formConnexion.errors.code }}
                        </p>
                    </template>
                </div>

                <div v-if="formulaire" :lang="formulaire.langue">
                    <p
                        v-if="formulaire.description"
                        class="mb-6 leading-relaxed whitespace-pre-line text-gris-700"
                    >
                        {{ formulaire.description }}
                    </p>
                    <RenduFormulaire
                        v-model="form.reponses"
                        :champs="formulaire.champs"
                        :erreurs="erreurs"
                        :textes="textesRendu"
                        :desactive="form.processing"
                    />
                </div>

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
                                    t('consentement.details', {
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
                        v-if="erreurs.offre"
                        class="mt-4 text-sm font-semibold text-rouge"
                    >
                        {{ erreurs.offre }}
                    </p>
                </div>

                <button
                    type="submit"
                    class="bouton-noir h-12 px-8"
                    :disabled="form.processing || (identification && !candidat)"
                >
                    {{
                        form.processing
                            ? t('postuler.envoi')
                            : t('postuler.envoyer')
                    }}
                </button>
            </form>
        </section>
    </article>
</template>
