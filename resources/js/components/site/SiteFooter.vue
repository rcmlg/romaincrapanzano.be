<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import SelecteurLangue from '@/components/site/SelecteurLangue.vue';
import { useSite } from '@/composables/useSite';

const { t, liens, asset, contacts } = useSite();

const navigation = computed(() => [
    { href: liens.value.projets, libelle: t('nav.projets') },
    { href: liens.value.pro, libelle: t('nav.pro') },
    { href: liens.value.perso, libelle: t('nav.perso') },
    { href: liens.value.avancement, libelle: t('nav.avancement') },
    { href: liens.value.holding, libelle: t('nav.holding') },
    { href: liens.value.charte, libelle: t('nav.charte') },
    { href: liens.value.rejoindre, libelle: t('nav.rejoindre') },
    { href: liens.value.dossier, libelle: t('nav.dossier') },
]);

const annee = new Date().getFullYear();
</script>

<template>
    <footer class="bg-ink text-white">
        <div class="mx-auto max-w-6xl px-4 pt-14 pb-8 sm:px-6">
            <div class="grid gap-12 md:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <img
                        :src="asset('brand/logo-vertical-blanc-sur-noir.svg')"
                        alt="Crapanzano Martin"
                        class="h-28 w-auto"
                        width="712"
                        height="520"
                    />
                    <p class="mt-6 max-w-sm text-sm text-gris-400">
                        {{ t('footer.texte') }}
                    </p>
                </div>

                <nav>
                    <p class="surtitre text-gris-400">
                        {{ t('footer.navigation') }}
                    </p>
                    <ul class="mt-4 space-y-3">
                        <li v-for="item in navigation" :key="item.href">
                            <Link
                                :href="item.href"
                                class="text-sm hover:underline"
                            >
                                {{ item.libelle }}
                            </Link>
                        </li>
                    </ul>
                </nav>

                <div>
                    <template v-if="contacts.length">
                        <p class="surtitre text-gris-400">
                            {{ t('footer.contact') }}
                        </p>
                        <ul class="mt-4 mb-8 space-y-3">
                            <li v-for="c in contacts" :key="c.href">
                                <a
                                    :href="c.href"
                                    :target="c.externe ? '_blank' : undefined"
                                    :rel="c.externe ? 'noopener' : undefined"
                                    class="text-sm hover:underline"
                                    >{{ c.libelle }}</a
                                >
                            </li>
                        </ul>
                    </template>
                    <p class="mb-3 surtitre text-gris-400">
                        {{ t('nav.langue') }}
                    </p>
                    <SelecteurLangue variante="ligne" sur-noir />
                </div>
            </div>

            <p class="mt-14 max-w-3xl text-xs leading-relaxed text-gris-400">
                {{ t('footer.mention') }}
            </p>

            <div
                class="mt-6 flex flex-col gap-2 border-t border-gris-800 pt-6 text-xs text-gris-400 sm:flex-row sm:justify-between"
            >
                <p>© {{ annee }} Crapanzano Martin. {{ t('footer.droits') }}</p>
                <p>{{ t('slogan') }}</p>
            </div>
        </div>
    </footer>
</template>
