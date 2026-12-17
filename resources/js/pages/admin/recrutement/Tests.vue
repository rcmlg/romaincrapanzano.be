<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Library, Plus } from '@lucide/vue';
import EnTete from '@/components/admin/EnTete.vue';
import { useAdmin } from '@/composables/useAdmin';

defineProps<{
    tests: {
        id: number;
        titre: string;
        langues: string[];
        questions: number;
        duree_minutes: number | null;
        seuil: number;
        essais_max: number;
        tentatives: number;
        offres: number;
    }[];
    banques: {
        id: number;
        nom: string;
        langues: string[];
        questions: number;
        tests: number;
    }[];
}>();

const { url } = useAdmin();
</script>

<template>
    <Head title="Tests" />

    <EnTete
        titre="Tests"
        description="Les questions vivent dans des banques. Un test tire ses questions dans une ou plusieurs banques, puis se rattache à des offres."
    >
        <Link
            :href="url('admin/recrutement/banques/create')"
            class="bouton-contour"
        >
            <Library class="size-4" /> Nouvelle banque
        </Link>
        <Link :href="url('admin/recrutement/tests/create')" class="bouton-noir">
            <Plus class="size-4" /> Nouveau test
        </Link>
    </EnTete>

    <div
        class="grid items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]"
    >
        <section>
            <h2 class="mb-3 text-sm titre">Tests</h2>
            <ul
                v-if="tests.length"
                class="divide-y divide-gris-200 border border-gris-200 bg-white"
            >
                <li v-for="t in tests" :key="t.id">
                    <Link
                        :href="url(`admin/recrutement/tests/${t.id}/edit`)"
                        class="block px-4 py-3 hover:bg-gris-50"
                    >
                        <span class="font-semibold">{{ t.titre }}</span>
                        <span class="block text-xs text-gris-600">
                            {{ t.questions }} question(s) ·
                            {{
                                t.duree_minutes
                                    ? `${t.duree_minutes} min`
                                    : 'sans limite'
                            }}
                            · seuil {{ t.seuil }} % ·
                            {{ t.essais_max }} essai(s) ·
                            {{
                                t.langues.map((l) => l.toUpperCase()).join(' ')
                            }}
                        </span>
                        <span class="block text-xs text-gris-500">
                            {{ t.offres }} offre(s) ·
                            {{ t.tentatives }} passage(s)
                        </span>
                    </Link>
                </li>
            </ul>
            <p v-else class="panneau text-sm text-gris-600">
                Aucun test. Crée d'abord une banque de questions.
            </p>
        </section>

        <section>
            <h2 class="mb-3 text-sm titre">Banques de questions</h2>
            <ul
                v-if="banques.length"
                class="divide-y divide-gris-200 border border-gris-200 bg-white"
            >
                <li v-for="b in banques" :key="b.id">
                    <Link
                        :href="url(`admin/recrutement/banques/${b.id}/edit`)"
                        class="block px-4 py-3 hover:bg-gris-50"
                    >
                        <span class="font-semibold">{{ b.nom }}</span>
                        <span class="block text-xs text-gris-600">
                            {{ b.questions }} question(s) ·
                            {{ b.tests }} test(s) ·
                            {{
                                b.langues.map((l) => l.toUpperCase()).join(' ')
                            }}
                        </span>
                    </Link>
                </li>
            </ul>
            <p v-else class="panneau text-sm text-gris-600">Aucune banque.</p>
        </section>
    </div>
</template>
