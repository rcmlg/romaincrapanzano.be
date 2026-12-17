import type { useTextes } from '@/composables/useTextes';
import type { OffreCarte } from '@/types/recrutement';

type Textes = ReturnType<typeof useTextes>;

export function useOffre({ t, montant }: Textes) {
    function salaire(o: Pick<OffreCarte, 'salaire' | 'remunere'>): string {
        if (!o.remunere) {
            return t('offre.benevole');
        }

        const s = o.salaire;

        if (!s || (s.min === null && s.max === null)) {
            return t('offre.non_precise');
        }

        let texte: string;

        if (s.min !== null && s.max !== null && s.min !== s.max) {
            texte = `${montant(s.min)} – ${montant(s.max)}`;
        } else if (s.min !== null && s.max !== null) {
            texte = montant(s.min);
        } else if (s.min !== null) {
            texte = t('offre.a_partir', { montant: montant(s.min) });
        } else {
            texte = t('offre.jusqu_a', { montant: montant(s.max as number) });
        }

        return s.periode ? `${texte} ${t(`periodes.${s.periode}`)}` : texte;
    }

    function organisation(o: OffreCarte): string {
        return [
            t(`teletravail.${o.teletravail}`),
            o.heures_semaine
                ? t('offre.heures', { n: o.heures_semaine })
                : t(`temps.${o.temps}`),
        ].join(' · ');
    }

    return { salaire, organisation };
}
