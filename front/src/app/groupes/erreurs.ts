import { HttpErrorResponse } from '@angular/common/http';

interface CorpsErreur {
  erreur?: string;
  violations?: { title: string }[];
}

/** Messages lisibles pour une erreur renvoyée par l'API sur les groupes (un message par problème). */
export function messagesErreurGroupe(e: unknown): string[] {
  if (!(e instanceof HttpErrorResponse)) {
    return ['Une erreur inattendue est survenue.'];
  }
  const corps = (e.error ?? {}) as CorpsErreur;
  switch (e.status) {
    case 0:
      return ["Le serveur est injoignable. Vérifiez que l'API est démarrée."];
    case 403:
      return [corps.erreur ?? "Vous n'avez pas le droit d'effectuer cette action dans ce groupe."];
    case 404:
      return [corps.erreur ?? "Ce groupe n'existe pas ou vous n'en faites pas partie."];
    case 409:
      return [corps.erreur ?? 'Cette action est en conflit avec l\'état actuel du groupe.'];
    case 422: {
      const messages = Array.isArray(corps.violations) ? corps.violations.map((v) => v.title) : [];
      if (corps.erreur) {
        messages.push(corps.erreur);
      }
      return messages.length > 0 ? [...new Set(messages)] : ['Certaines informations sont invalides.'];
    }
    default:
      return [`Une erreur est survenue (code ${e.status}).`];
  }
}
