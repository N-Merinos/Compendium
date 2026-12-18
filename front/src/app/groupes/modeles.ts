export type RoleGroupe = 'lecteur' | 'membre' | 'proprietaire';

export interface GroupeResume {
  id: number;
  nom: string;
  sujet: string | null;
  /** Rôle de l'utilisateur connecté dans ce groupe. */
  role: RoleGroupe;
  nbMembres: number;
}

export interface MembreGroupe {
  id: number;
  pseudo: string;
  role: RoleGroupe;
  dateAdhesion: string;
}

export interface GroupeDetail extends GroupeResume {
  membres: MembreGroupe[];
}

export interface CorpsGroupe {
  nom: string;
  sujet: string | null;
}

export interface CorpsExclusion {
  motif: string;
  notesIds: number[];
}

export const LIBELLES_ROLE: Record<RoleGroupe, string> = {
  lecteur: 'Lecteur',
  membre: 'Membre',
  proprietaire: 'Propriétaire',
};
