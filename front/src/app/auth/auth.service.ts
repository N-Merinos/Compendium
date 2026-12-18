import { HttpClient } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, switchMap, tap } from 'rxjs';
import { API_URL } from '../config';
import { CorpsPreferences, DonneesInscription, Utilisateur } from './modeles';

const CLE_JETON = 'jeton';

/**
 * Authentification : inscription, connexion, jeton et profil de l'utilisateur.
 * Le jeton JWT est gardé dans le navigateur (localStorage) : simple pour ce projet,
 * mais exposé à une faille XSS ; un cookie HttpOnly serait plus sûr en production.
 */
@Injectable({ providedIn: 'root' })
export class AuthService {
  private http = inject(HttpClient);
  private router = inject(Router);

  readonly jeton = signal<string | null>(this.lireJeton());
  readonly utilisateur = signal<Utilisateur | null>(null);
  readonly estConnecte = computed(() => this.jeton() !== null);

  inscription(donnees: DonneesInscription): Observable<unknown> {
    return this.http.post(`${API_URL}/inscription`, donnees);
  }

  /** Connecte l'utilisateur : récupère le jeton, puis son profil. */
  connexion(email: string, motDePasse: string): Observable<Utilisateur> {
    return this.http.post<{ token: string }>(`${API_URL}/login`, { email, password: motDePasse }).pipe(
      tap((reponse) => this.memoriser(reponse.token)),
      switchMap(() => this.chargerProfil()),
    );
  }

  chargerProfil(): Observable<Utilisateur> {
    return this.http.get<Utilisateur>(`${API_URL}/moi`).pipe(tap((u) => this.utilisateur.set(u)));
  }

  /** Modifie les préférences du compte ; la réponse est le profil à jour. */
  majPreferences(corps: CorpsPreferences): Observable<Utilisateur> {
    return this.http.patch<Utilisateur>(`${API_URL}/moi`, corps).pipe(tap((u) => this.utilisateur.set(u)));
  }

  /** Supprime définitivement le compte (le mot de passe est redemandé), puis efface la session. */
  supprimerCompte(motDePasse: string): Observable<unknown> {
    return this.http.post(`${API_URL}/moi/suppression`, { motDePasse }).pipe(tap(() => this.oublier()));
  }

  /** Efface le jeton et le profil, sans changer de page. */
  oublier(): void {
    try {
      localStorage.removeItem(CLE_JETON);
    } catch {
      // stockage indisponible : le jeton ne vit alors qu'en mémoire
    }
    this.jeton.set(null);
    this.utilisateur.set(null);
  }

  deconnexion(): void {
    this.oublier();
    this.router.navigate(['/connexion']);
  }

  private memoriser(jeton: string): void {
    try {
      localStorage.setItem(CLE_JETON, jeton);
    } catch {
      // idem
    }
    this.jeton.set(jeton);
  }

  private lireJeton(): string | null {
    try {
      return localStorage.getItem(CLE_JETON);
    } catch {
      return null;
    }
  }
}
