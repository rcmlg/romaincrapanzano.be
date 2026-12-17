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
    charte: string;
    rejoindre: string;
    dossier: string;
};

export type LogoCharte = {
    cle: string;
    groupe: 'logo' | 'symbole';
    fond: 'clair' | 'noir';
    apercu: string;
    svg: string;
    png: string;
};

export type CouleurCharte = {
    cle: string;
    hex: string;
    texte: 'clair' | 'sombre';
};

export type TextesCharte = {
    titre: string;
    surtitre: string;
    intro: string;
    telecharger: string;
    telecharger_detail: string;
    telecharger_format: string;
    sommaire: string;
    logo: Record<string, string>;
    symbole: Record<string, string>;
    jauge: { titre: string; texte: string };
    espace: {
        titre: string;
        intro: string;
        alt_logo: string;
        alt_symbole: string;
        taille_titre: string;
        tailles: { nom: string; valeur: string }[];
    };
    couleurs: Record<string, string>;
    typographie: {
        titre: string;
        intro: string;
        exemple: string;
        graisses: string[];
        licence: string;
    };
    regles: {
        titre: string;
        faire_titre: string;
        faire: string[];
        eviter_titre: string;
        eviter: Record<string, string>;
    };
    protection: {
        titre: string;
        mention: string;
        paragraphes: string[];
        autorise_titre: string;
        autorise: string[];
        condition: string;
        accord_titre: string;
        accord: string[];
        autres: string;
        loi: string;
        contact_titre: string;
        contact_texte: string;
    };
};

export type ContactsSite = Partial<
    Record<'email' | 'linkedin' | 'github' | 'instagram', string>
>;
