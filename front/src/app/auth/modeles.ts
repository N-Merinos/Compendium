/** Profil renvoyé par GET /api/moi. */
export interface Utilisateur {
  id: number;
  email: string;
  pseudo: string;
  nom: string | null;
  modeDaltonien: boolean;
  signatureDefaut: 'nom' | 'pseudo' | 'anonyme';
}

/** Champs modifiables par PATCH /api/moi (tous facultatifs). */
export interface CorpsPreferences {
  modeDaltonien?: boolean;
  signatureDefaut?: 'nom' | 'pseudo' | 'anonyme';
  nom?: string;
}

/** Données envoyées à POST /api/inscription. */
export interface DonneesInscription {
  email: string;
  pseudo: string;
  nom: string | null;
  motDePasse: string;
  estMajeur: boolean;
}
