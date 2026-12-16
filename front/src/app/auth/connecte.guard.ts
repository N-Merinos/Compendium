import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { catchError, map, of } from 'rxjs';
import { AuthService } from './auth.service';

/** Réserve une page aux utilisateurs connectés ; recharge le profil après un rafraîchissement de la page. */
export const connecteGuard: CanActivateFn = () => {
  const auth = inject(AuthService);
  const router = inject(Router);

  if (!auth.estConnecte()) {
    return router.parseUrl('/connexion');
  }
  if (auth.utilisateur()) {
    return true;
  }
  return auth.chargerProfil().pipe(
    map(() => true),
    catchError(() => {
      auth.oublier();
      return of(router.parseUrl('/connexion'));
    }),
  );
};
