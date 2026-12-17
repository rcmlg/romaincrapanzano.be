import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export const LANGUES = ['fr', 'nl', 'de', 'en'] as const;
export type Langue = (typeof LANGUES)[number];
export type Traduit = Record<Langue, string>;

export function useAdmin() {
    const page = usePage();

    const permissions = computed(() => page.props.auth.permissions ?? []);

    function url(chemin: string): string {
        return `${page.props.racine}/${chemin.replace(/^\//, '')}`;
    }

    function peut(permission: string): boolean {
        return permissions.value.includes(permission);
    }

    async function postJson<T>(chemin: string, corps: unknown): Promise<T> {
        const jeton = decodeURIComponent(
            document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
        );

        const reponse = await fetch(url(chemin), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': jeton,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(corps),
        });

        const donnees = await reponse.json().catch(() => ({}));

        if (!reponse.ok) {
            throw new Error(
                (donnees as { message?: string }).message ??
                    `Erreur ${reponse.status}`,
            );
        }

        return donnees as T;
    }

    function traduitVide(): Traduit {
        return { fr: '', nl: '', de: '', en: '' };
    }

    function dateCourte(iso: string): string {
        return new Intl.DateTimeFormat('fr-BE', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        }).format(new Date(iso));
    }

    function dateHeure(iso: string): string {
        return new Intl.DateTimeFormat('fr-BE', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'Europe/Brussels',
        }).format(new Date(iso));
    }

    return {
        url,
        peut,
        postJson,
        traduitVide,
        dateCourte,
        dateHeure,
        permissions,
    };
}
