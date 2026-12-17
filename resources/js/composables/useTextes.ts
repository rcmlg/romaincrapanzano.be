import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

type Remplacements = Record<string, string | number>;

export function useTextes(source: () => Record<string, unknown> | undefined) {
    const page = usePage();

    const intl = computed(
        () =>
            page.props.locales?.find((l) => l.code === page.props.locale)
                ?.intl ?? 'fr-BE',
    );

    function brut<T = unknown>(cle: string): T | undefined {
        return cle
            .split('.')
            .reduce<unknown>(
                (v, k) =>
                    v && typeof v === 'object'
                        ? (v as Record<string, unknown>)[k]
                        : undefined,
                source(),
            ) as T | undefined;
    }

    function t(cle: string, remplacements: Remplacements = {}): string {
        const valeur = brut<string>(cle);

        if (typeof valeur !== 'string') {
            return cle;
        }

        return Object.entries(remplacements).reduce(
            (s, [k, v]) => s.replaceAll(`:${k}`, String(v)),
            valeur,
        );
    }

    function date(iso: string | null | undefined, heure = false): string {
        if (!iso) {
            return '';
        }

        return new Intl.DateTimeFormat(intl.value, {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
            ...(heure ? { hour: '2-digit', minute: '2-digit' } : {}),
        }).format(new Date(iso));
    }

    function montant(valeur: number): string {
        return new Intl.NumberFormat(intl.value, {
            style: 'currency',
            currency: 'EUR',
            maximumFractionDigits: Number.isInteger(valeur) ? 0 : 2,
        }).format(valeur);
    }

    return { t, brut, date, montant, intl };
}
