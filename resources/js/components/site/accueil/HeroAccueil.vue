<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowUpRight } from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import Jauge from '@/components/site/Jauge.vue';
import { useMouvementReduit } from '@/composables/useDefilement';
import { useSite } from '@/composables/useSite';
import type { ProjetCarte } from '@/types/site';

defineProps<{ une: ProjetCarte | null }>();

const { t, brut, stade, jauge } = useSite();
const reduit = useMouvementReduit();

const lignes = computed(() => brut<string[]>('accueil.hero_lignes') ?? []);
const caracteres = computed(() =>
    Math.max(...lignes.value.map((l) => l.length), 6),
);

const niveau = ref(jauge.value.max);
let minuteur: ReturnType<typeof setTimeout> | undefined;

function boucle(n: number) {
    niveau.value = n;
    const max = jauge.value.max;
    const pause = n === max ? 2600 : n === 0 ? 900 : 1100;
    minuteur = setTimeout(() => boucle(n === max ? 0 : n + 1), pause);
}

onMounted(() => {
    if (reduit.value) {
        return;
    }

    niveau.value = 0;
    minuteur = setTimeout(() => boucle(1), 900);
});

onUnmounted(() => clearTimeout(minuteur));
</script>

<template>
    <section class="border-b border-ink">
        <div
            class="mx-auto flex min-h-[calc(100svh-4rem)] max-w-6xl flex-col px-4 pt-6 pb-6 sm:min-h-[calc(100svh-5rem)] sm:px-6 sm:pt-10"
        >
            <div class="flex items-center justify-between gap-4">
                <p v-reveal class="surtitre text-gris-500">
                    {{ t('accueil.hero_surtitre') }}
                </p>
                <p
                    v-reveal="100"
                    class="hidden surtitre text-gris-500 sm:block"
                >
                    BE · FR · NL · DE · EN
                </p>
            </div>

            <div
                class="mt-8 grid flex-1 content-center items-center gap-10 lg:mt-0 lg:grid-cols-[minmax(0,1fr)_auto] lg:gap-14"
            >
                <h1
                    class="@container titre leading-[1.1] tracking-[0.03em]"
                    :style="{ '--car': caracteres }"
                >
                    <span
                        v-for="(ligne, i) in lignes"
                        :key="i"
                        v-reveal="120 * i"
                        class="ligne"
                    >
                        <span
                            class="block text-[length:min(10.5rem,calc(100cqw/(var(--car)*0.64)))]"
                            :class="{ 'text-gris-300': i === 1 }"
                            >{{ ligne }}</span
                        >
                    </span>
                </h1>

                <div
                    v-reveal="400"
                    class="flex items-center gap-6 lg:flex-col lg:items-start"
                >
                    <Jauge
                        :niveau="niveau"
                        taille="libre"
                        class="size-28 sm:size-44 lg:size-[clamp(15rem,24vw,22rem)]"
                        :label="t('accueil.hero_jauge')"
                    />
                    <div aria-hidden="true" class="min-w-0">
                        <p class="surtitre text-gris-500">
                            {{
                                t('commun.niveau_sur', {
                                    niveau,
                                    max: jauge.max,
                                })
                            }}
                        </p>
                        <div class="mt-2 grid overflow-hidden">
                            <Transition name="glisse">
                                <p
                                    :key="niveau"
                                    class="text-base titre whitespace-nowrap [grid-area:1/1] sm:text-3xl"
                                >
                                    {{ stade(niveau)?.libelle }}
                                </p>
                            </Transition>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="mt-10 grid gap-6 border-t border-gris-200 pt-5 md:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_auto] md:items-end"
            >
                <p v-reveal="500" class="max-w-md text-gris-600 sm:text-lg">
                    {{ t('accueil.hero_intro') }}
                </p>

                <Link
                    v-if="une"
                    v-reveal="600"
                    :href="une.url"
                    class="group flex items-center justify-between gap-4 border border-ink p-3 pl-4 transition-colors hover:bg-ink hover:text-white"
                >
                    <span class="min-w-0">
                        <span
                            class="flex items-center gap-2 surtitre text-gris-500 group-hover:text-gris-400"
                        >
                            <span class="size-2 bg-rouge" aria-hidden="true" />
                            {{ t('accueil.a_la_une') }}
                        </span>
                        <span class="mt-1 block truncate text-sm titre">
                            {{ une.nom }}
                        </span>
                    </span>
                    <ArrowUpRight
                        class="size-5 shrink-0 transition-transform group-hover:rotate-45"
                    />
                </Link>

                <a
                    v-if="une"
                    v-reveal="700"
                    href="#a-la-une"
                    class="hidden items-center gap-2 justify-self-end surtitre md:flex"
                >
                    {{ t('accueil.defiler') }}
                    <ArrowDown class="size-4 animate-flotte" />
                </a>
            </div>
        </div>
    </section>
</template>

<style scoped>
.glisse-enter-active,
.glisse-leave-active {
    transition:
        transform 0.5s cubic-bezier(0.16, 1, 0.3, 1),
        opacity 0.5s;
}

.glisse-enter-from {
    transform: translateY(100%);
    opacity: 0;
}

.glisse-leave-to {
    transform: translateY(-100%);
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .glisse-enter-active,
    .glisse-leave-active {
        transition: none;
    }
}
</style>
