import { onMounted, onUnmounted, ref } from 'vue';
import type { Ref } from 'vue';

export function hauteurHeader(): number {
    return document.querySelector('header')?.offsetHeight ?? 0;
}

export function useMouvementReduit(): Ref<boolean> {
    const reduit = ref(false);
    let requete: MediaQueryList | null = null;
    const maj = () => (reduit.value = requete?.matches ?? false);

    onMounted(() => {
        requete = window.matchMedia('(prefers-reduced-motion: reduce)');
        maj();
        requete.addEventListener('change', maj);
    });
    onUnmounted(() => requete?.removeEventListener('change', maj));

    return reduit;
}

export function useProgression(section: Ref<HTMLElement | null>) {
    const progression = ref(0);
    let image = 0;

    function calculer() {
        image = 0;
        const el = section.value;

        if (!el) {
            return;
        }

        const haut = hauteurHeader();
        const parcours = el.offsetHeight - (window.innerHeight - haut);
        const r = el.getBoundingClientRect();

        progression.value =
            parcours > 0
                ? Math.min(1, Math.max(0, (haut - r.top) / parcours))
                : 0;
    }

    function planifier() {
        image ||= requestAnimationFrame(calculer);
    }

    onMounted(() => {
        calculer();
        window.addEventListener('scroll', planifier, { passive: true });
        window.addEventListener('resize', planifier);
    });

    onUnmounted(() => {
        cancelAnimationFrame(image);
        window.removeEventListener('scroll', planifier);
        window.removeEventListener('resize', planifier);
    });

    return { progression, recalculer: planifier };
}
