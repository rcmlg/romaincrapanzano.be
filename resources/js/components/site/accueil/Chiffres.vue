<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import { useMouvementReduit } from '@/composables/useDefilement';

const props = defineProps<{
    chiffres: { valeur: number; libelle: string; accent?: boolean }[];
}>();

const racine = ref<HTMLElement | null>(null);
const affiches = ref(props.chiffres.map((c) => c.valeur));
const reduit = useMouvementReduit();
let observateur: IntersectionObserver | null = null;

function compter() {
    const debut = performance.now();
    const duree = 1400;

    const image = (maintenant: number) => {
        const p = Math.min(1, (maintenant - debut) / duree);
        const lisse = 1 - Math.pow(1 - p, 4);
        affiches.value = props.chiffres.map((c) =>
            Math.round(c.valeur * lisse),
        );

        if (p < 1) {
            requestAnimationFrame(image);
        }
    };

    requestAnimationFrame(image);
}

onMounted(() => {
    if (reduit.value || !racine.value) {
        return;
    }

    affiches.value = props.chiffres.map(() => 0);
    observateur = new IntersectionObserver(
        ([e]) => {
            if (e.isIntersecting) {
                compter();
                observateur?.disconnect();
            }
        },
        { threshold: 0.4 },
    );
    observateur.observe(racine.value);
});

onUnmounted(() => observateur?.disconnect());
</script>

<template>
    <dl
        ref="racine"
        class="grid grid-cols-2 border-t border-ink lg:grid-cols-4"
    >
        <div
            v-for="(c, i) in chiffres"
            :key="i"
            class="flex flex-col border-b border-gris-200 py-8 pr-4 odd:border-r odd:pr-6 even:pl-6 lg:border-r lg:px-6 lg:first:pl-0 lg:last:border-r-0"
        >
            <dt class="order-2 mt-3 surtitre text-gris-500">{{ c.libelle }}</dt>
            <dd
                class="order-1 text-6xl titre tabular-nums sm:text-7xl"
                :class="{ 'text-rouge': c.accent }"
            >
                {{ affiches[i] }}
            </dd>
        </div>
    </dl>
</template>
