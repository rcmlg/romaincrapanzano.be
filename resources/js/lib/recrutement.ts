export const TYPES_OFFRE: Record<string, string> = {
    benevolat: 'Bénévolat',
    stage: 'Stage',
    job_etudiant: 'Job étudiant',
    freelance: 'Freelance',
    cdd: 'CDD',
    cdi: 'CDI',
};

export const TYPES_REMUNERES = [
    'stage',
    'job_etudiant',
    'freelance',
    'cdd',
    'cdi',
];

export const STATUTS_OFFRE: Record<string, [string, string]> = {
    brouillon: ['Brouillon', 'bg-jaune'],
    ouverte: ['Ouverte', 'bg-ink text-white'],
    programmee: ['Annoncée', 'border border-ink'],
    fermee: ['Fermée', 'border border-gris-400 text-gris-600'],
};

export const STATUTS_CANDIDATURE: Record<string, string> = {
    envoyee: 'Envoyée',
    examen: 'En examen',
    acceptee: 'Acceptée',
    refusee: 'Refusée',
    retiree: 'Retirée',
};

export const NOMS_LANGUES: Record<string, string> = {
    fr: 'Français',
    nl: 'Néerlandais',
    de: 'Allemand',
    en: 'Anglais',
};
