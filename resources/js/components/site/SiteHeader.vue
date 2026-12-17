<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Menu, X } from '@lucide/vue';
import { computed, onUnmounted, ref, watch } from 'vue';
import SelecteurLangue from '@/components/site/SelecteurLangue.vue';
import { useSite } from '@/composables/useSite';

const page = usePage();
const { t, liens, asset } = useSite();

const ouvert = ref(false);

const navigation = computed(() => [
    { href: liens.value.pro, libelle: t('nav.pro'), categorie: 'pro' },
    { href: liens.value.perso, libelle: t('nav.perso'), categorie: 'perso' },
    { href: liens.value.avancement, libelle: t('nav.avancement') },
    { href: liens.value.holding, libelle: t('nav.holding') },
    ...((page.props.offres_ouvertes ?? 0) > 0
        ? [{ href: liens.value.rejoindre, libelle: t('nav.rejoindre') }]
        : []),
]);

const categorie = computed(() => {
    const { filtres, projet } = page.props as {
        filtres?: { categorie?: string | null };
        projet?: { categorie?: string };
    };

    return page.component === 'site/Projet'
        ? projet?.categorie
        : filtres?.categorie;
});

function actif(item: { href: string; categorie?: string }): boolean {
    if (item.categorie) {
        return item.categorie === categorie.value;
    }

    return page.url.split('?')[0] === new URL(item.href, 'http://x').pathname;
}

onUnmounted(router.on('navigate', () => (ouvert.value = false)));

watch(ouvert, (v) => {
    document.body.style.overflow = v ? 'hidden' : '';
});
</script>

<template>
    <header class="sticky top-0 z-40 border-b border-gris-200 bg-white">
        <div
            class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-4 sm:h-20 sm:px-6"
        >
            <Link :href="liens.accueil" class="shrink-0">
                <img
                    :src="asset('brand/logo-horizontal.svg')"
                    alt="Crapanzano Martin"
                    class="h-9 w-auto sm:h-11"
                    width="1121"
                    height="360"
                />
            </Link>

            <nav class="hidden items-center gap-7 lg:flex">
                <Link
                    v-for="item in navigation"
                    :key="item.href"
                    :href="item.href"
                    :aria-current="actif(item) ? 'page' : undefined"
                    :class="[
                        'relative py-2 text-xs font-semibold tracking-[0.14em] uppercase transition-colors',
                        actif(item)
                            ? 'text-ink after:absolute after:inset-x-0 after:-bottom-0.5 after:h-0.5 after:bg-ink'
                            : 'text-gris-600 hover:text-ink',
                    ]"
                >
                    {{ item.libelle }}
                </Link>
            </nav>

            <div class="flex items-center gap-1">
                <SelecteurLangue variante="ligne" class="hidden lg:flex" />
                <SelecteurLangue variante="compact" class="lg:hidden" />
                <button
                    type="button"
                    class="-mr-2 flex size-11 items-center justify-center lg:hidden"
                    :aria-expanded="ouvert"
                    aria-controls="menu-mobile"
                    :aria-label="
                        ouvert ? t('nav.fermer_menu') : t('nav.ouvrir_menu')
                    "
                    @click="ouvert = !ouvert"
                >
                    <X v-if="ouvert" class="size-6" />
                    <Menu v-else class="size-6" />
                </button>
            </div>
        </div>

        <div
            v-show="ouvert"
            id="menu-mobile"
            class="fixed inset-x-0 top-16 bottom-0 z-40 flex flex-col overflow-y-auto bg-white px-4 pt-6 pb-10 sm:top-20 sm:px-6 lg:hidden"
        >
            <nav class="flex flex-col">
                <Link
                    v-for="(item, i) in navigation"
                    :key="item.href"
                    :href="item.href"
                    :aria-current="actif(item) ? 'page' : undefined"
                    class="flex items-center gap-4 border-b border-gris-200 py-5 text-2xl titre"
                >
                    <span
                        :class="[
                            'size-2.5 shrink-0',
                            ['bg-ink', 'bg-jaune', 'bg-rouge', 'bg-gris-300'][
                                i
                            ],
                        ]"
                        aria-hidden="true"
                    />
                    {{ item.libelle }}
                </Link>
            </nav>
            <div class="mt-auto pt-10">
                <p class="mb-3 surtitre text-gris-500">{{ t('nav.langue') }}</p>
                <SelecteurLangue variante="ligne" />
            </div>
        </div>
    </header>
</template>
