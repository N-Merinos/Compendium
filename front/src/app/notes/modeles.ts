export type TypeSource = 'web' | 'ouvrage';

/** Source citée par une note : une page web ou un ouvrage physique. */
export interface SourceNote {
  id: number;
  type: TypeSource;
  /** Toujours présente pour une source web ; facultative pour un ouvrage. */
  url: string | null;
  /** Titre de l'ouvrage (null pour une source web). */
  titre: string | null;
  auteur: string | null;
  annee: number | null;
  editeur: string | null;
  /** Page ou chapitre concerné. */
  passage: string | null;
  /** Texte court qui désigne la source (adresse, ou « Auteur, Titre (année) »). */
  libelle: string;
}

/** Source envoyée à l'API. */
export interface CorpsSource {
  type: TypeSource;
  url: string | null;
  titre: string | null;
  auteur: string | null;
  annee: number | null;
  editeur: string | null;
  passage: string | null;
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
  sources: CorpsSource[];
  tags: string[];
  modeSignature: ModeSignature;
  groupeId: number | null;
}
