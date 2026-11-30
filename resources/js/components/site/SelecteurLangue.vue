<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { ref } from 'vue';
import { onClickOutside } from '@vueuse/core';
import { useSite } from '@/composables/useSite';

withDefaults(
    defineProps<{
        variante?: 'ligne' | 'compact';
        surNoir?: boolean;
    }>(),
    { variante: 'ligne', surNoir: false },
);

const page = usePage();
const { locale, t } = useSite();

const ouvert = ref(false);
const racine = ref<HTMLElement | null>(null);
onClickOutside(racine, () => (ouvert.value = false));
</script>

<template>
    <nav
        v-if="variante === 'ligne'"
        :aria-label="t('nav.langue')"
        class="flex items-center"
    >
        <Link
            v-for="l in page.props.locales"
            :key="l.code"
            :href="page.props.alternates[l.code]"
            :hreflang="l.code"
            :lang="l.code"
            :title="l.nom"
            :aria-current="l.code === locale ? 'true' : undefined"
            :class="[
                'flex h-9 min-w-9 items-center justify-center px-1.5 text-xs font-semibold tracking-[0.12em] uppercase transition-colors',
                l.code === locale
                    ? surNoir
                        ? 'bg-white text-ink'
                        : 'bg-ink text-white'
                    : surNoir
                      ? 'text-gris-400 hover:text-white'
                      : 'text-gris-500 hover:text-ink',
            ]"
        >
            {{ l.code }}
        </Link>
    </nav>

    <div v-else ref="racine" class="relative">
        <button
            type="button"
            class="flex h-10 items-center gap-1 px-2 text-xs font-semibold tracking-[0.12em] uppercase"
            :aria-expanded="ouvert"
            :aria-label="t('nav.langue')"
            @click="ouvert = !ouvert"
        >
            {{ locale }}
            <ChevronDown
                class="size-3.5 transition-transform"
                :class="{ 'rotate-180': ouvert }"
            />
        </button>
        <ul
            v-show="ouvert"
            class="absolute right-0 z-50 mt-1 w-40 border border-ink bg-white py-1"
        >
            <li v-for="l in page.props.locales" :key="l.code">
                <Link
                    :href="page.props.alternates[l.code]"
                    :hreflang="l.code"
                    :lang="l.code"
                    :aria-current="l.code === locale ? 'true' : undefined"
                    class="flex items-center justify-between px-3 py-2.5 text-sm hover:bg-gris-50"
                    @click="ouvert = false"
                >
                    <span>{{ l.nom }}</span>
                    <span
                        :class="[
                            'text-[10px] font-semibold tracking-[0.12em] uppercase',
                            l.code === locale ? 'text-ink' : 'text-gris-400',
                        ]"
                        >{{ l.code }}</span
                    >
                </Link>
            </li>
        </ul>
    </div>
</template>
