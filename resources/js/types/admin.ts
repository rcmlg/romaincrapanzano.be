import type { PhotoAdmin } from '@/components/admin/GestionPhotos.vue';
import type { Langue, Traduit } from '@/composables/useAdmin';
import type { Categorie, Etat } from '@/types/site';

export type ProjetResume = {
    id: number;
    nom: string;
    categorie: Categorie;
    secteur: string;
    avancement: number;
    etat: Etat;
    statut: string;
    modifie_le: string;
    langues_incompletes: string[];
    a_confirmer: boolean;
};

export type ProjetFormulaire = {
    id: number;
    nom: string;
    client: string | null;
    categorie: Categorie;
    secteur: string;
    avancement: number;
    etat: Etat;
    technologies: string[];
    annee_debut: number | null;
    annee_fin: number | null;
    lien: string | null;
    mis_en_avant: boolean;
    ordre: number;
    notes_internes: string | null;
    statut: string;
    publie_le: string | null;
    langues_incompletes: string[];
    url_publique: string | null;
    accroche: Traduit;
    description: Traduit;
    role: Traduit;
    slug: Traduit;
    photos: PhotoAdmin[];
    images_partage: {
        og: Record<Langue, string>;
        story: Record<Langue, string>;
    } | null;
};
