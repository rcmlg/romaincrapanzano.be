<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import CarteProjet from '@/components/site/CarteProjet.vue';
import { useProgression } from '@/composables/useDefilement';
import { useSite } from '@/composables/useSite';
import type { ProjetCarte } from '@/types/site';

const props = defineProps<{ projets: ProjetCarte[] }>();

const { t, liens } = useSite();

const section = ref<HTMLElement | null>(null);
const piste = ref<HTMLElement | null>(null);
const distance = ref(0);
const epingle = ref(false);

const { progression, recalculer } = useProgression(section);

function mesurer() {
    epingle.value = window.matchMedia('(min-width: 1024px)').matches;
    distance.value =
        epingle.value && piste.value
            ? Math.max(0, piste.value.scrollWidth - window.innerWidth)
            : 0;
    recalculer();
}

onMounted(async () => {
    await nextTick();
    mesurer();
    window.addEventListener('resize', mesurer);
});
onUnmounted(() => window.removeEventListener('resize', mesurer));

const decalage = computed(() =>
    epingle.value ? -progression.value * distance.value : 0,
);

const compteur = computed(() => String(props.projets.length).padStart(2, '0'));
</script>

<template>
    <section
        ref="section"
        class="relative"
        :style="
            epingle
                ? { height: `calc(100svh - 5rem + ${distance}px)` }
                : undefined
        "
    >
        <div
            class="lg:sticky lg:top-20 lg:flex lg:h-[calc(100svh-5rem)] lg:flex-col lg:justify-center lg:overflow-hidden"
        >
            <div
                ref="piste"
                class="no-scrollbar flex snap-x snap-mandatory scroll-px-4 gap-5 overflow-x-auto px-4 py-16 will-change-transform sm:scroll-px-6 sm:px-6 lg:w-max lg:snap-none lg:gap-10 lg:overflow-visible lg:px-[max(1.5rem,calc((100vw-72rem)/2+1.5rem))] lg:py-0"
                :style="{ transform: `translate3d(${decalage}px,0,0)` }"
            >
                <div
                    class="flex w-[85%] shrink-0 snap-start flex-col justify-between sm:w-[60%] lg:w-[30rem]"
                >
                    <div>
                        <p class="surtitre text-gris-500">
                            (02) · {{ compteur }}
                            {{ t('accueil.chiffres_projets') }}
                        </p>
                        <h2
                            class="mt-4 text-4xl titre leading-[0.95] sm:text-5xl lg:text-5xl"
                        >
                            {{ t('accueil.pro_titre') }}
                        </h2>
                        <p class="mt-5 max-w-sm text-gris-600 sm:text-lg">
                            {{ t('accueil.pro_intro') }}
                        </p>
                    </div>
                    <div
                        class="mt-8 hidden h-1.5 w-full bg-gris-100 lg:block"
                        aria-hidden="true"
                    >
                        <div
                            class="h-full bg-jaune"
                            :style="{ width: `${progression * 100}%` }"
                        />
                    </div>
                </div>

                <CarteProjet
                    v-for="p in projets"
                    :key="p.slug"
                    :projet="p"
                    class="w-[78%] shrink-0 snap-start sm:w-[45%] lg:w-[24rem]"
                />

                <Link
                    :href="liens.pro"
                    class="group flex w-[60%] shrink-0 snap-start flex-col items-center justify-center gap-5 border border-ink p-8 text-center transition-colors hover:bg-ink hover:text-white sm:w-[40%] lg:w-[20rem]"
                >
                    <span
                        class="flex size-20 items-center justify-center rounded-full border border-current transition-transform duration-500 group-hover:-rotate-45"
                    >
                        <ArrowRight class="size-7" />
                    </span>
                    <span class="text-lg titre">{{
                        t('accueil.pro_fin')
                    }}</span>
                </Link>
            </div>
        </div>
    </section>
</template>
