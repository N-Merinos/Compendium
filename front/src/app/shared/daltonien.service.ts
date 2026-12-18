import { Injectable, effect, inject, signal } from '@angular/core';
import { AuthService } from '../auth/auth.service';

/**
 * Mode daltonien : liens plus contrastés, jamais d'information portée par la couleur seule.
 * Le choix est enregistré dans le compte (il suit l'utilisateur d'un appareil à l'autre) et mémorisé
 * dans le navigateur pour s'appliquer dès l'écran de connexion. Il est appliqué à toute l'application
 * par une classe « dalto » sur <html>.
 */
@Injectable({ providedIn: 'root' })
export class DaltonienService {
  private auth = inject(AuthService);

  readonly actif = signal(this.lire());

  constructor() {
    effect(() => document.documentElement.classList.toggle('dalto', this.actif()));

    // Quand le profil arrive (connexion, rechargement), le réglage du compte l'emporte.
    effect(() => {
      const profil = this.auth.utilisateur();
      if (profil) {
        this.actif.set(profil.modeDaltonien);
        this.memoriser(profil.modeDaltonien);
      }
    });
  }

  basculer(): void {
    const nouveau = !this.actif();
    this.actif.set(nouveau);
    this.memoriser(nouveau);
    if (this.auth.utilisateur()) {
      // En cas d'échec réseau, le réglage reste appliqué sur cet appareil.
      this.auth.majPreferences({ modeDaltonien: nouveau }).subscribe({ error: () => undefined });
    }
  }

  private memoriser(actif: boolean): void {
    try {
      localStorage.setItem('dalto', actif ? '1' : '0');
    } catch {
      // stockage indisponible : le choix ne dure que pour cette visite
    }
  }

  private lire(): boolean {
    try {
      return localStorage.getItem('dalto') === '1';
    } catch {
      return false;
    }
  }
}
