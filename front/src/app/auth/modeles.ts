/** Profil renvoyé par GET /api/moi. */
export interface Utilisateur {
  id: number;
  email: string;
  pseudo: string;
  nom: string | null;
  modeDaltonien: boolean;
}

/** Données envoyées à POST /api/inscription. */
export interface DonneesInscription {
  email: string;
  pseudo: string;
  nom: string | null;
  motDePasse: string;
  estMajeur: boolean;
}
