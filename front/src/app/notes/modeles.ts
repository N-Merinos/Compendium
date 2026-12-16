export interface SourceNote {
  id: number;
  url: string;
  titrePage: string | null;
}

/** Note renvoyée par l'API. */
export interface Note {
  id: number;
  titre: string;
  contenu: string;
  dateCreation: string;
  dateModification: string;
  modeSignature: 'nom' | 'pseudo' | 'anonyme';
  /** Nom affiché de l'auteur ; null si la note est anonyme. */
  signature: string | null;
  estMienne: boolean;
  groupeId: number | null;
  sources: SourceNote[];
  tags: string[];
}

/** Un mot-clé de l'utilisateur et le nombre de notes qui le portent. */
export interface TagCompte {
  libelle: string;
  nbNotes: number;
}

/** Filtres de la recherche dans le carnet. */
export interface CriteresRecherche {
  q: string;
  tag: string | null;
  /** '' = toutes les notes, 'prive' = notes personnelles, ou l'identifiant d'un groupe. */
  groupe: string;
}

export type ModeSignature = 'nom' | 'pseudo' | 'anonyme';

/** Contenu envoyé à l'API pour créer ou modifier une note. */
export interface CorpsNote {
  titre: string;
  contenu: string;
  sources: string[];
  tags: string[];
  modeSignature: ModeSignature;
  groupeId: number | null;
}
