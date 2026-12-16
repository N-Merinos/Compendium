export interface GroupeResume {
  id: number;
  nom: string;
  sujet: string | null;
  role: 'lecteur' | 'membre' | 'proprietaire';
  nbMembres: number;
}
