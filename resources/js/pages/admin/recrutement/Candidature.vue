<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Lock, LockOpen, RefreshCw, Send } from '@lucide/vue';
import { computed } from 'vue';
import Champ from '@/components/admin/Champ.vue';
import EnTete from '@/components/admin/EnTete.vue';
import BadgeCandidature from '@/components/recrutement/BadgeCandidature.vue';
import { useAdmin } from '@/composables/useAdmin';
import { STATUTS_CANDIDATURE, TYPES_OFFRE } from '@/lib/recrutement';
import type {
    LigneReponse,
    MessageCandidature,
    TestCandidature,
} from '@/types/recrutement';

const props = defineProps<{
    candidature: {
        id: number;
        statut: string;
        langue: string;
        score: number | null;
        details_score: { cle: string; poids: number; valeur: number }[];
        score_min: number | null;
        notes_internes: string | null;
        assignee_a: number | null;
        examinee_par: string | null;
        examinee_le: string | null;
        cloturee_le: string | null;
        suppression_le: string | null;
        messages_verrouilles: boolean;
        envoyee_le: string;
        consentement_le: string;
        candidat: { nom: string; email: string; langue: string };
        offre: { id: number; titre: string; type: string };
    };
    reponses: LigneReponse[];
    tests: TestCandidature[];
    messages: MessageCandidature[];
    autres: { id: number; offre: string; statut: string }[];
    recruteurs: { id: number; nom: string }[];
    reponsesTypes: {
        id: number;
        statut: string | null;
        titre: string | null;
        texte: string | null;
        langue_ok: boolean;
    }[];
    droits: { examiner: boolean; supprimer: boolean };
}>();

const { url, dateCourte } = useAdmin();
const base = `admin/recrutement/candidatures/${props.candidature.id}`;

const form = useForm({
    statut: props.candidature.statut,
    notes_internes: props.candidature.notes_internes ?? '',
    assignee_a: props.candidature.assignee_a,
    mot: '',
});

const message = useForm({ contenu: '' });

const decision = computed(
    () =>
        form.statut !== props.candidature.statut &&
        ['acceptee', 'refusee'].includes(form.statut),
);

const modeles = computed(() =>
    props.reponsesTypes.filter(
        (r) =>
            r.texte &&
            (!r.statut || r.statut === form.statut || !decision.value),
    ),
);

function appliquerModele(cible: 'mot' | 'message', id: number) {
    const r = props.reponsesTypes.find((x) => x.id === id);

    if (!r?.texte) {
        return;
    }

    const texte = r.texte
        .replaceAll(':nom', props.candidature.candidat.nom)
        .replaceAll(':offre', props.candidature.offre.titre);

    if (cible === 'mot') {
        form.mot = texte;
    } else {
        message.contenu = texte;
    }
}

function enregistrer() {
    if (
        decision.value &&
        !window.confirm(
            `Le candidat recevra un e-mail : candidature ${form.statut === 'acceptee' ? 'acceptée' : 'refusée'}. Continuer ?`,
        )
    ) {
        return;
    }

    form.put(url(base), {
        preserveScroll: true,
        onSuccess: () => form.reset('mot'),
    });
}

function envoyer() {
    message.post(url(`${base}/messages`), {
        preserveScroll: true,
        onSuccess: () => message.reset(),
    });
}

function supprimer() {
    if (
        window.confirm(
            'Supprimer définitivement cette candidature, ses réponses, ses tests et ses messages ?',
        )
    ) {
        router.delete(url(base));
    }
}
</script>

<template>
    <Head :title="`${candidature.candidat.nom} · ${candidature.offre.titre}`" />

    <Link
        :href="url('admin/recrutement/candidatures')"
        class="mb-4 inline-flex items-center gap-2 text-xs font-semibold tracking-[0.1em] text-gris-600 uppercase hover:text-ink"
    >
        <ArrowLeft class="size-4" /> Candidatures
    </Link>

    <EnTete
        :titre="candidature.candidat.nom"
        :description="`${candidature.offre.titre} · ${TYPES_OFFRE[candidature.offre.type]} · envoyée le ${dateCourte(candidature.envoyee_le)}`"
    >
        <BadgeCandidature
            :statut="candidature.statut"
            :libelle="STATUTS_CANDIDATURE[candidature.statut]"
        />
    </EnTete>

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-6">
            <section class="panneau">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 class="text-sm titre">Score</h2>
                        <p
                            class="mt-2 text-5xl titre tabular-nums"
                            :class="
                                candidature.score_min !== null &&
                                (candidature.score ?? 0) < candidature.score_min
                                    ? 'text-rouge'
                                    : ''
                            "
                        >
                            {{ candidature.score ?? '—'
                            }}<span class="text-lg text-gris-500">/100</span>
                        </p>
                        <p
                            v-if="candidature.score_min !== null"
                            class="text-xs text-gris-600"
                        >
                            Repère de l'offre : {{ candidature.score_min }}
                        </p>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-sm">
                        <template
                            v-for="p in candidature.details_score"
                            :key="p.cle"
                        >
                            <dt class="text-gris-600">
                                {{ p.cle === 'tests' ? 'Tests' : 'Formulaire' }}
                                (poids {{ p.poids }})
                            </dt>
                            <dd class="font-semibold tabular-nums">
                                {{ p.valeur }}/100
                            </dd>
                        </template>
                    </dl>
                    <button
                        v-if="droits.examiner"
                        type="button"
                        class="inline-flex items-center gap-1 text-xs font-semibold underline"
                        @click="
                            router.post(
                                url(`${base}/score`),
                                {},
                                { preserveScroll: true },
                            )
                        "
                    >
                        <RefreshCw class="size-3.5" /> Recalculer
                    </button>
                </div>
                <p class="mt-3 text-xs text-gris-500">
                    Indicatif : tests = moyenne des pourcentages (0 si non
                    passé) ; formulaire = réponses remplies et longueur des
                    textes.
                </p>
            </section>

            <section v-if="tests.length" class="panneau">
                <h2 class="text-sm titre">Tests</h2>
                <ul class="mt-3 divide-y divide-gris-200">
                    <li v-for="t in tests" :key="t.id" class="py-3">
                        <div
                            class="flex flex-wrap items-baseline justify-between gap-2"
                        >
                            <span class="font-semibold">{{ t.titre }}</span>
                            <span class="text-sm">
                                <template v-if="t.pourcentage !== null">
                                    <strong
                                        :class="t.reussi ? '' : 'text-rouge'"
                                        >{{ t.pourcentage }} %</strong
                                    >
                                    (seuil {{ t.seuil }} %)
                                </template>
                                <template v-else-if="t.en_cours"
                                    >En cours</template
                                >
                                <template v-else>Pas encore passé</template>
                            </span>
                        </div>
                        <ul
                            v-if="t.tentatives.length"
                            class="mt-1 space-y-0.5 text-xs text-gris-600"
                        >
                            <li v-for="x in t.tentatives" :key="x.id">
                                Essai du {{ dateCourte(x.commencee_le) }} ({{
                                    x.langue.toUpperCase()
                                }}) :
                                <template v-if="x.rendue_le">
                                    {{ x.bonnes }}/{{ x.total }} ·
                                    {{ x.pourcentage }} %{{
                                        x.automatique
                                            ? ' · rendu à la fin du temps'
                                            : ''
                                    }}
                                </template>
                                <template v-else>en cours</template>
                            </li>
                        </ul>
                    </li>
                </ul>
            </section>

            <section class="panneau">
                <h2 class="text-sm titre">Réponses au formulaire</h2>
                <dl
                    v-if="reponses.length"
                    class="mt-3 divide-y divide-gris-200"
                >
                    <template v-for="(r, i) in reponses" :key="i">
                        <h3
                            v-if="r.type === 'titre'"
                            class="pt-4 pb-1 font-semibold"
                        >
                            {{ r.libelle }}
                        </h3>
                        <div v-else class="py-3">
                            <dt class="text-sm font-semibold">
                                {{ r.libelle }}
                            </dt>
                            <dd
                                class="mt-1 text-sm whitespace-pre-line text-gris-700"
                            >
                                {{ r.valeur || '—' }}
                            </dd>
                        </div>
                    </template>
                </dl>
                <p v-else class="mt-2 text-sm text-gris-600">
                    Pas de formulaire pour cette offre.
                </p>
            </section>

            <section class="panneau">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-sm titre">Messages</h2>
                    <button
                        v-if="droits.examiner"
                        type="button"
                        class="inline-flex items-center gap-1 text-xs font-semibold underline"
                        @click="
                            router.post(
                                url(`${base}/verrou`),
                                {},
                                { preserveScroll: true },
                            )
                        "
                    >
                        <component
                            :is="
                                candidature.messages_verrouilles
                                    ? LockOpen
                                    : Lock
                            "
                            class="size-3.5"
                        />
                        {{
                            candidature.messages_verrouilles
                                ? 'Rouvrir la conversation'
                                : 'Fermer la conversation'
                        }}
                    </button>
                </div>
                <ol v-if="messages.length" class="mt-4 space-y-3">
                    <li
                        v-for="m in messages"
                        :key="m.id"
                        :class="[
                            'max-w-[85%] p-3 text-sm',
                            m.du_candidat
                                ? 'bg-gris-100'
                                : 'ml-auto border-l-4 border-jaune bg-white shadow-sm',
                        ]"
                    >
                        <p class="text-xs font-semibold text-gris-600">
                            {{ m.auteur }} · {{ dateCourte(m.envoye_le)
                            }}{{ !m.du_candidat && m.lu ? ' · lu' : '' }}
                        </p>
                        <p class="mt-1 whitespace-pre-line">{{ m.contenu }}</p>
                    </li>
                </ol>
                <p v-else class="mt-3 text-sm text-gris-600">Aucun message.</p>

                <form
                    v-if="droits.examiner"
                    class="mt-4 space-y-2"
                    @submit.prevent="envoyer"
                >
                    <select
                        v-if="modeles.length"
                        class="champ h-9 text-xs"
                        aria-label="Réponse type"
                        @change="
                            appliquerModele(
                                'message',
                                Number(
                                    ($event.target as HTMLSelectElement).value,
                                ),
                            );
                            ($event.target as HTMLSelectElement).value = '';
                        "
                    >
                        <option value="">Insérer une réponse type…</option>
                        <option v-for="r in modeles" :key="r.id" :value="r.id">
                            {{ r.titre
                            }}{{
                                r.langue_ok
                                    ? ''
                                    : ` (pas en ${candidature.langue.toUpperCase()})`
                            }}
                        </option>
                    </select>
                    <textarea
                        v-model="message.contenu"
                        rows="3"
                        class="champ"
                        :placeholder="`Message au candidat (en ${candidature.langue.toUpperCase()})`"
                        maxlength="3000"
                    />
                    <p v-if="message.errors.contenu" class="text-xs text-rouge">
                        {{ message.errors.contenu }}
                    </p>
                    <button
                        type="submit"
                        class="bouton-noir"
                        :disabled="
                            message.processing || !message.contenu.trim()
                        "
                    >
                        <Send class="size-4" /> Envoyer et prévenir par e-mail
                    </button>
                </form>
            </section>
        </div>

        <aside class="space-y-6 xl:sticky xl:top-6">
            <form
                v-if="droits.examiner"
                class="panneau space-y-4"
                @submit.prevent="enregistrer"
            >
                <Champ libelle="Statut" pour="statut">
                    <select id="statut" v-model="form.statut" class="champ">
                        <option
                            v-for="(libelle, cle) in STATUTS_CANDIDATURE"
                            :key="cle"
                            :value="cle"
                        >
                            {{ libelle }}
                        </option>
                    </select>
                </Champ>
                <div
                    v-if="decision"
                    class="space-y-2 border-l-4 border-jaune bg-gris-50 p-3"
                >
                    <p class="text-xs">
                        Le candidat sera prévenu par e-mail. Tu peux ajouter un
                        mot, envoyé avec la décision.
                    </p>
                    <select
                        v-if="modeles.length"
                        class="champ h-9 text-xs"
                        aria-label="Réponse type"
                        @change="
                            appliquerModele(
                                'mot',
                                Number(
                                    ($event.target as HTMLSelectElement).value,
                                ),
                            );
                            ($event.target as HTMLSelectElement).value = '';
                        "
                    >
                        <option value="">Réponse type…</option>
                        <option v-for="r in modeles" :key="r.id" :value="r.id">
                            {{ r.titre }}
                        </option>
                    </select>
                    <textarea
                        v-model="form.mot"
                        rows="4"
                        class="champ"
                        maxlength="3000"
                        :placeholder="`Mot facultatif (en ${candidature.langue.toUpperCase()})`"
                    />
                </div>
                <Champ libelle="Confiée à" pour="assignee">
                    <select
                        id="assignee"
                        v-model="form.assignee_a"
                        class="champ"
                    >
                        <option :value="null">Personne</option>
                        <option
                            v-for="r in recruteurs"
                            :key="r.id"
                            :value="r.id"
                        >
                            {{ r.nom }}
                        </option>
                    </select>
                </Champ>
                <Champ
                    libelle="Notes internes"
                    pour="notes"
                    aide="Jamais visibles par le candidat"
                >
                    <textarea
                        id="notes"
                        v-model="form.notes_internes"
                        rows="5"
                        class="champ"
                        maxlength="10000"
                    />
                </Champ>
                <button
                    type="submit"
                    class="bouton-noir w-full"
                    :disabled="form.processing"
                >
                    Enregistrer
                </button>
            </form>

            <section class="panneau space-y-2 text-sm">
                <h2 class="text-sm titre">Candidat</h2>
                <p>
                    <a
                        :href="`mailto:${candidature.candidat.email}`"
                        class="font-semibold underline"
                        >{{ candidature.candidat.email }}</a
                    >
                </p>
                <p class="text-gris-600">
                    Langue : {{ candidature.candidat.langue.toUpperCase() }}
                </p>
                <p class="text-gris-600">
                    Consentement donné le
                    {{ dateCourte(candidature.consentement_le) }}
                </p>
                <p v-if="candidature.examinee_par" class="text-gris-600">
                    Dernière décision : {{ candidature.examinee_par }}, le
                    {{ dateCourte(candidature.examinee_le as string) }}
                </p>
                <p v-if="candidature.suppression_le" class="text-gris-600">
                    Effacement automatique le
                    {{ dateCourte(candidature.suppression_le) }}
                </p>
                <div v-if="autres.length" class="border-t border-gris-200 pt-2">
                    <p
                        class="text-xs font-semibold tracking-[0.08em] text-gris-600 uppercase"
                    >
                        Autres candidatures
                    </p>
                    <ul class="mt-1 space-y-1">
                        <li v-for="a in autres" :key="a.id">
                            <Link
                                :href="
                                    url(
                                        `admin/recrutement/candidatures/${a.id}`,
                                    )
                                "
                                class="underline"
                                >{{ a.offre }}</Link
                            >
                            · {{ STATUTS_CANDIDATURE[a.statut] }}
                        </li>
                    </ul>
                </div>
                <button
                    v-if="droits.supprimer"
                    type="button"
                    class="bouton-danger mt-2 w-full"
                    @click="supprimer"
                >
                    Supprimer les données
                </button>
            </section>
        </aside>
    </div>
</template>
