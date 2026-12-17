<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import Champ from '@/components/admin/Champ.vue';
import EnTete from '@/components/admin/EnTete.vue';
import { useAdmin } from '@/composables/useAdmin';

defineProps<{
    utilisateurs: {
        id: number;
        nom: string;
        email: string;
        role: string | null;
        cree_le: string | null;
    }[];
    roles: string[];
}>();

const page = usePage();
const { url } = useAdmin();

const libelles: Record<string, string> = {
    admin: 'Admin',
    redacteur: 'Rédacteur',
    traducteur: 'Traducteur',
    recruteur: 'Recruteur',
};
const descriptions: Record<string, string> = {
    admin: 'Tout : publie, supprime, gère les comptes et le recrutement.',
    redacteur:
        'Écrit et modifie les brouillons, ajoute des images. Ne publie pas.',
    traducteur: 'Ne modifie que les textes NL, DE et EN.',
    recruteur:
        'Examine les candidatures et écrit aux candidats. Ne touche ni aux offres ni aux projets.',
};

const moi = computed(() => page.props.auth.user?.id);
const erreurRole = computed(
    () => (page.props.errors as Record<string, string>).role,
);

const form = useForm({ nom: '', email: '', role: 'redacteur' });

function creer() {
    form.post(url('admin/utilisateurs'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function changerRole(id: number, role: string) {
    router.put(
        url(`admin/utilisateurs/${id}`),
        { role },
        { preserveScroll: true },
    );
}

function supprimer(id: number, email: string) {
    if (confirm(`Supprimer le compte ${email} ?`)) {
        router.delete(url(`admin/utilisateurs/${id}`), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head title="Utilisateurs" />

    <EnTete
        titre="Utilisateurs"
        description="Qui a accès au back-office, et pour faire quoi."
    />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="self-start overflow-x-auto border border-gris-200 bg-white">
            <p
                v-if="erreurRole"
                class="border-b border-gris-200 p-3 text-sm text-rouge"
            >
                {{ erreurRole }}
            </p>
            <table class="w-full min-w-[560px] text-sm">
                <tbody class="divide-y divide-gris-200">
                    <tr v-for="u in utilisateurs" :key="u.id">
                        <td class="px-4 py-3">
                            <span class="font-semibold">{{ u.nom }}</span>
                            <span
                                v-if="u.id === moi"
                                class="ml-2 text-xs text-gris-500"
                                >(toi)</span
                            >
                            <span class="block text-xs text-gris-500">{{
                                u.email
                            }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <select
                                :value="u.role ?? ''"
                                class="champ h-9 w-40"
                                aria-label="Rôle"
                                @change="
                                    changerRole(
                                        u.id,
                                        ($event.target as HTMLSelectElement)
                                            .value,
                                    )
                                "
                            >
                                <option v-for="r in roles" :key="r" :value="r">
                                    {{ libelles[r] }}
                                </option>
                            </select>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button
                                v-if="u.id !== moi"
                                type="button"
                                class="p-1.5 text-rouge"
                                aria-label="Supprimer"
                                @click="supprimer(u.id, u.email)"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <form class="panneau space-y-4 self-start" @submit.prevent="creer">
            <h2 class="text-sm titre">Inviter quelqu'un</h2>
            <Champ libelle="Nom" pour="u-nom" :erreur="form.errors.nom"
                ><input id="u-nom" v-model="form.nom" class="champ" required
            /></Champ>
            <Champ libelle="E-mail" pour="u-email" :erreur="form.errors.email"
                ><input
                    id="u-email"
                    v-model="form.email"
                    type="email"
                    class="champ"
                    required
            /></Champ>
            <Champ
                libelle="Rôle"
                pour="u-role"
                :erreur="form.errors.role"
                :aide="descriptions[form.role]"
            >
                <select id="u-role" v-model="form.role" class="champ">
                    <option v-for="r in roles" :key="r" :value="r">
                        {{ libelles[r] }}
                    </option>
                </select>
            </Champ>
            <button
                type="submit"
                class="bouton-noir w-full"
                :disabled="form.processing"
            >
                Créer le compte
            </button>
            <p class="text-xs text-gris-500">
                La personne reçoit un e-mail pour choisir son mot de passe.
            </p>
        </form>
    </div>
</template>
