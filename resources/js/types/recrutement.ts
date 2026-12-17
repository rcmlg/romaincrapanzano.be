export type OptionChamp = { valeur: string; libelle: string };

export type ChampFormulaire = {
    id: string;
    type: string;
    libelle: string;
    aide?: string | null;
    indication?: string | null;
    obligatoire?: boolean;
    largeur?: 'pleine' | 'demi';
    options?: OptionChamp[];
    min?: number | null;
    max?: number | null;
};

export type FormulairePresente = {
    id: number;
    slug: string;
    langue: string;
    nom: string;
    description: string | null;
    libelle_bouton: string | null;
    message_succes: string | null;
    champs: ChampFormulaire[];
};

export type ValeurReponse =
    | string
    | number
    | boolean
    | string[]
    | null
    | undefined;

export type Reponses = Record<string, ValeurReponse>;

export type SalaireOffre = {
    min: number | null;
    max: number | null;
    periode: string | null;
};

export type OffreCarte = {
    id: number;
    slug: string;
    url: string;
    langue: string;
    langues: string[];
    titre: string;
    resume: string;
    type: string;
    remunere: boolean;
    mode: string;
    recruteur: string;
    projet: { nom: string; url: string | null } | null;
    lieu: string | null;
    teletravail: string;
    temps: string;
    heures_semaine: number | null;
    salaire: SalaireOffre | null;
    ferme_le: string | null;
    places: number | null;
    places_restantes: number | null;
    tests: number;
    blocage: string | null;
};

export type OffreComplete = OffreCarte & {
    description: string;
    missions: string[];
    profil: string[];
    avantages: string[];
    ouvre_le: string | null;
    publiee_le: string;
};

export type TestCandidature = {
    id: number;
    titre: string;
    duree_minutes: number | null;
    seuil: number;
    questions: number;
    essais_max: number;
    essais_utilises: number;
    pourcentage: number | null;
    reussi: boolean | null;
    en_cours: string | boolean | null;
    url: string | null;
    tentatives: {
        id: number;
        langue: string;
        commencee_le: string;
        rendue_le: string | null;
        automatique: boolean;
        bonnes: number | null;
        total: number | null;
        pourcentage: number | null;
    }[];
};

export type MessageCandidature = {
    id: number;
    du_candidat: boolean;
    auteur: string;
    contenu: string;
    envoye_le: string;
    lu: boolean;
};

export type LigneReponse = {
    type: string;
    libelle: string;
    valeur: string | null;
};
