export type Categorie = 'pro' | 'perso';

export type Etat = 'actif' | 'stand_by' | 'abandonne';

export type Teinte = 'gris' | 'jaune' | 'rouge' | 'ink';

export type PhotoProjet = {
    src?: string;
    alt?: string;
    icone?: string;
    teinte?: Teinte;
};

export type ProjetCarte = {
    slug: string;
    nom: string;
    client: string | null;
    categorie: Categorie;
    secteur: string;
    avancement: number;
    etat: Etat;
    accroche: string;
    annee_debut: number | null;
    annee_fin: number | null;
    brouillon: boolean;
    photos: PhotoProjet[];
    url: string;
};

export type Projet = ProjetCarte & {
    description: string[];
    role: string | null;
    technologies: string[];
    lien: string | null;
};

export type SecteurResume = {
    cle: string;
    nombre: number;
    noms: string[];
    url: string;
};

export type Niveau = {
    niveau: number;
    libelle: string;
    description: string;
};

export type Avancement = {
    max: number;
    niveaux: Niveau[];
};

export type LocaleSite = {
    code: string;
    nom: string;
    intl: string;
};

export type LiensSite = {
    accueil: string;
    projets: string;
    pro: string;
    perso: string;
    avancement: string;
    holding: string;
};

export type ContactsSite = Partial<
    Record<'email' | 'linkedin' | 'github' | 'instagram', string>
>;
