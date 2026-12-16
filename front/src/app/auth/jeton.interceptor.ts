import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';
import { API_URL } from '../config';
import { AuthService } from './auth.service';

/**
 * Ajoute le jeton à chaque requête vers l'API ; si l'API répond 401 (jeton expiré ou invalide),
 * l'utilisateur est déconnecté et renvoyé vers la page de connexion.
 */
export const jetonInterceptor: HttpInterceptorFn = (requete, suite) => {
  const auth = inject(AuthService);
  const router = inject(Router);
  const jeton = auth.jeton();

  const avecJeton =
    jeton && requete.url.startsWith(API_URL)
      ? requete.clone({ setHeaders: { Authorization: `Bearer ${jeton}` } })
      : requete;

  return suite(avecJeton).pipe(
    catchError((erreur: HttpErrorResponse) => {
      if (erreur.status === 401 && !requete.url.endsWith('/login')) {
        auth.oublier();
        router.navigate(['/connexion']);
      }
      return throwError(() => erreur);
    }),
  );
};
