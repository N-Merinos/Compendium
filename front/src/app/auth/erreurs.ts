import { HttpErrorResponse } from '@angular/common/http';

interface ReponseErreur {
  erreur?: string;
  violations?: { title: string }[];
}

/** Transforme une erreur de l'API en message lisible par l'utilisateur. */
export function messageErreur(e: unknown, contexte: 'connexion' | 'inscription'): string {
  if (!(e instanceof HttpErrorResponse)) {
    return 'Une erreur inattendue est survenue.';
  }
  if (e.status === 0) {
    return "Le serveur est injoignable. Vérifiez que l'API est démarrée.";
  }
  const corps = (e.error ?? {}) as ReponseErreur;
  if (e.status === 401 && contexte === 'connexion') {
    return 'Adresse e-mail ou mot de passe incorrect.';
  }
  if (e.status === 409 && corps.erreur) {
    return corps.erreur;
  }
  if (e.status === 422 && Array.isArray(corps.violations) && corps.violations.length > 0) {
    return corps.violations.map((v) => v.title).join(' ');
  }
  return `Une erreur est survenue (code ${e.status}).`;
}
