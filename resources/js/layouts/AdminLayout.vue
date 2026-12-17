<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Briefcase,
    ClipboardCheck,
    ExternalLink,
    FileText,
    FolderKanban,
    Inbox,
    MessageSquareText,
    LayoutGrid,
    LogOut,
    Menu,
    UserCog,
    Users,
    X,
} from '@lucide/vue';
import { computed, onUnmounted, ref } from 'vue';
import { Toaster } from '@/components/ui/sonner';
import { useAdmin } from '@/composables/useAdmin';

const page = usePage();
const { url, peut } = useAdmin();

const ouvert = ref(false);
onUnmounted(router.on('navigate', () => (ouvert.value = false)));

const navigation = computed(() =>
    [
        {
            href: url('admin'),
            libelle: 'Tableau de bord',
            icone: LayoutGrid,
            visible: true,
            exact: true,
        },
        {
            href: url('admin/projets'),
            libelle: 'Projets',
            icone: FolderKanban,
            visible: peut('projets.voir'),
        },
        {
            href: url('admin/recrutement/candidatures'),
            libelle: 'Candidatures',
            icone: Inbox,
            visible: peut('recrutement.voir'),
        },
        {
            href: url('admin/recrutement/offres'),
            libelle: 'Offres',
            icone: Briefcase,
            visible: peut('recrutement.gerer'),
        },
        {
            href: url('admin/recrutement/tests'),
            libelle: 'Tests',
            icone: ClipboardCheck,
            visible: peut('recrutement.gerer'),
        },
        {
            href: url('admin/recrutement/reponses-types'),
            libelle: 'Réponses types',
            icone: MessageSquareText,
            visible: peut('recrutement.gerer'),
        },
        {
            href: url('admin/formulaires'),
            libelle: 'Formulaires',
            icone: FileText,
            visible: peut('formulaires.gerer'),
        },
        {
            href: url('admin/utilisateurs'),
            libelle: 'Utilisateurs',
            icone: Users,
            visible: peut('utilisateurs.gerer'),
        },
    ].filter((n) => n.visible),
);

const libellesRoles: Record<string, string> = {
    admin: 'Admin',
    redacteur: 'Rédacteur',
    traducteur: 'Traducteur',
    recruteur: 'Recruteur',
};

function actif(href: string, exact = false): boolean {
    const chemin = new URL(href).pathname;
    const courant = page.url.split('?')[0];

    return exact ? courant === chemin : courant.startsWith(chemin);
}

function deconnecter() {
    router.post(url('logout'));
}
</script>

<template>
    <div class="min-h-svh bg-gris-50 font-sans text-ink lg:flex">
        <header
            class="sticky top-0 z-40 flex h-14 items-center justify-between border-b border-gris-200 bg-white px-4 lg:hidden"
        >
            <Link :href="url('admin')" class="flex items-center gap-2.5">
                <img :src="url('brand/symbole.svg')" alt="" class="size-8" />
                <span class="text-xs titre">Back-office</span>
            </Link>
            <button
                type="button"
                class="flex size-10 items-center justify-center"
                :aria-expanded="ouvert"
                :aria-label="ouvert ? 'Fermer le menu' : 'Ouvrir le menu'"
                @click="ouvert = !ouvert"
            >
                <X v-if="ouvert" class="size-5" />
                <Menu v-else class="size-5" />
            </button>
        </header>

        <aside
            :class="[
                'fixed inset-x-0 top-14 bottom-0 z-30 flex-col border-r border-gris-200 bg-white lg:sticky lg:top-0 lg:flex lg:h-svh lg:w-64 lg:shrink-0',
                ouvert ? 'flex' : 'hidden',
            ]"
        >
            <Link
                :href="url('admin')"
                class="hidden items-center gap-3 border-b border-gris-200 px-5 py-5 lg:flex"
            >
                <img :src="url('brand/symbole.svg')" alt="" class="size-10" />
                <span>
                    <span class="block text-xs titre">Crapanzano Martin</span>
                    <span class="block text-xs text-gris-500">Back-office</span>
                </span>
            </Link>

            <nav class="flex-1 space-y-1 p-3">
                <Link
                    v-for="n in navigation"
                    :key="n.href"
                    :href="n.href"
                    :aria-current="actif(n.href, n.exact) ? 'page' : undefined"
                    :class="[
                        'flex items-center gap-3 px-3 py-2.5 text-sm font-medium transition-colors',
                        actif(n.href, n.exact)
                            ? 'bg-ink text-white'
                            : 'text-gris-700 hover:bg-gris-100',
                    ]"
                >
                    <component :is="n.icone" class="size-4" />
                    {{ n.libelle }}
                </Link>
            </nav>

            <div class="space-y-1 border-t border-gris-200 p-3">
                <a
                    :href="url('fr')"
                    target="_blank"
                    class="flex items-center gap-3 px-3 py-2 text-sm text-gris-700 hover:bg-gris-100"
                >
                    <ExternalLink class="size-4" /> Voir le site
                </a>
                <Link
                    :href="url('settings/profile')"
                    class="flex items-center gap-3 px-3 py-2 text-sm text-gris-700 hover:bg-gris-100"
                >
                    <UserCog class="size-4" /> Mon compte
                </Link>
                <button
                    type="button"
                    class="flex w-full items-center gap-3 px-3 py-2 text-sm text-gris-700 hover:bg-gris-100"
                    @click="deconnecter"
                >
                    <LogOut class="size-4" /> Déconnexion
                </button>
                <p class="px-3 pt-2 text-xs text-gris-500">
                    {{ page.props.auth.user?.name }}
                    <span
                        v-if="page.props.auth.role"
                        class="ml-1 bg-gris-100 px-1.5 py-0.5 font-semibold text-gris-700"
                        >{{ libellesRoles[page.props.auth.role] }}</span
                    >
                </p>
            </div>
        </aside>

        <main class="min-w-0 flex-1">
            <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-10 lg:py-10">
                <slot />
            </div>
        </main>

        <Toaster position="top-right" rich-colors />
    </div>
</template>
