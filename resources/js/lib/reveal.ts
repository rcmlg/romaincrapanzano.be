import type { Directive } from 'vue';

let observateur: IntersectionObserver | null = null;

function observer(): IntersectionObserver {
    observateur ??= new IntersectionObserver(
        (entrees) => {
            for (const e of entrees) {
                if (e.isIntersecting) {
                    e.target.classList.add('is-visible');
                    observateur?.unobserve(e.target);
                }
            }
        },
        { threshold: 0.12, rootMargin: '0px 0px -8% 0px' },
    );

    return observateur;
}

export const reveal: Directive<HTMLElement, number | undefined> = {
    mounted(el, { value }) {
        el.classList.add('reveal');

        if (value) {
            el.style.setProperty('--reveal-delai', `${value}ms`);
        }

        observer().observe(el);
    },
    unmounted(el) {
        observateur?.unobserve(el);
    },
};
