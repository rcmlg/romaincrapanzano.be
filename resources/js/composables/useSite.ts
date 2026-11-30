import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { ProjetCarte } from '@/types/site';

type Remplacements = Record<string, string | number>;

export function useSite() {
    const page = usePage();

    const locale = computed(() => page.props.locale);
    const jauge = computed(() => page.props.avancement);
    const liens = computed(() => page.props.liens);

    const contacts = computed(() => {
        const { email, linkedin, github, instagram } = page.props.contacts;

        return [
            {
                libelle: email,
                href: email && `mailto:${email}`,
                externe: false,
            },
            { libelle: 'LinkedIn', href: linkedin, externe: true },
            { libelle: 'GitHub', href: github, externe: true },
            { libelle: 'Instagram', href: instagram, externe: true },
        ].filter(
            (c): c is { libelle: string; href: string; externe: boolean } =>
                Boolean(c.href),
        );
    });

    function brut<T = unknown>(cle: string): T | undefined {
        return cle
            .split('.')
            .reduce<unknown>(
                (v, k) =>
                    v && typeof v === 'object'
                        ? (v as Record<string, unknown>)[k]
                        : undefined,
                page.props.t,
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

    function asset(chemin: string): string {
        return `${page.props.racine}/${chemin.replace(/^\//, '')}`;
    }

    function stade(niveau: number) {
        return jauge.value.niveaux[Math.round(niveau)];
    }

    function periode(
        p: Pick<ProjetCarte, 'annee_debut' | 'annee_fin' | 'etat'>,
    ): string {
        if (!p.annee_debut) {
            return p.annee_fin ? String(p.annee_fin) : '';
        }

        if (!p.annee_fin && p.etat === 'abandonne') {
            return String(p.annee_debut);
        }

        if (!p.annee_fin) {
            return t('commun.depuis', { annee: p.annee_debut });
        }

        return p.annee_debut === p.annee_fin
            ? String(p.annee_debut)
            : `${p.annee_debut} – ${p.annee_fin}`;
    }

    return {
        locale,
        jauge,
        liens,
        contacts,
        t,
        brut,
        asset,
        stade,
        periode,
    };
}
