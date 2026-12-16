import { HttpErrorResponse } from '@angular/common/http';

/** Message lisible pour une erreur rencontrée en lisant ou en supprimant une note. */
export function messageErreurNote(e: unknown): string {
  if (!(e instanceof HttpErrorResponse)) {
    return 'Une erreur inattendue est survenue.';
  }
  switch (e.status) {
    case 0:
      return "Le serveur est injoignable. Vérifiez que l'API est démarrée.";
    case 403:
      return "Vous n'avez pas le droit d'effectuer cette action sur cette note.";
    case 404:
      return "Cette note n'existe pas ou a été supprimée.";
    default:
      return `Une erreur est survenue (code ${e.status}).`;
  }
}
