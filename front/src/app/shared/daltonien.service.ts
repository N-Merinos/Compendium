import { Injectable, effect, signal } from '@angular/core';

/**
 * Mode daltonien : liens plus contrastés, jamais d'information portée par la couleur seule.
 * Le choix est mémorisé dans le navigateur et appliqué à toute l'application (classe « dalto » sur <html>).
 */
@Injectable({ providedIn: 'root' })
export class DaltonienService {
  readonly actif = signal(this.lire());

  constructor() {
    effect(() => document.documentElement.classList.toggle('dalto', this.actif()));
  }

  basculer(): void {
    const nouveau = !this.actif();
    this.actif.set(nouveau);
    try {
      localStorage.setItem('dalto', nouveau ? '1' : '0');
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
