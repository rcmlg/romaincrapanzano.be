<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import Jauge from '@/components/site/Jauge.vue';
import { useProgression } from '@/composables/useDefilement';
import { useSite } from '@/composables/useSite';

const { t, jauge, liens } = useSite();

const section = ref<HTMLElement | null>(null);
const { progression } = useProgression(section);

const etapes = computed(() => jauge.value.niveaux.length);
const niveau = computed(() =>
    Math.min(etapes.value - 1, Math.floor(progression.value * etapes.value)),
);
const courant = computed(() => jauge.value.niveaux[niveau.value]);
</script>

<template>
    <section
        ref="section"
        class="relative h-[300svh] bg-ink text-white"
        :aria-label="t('accueil.avancement_titre')"
    >
        <div
            class="sticky top-16 flex h-[calc(100svh-4rem)] items-center overflow-hidden sm:top-20 sm:h-[calc(100svh-5rem)]"
        >
            <div
                class="mx-auto grid w-full max-w-6xl grid-cols-1 items-center gap-8 px-4 sm:px-6 lg:grid-cols-[auto_minmax(0,1fr)] lg:gap-20"
            >
                <Jauge
                    :niveau="niveau"
                    taille="libre"
                    sur-noir
                    class="size-44 sm:size-60 lg:size-[clamp(18rem,30vw,26rem)]"
                    :label="`${courant?.libelle}`"
                />

                <div class="@container min-w-0">
                    <p class="surtitre text-gris-500">
                        (03) · {{ t('accueil.avancement_titre') }}
                    </p>

                    <div aria-live="polite" class="mt-5">
                        <p class="surtitre text-jaune">
                            {{
                                t('commun.niveau_sur', {
                                    niveau,
                                    max: jauge.max,
                                })
                            }}
                        </p>
                        <p
                            :key="niveau"
                            class="apparition mt-3 text-[length:min(4.5rem,calc(100cqw/12))] titre leading-[0.95]"
                        >
                            {{ courant?.libelle }}
                        </p>
                        <p
                            :key="`d${niveau}`"
                            class="apparition mt-5 max-w-lg text-lg text-gris-400 sm:text-xl"
                        >
                            {{ courant?.description }}
                        </p>
                    </div>

                    <ol
                        class="mt-10 grid max-w-md grid-cols-4 gap-2"
                        aria-hidden="true"
                    >
                        <li
                            v-for="n in jauge.niveaux"
                            :key="n.niveau"
                            class="h-1 transition-colors duration-500"
                            :class="
                                n.niveau <= niveau ? 'bg-white' : 'bg-gris-700'
                            "
                        />
                    </ol>

                    <Link
                        :href="liens.avancement"
                        class="group mt-10 inline-flex items-center gap-3 text-xs font-semibold tracking-[0.14em] uppercase"
                    >
                        <span
                            class="flex size-11 items-center justify-center rounded-full border border-white transition-colors group-hover:bg-white group-hover:text-ink"
                        >
                            <ArrowRight class="size-4" />
                        </span>
                        {{ t('accueil.avancement_lien') }}
                    </Link>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.apparition {
    animation: apparition 0.6s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes apparition {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .apparition {
        animation: none;
    }
}
</style>
