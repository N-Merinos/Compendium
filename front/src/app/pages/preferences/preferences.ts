import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, signal } from '@angular/core';
import { FormControl, NonNullableFormBuilder, ReactiveFormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService } from '../../auth/auth.service';
import { ModeSignature } from '../../notes/modeles';
import { DaltonienService } from '../../shared/daltonien.service';
import { Entete } from '../../shared/entete';

/** Préférences du compte : affichage, signature par défaut, suppression du compte. */
@Component({
  selector: 'app-preferences',
  imports: [ReactiveFormsModule, RouterLink, Entete],
  templateUrl: './preferences.html',
  styleUrl: './preferences.css',
})
export class Preferences {
  protected auth = inject(AuthService);
  protected dalto = inject(DaltonienService);
  private router = inject(Router);
  private fb = inject(NonNullableFormBuilder);

  // ---- Profil et signature ----
  protected nom = this.fb.control('');
  protected signature = signal<ModeSignature>(this.auth.utilisateur()?.signatureDefaut ?? 'pseudo');
  protected enregistrement = signal(false);
  protected messageProfil = signal<string | null>(null);
  protected erreurProfil = signal<string | null>(null);

  /** Le choix « nom » n'est possible que si un nom est saisi (le serveur le vérifie aussi). */
  protected nomSaisi = signal((this.auth.utilisateur()?.nom ?? '').trim() !== '');

  // ---- Suppression du compte ----
  protected suppressionOuverte = signal(false);
  protected motDePasse: FormControl<string> = this.fb.control('');
  protected suppressionEnCours = signal(false);
  protected erreurSuppression = signal<string | null>(null);
  protected tentative = signal(false);
  protected motDePasseVide = computed(() => this.tentative() && this.motDePasse.value.trim() === '');

  constructor() {
    this.nom.setValue(this.auth.utilisateur()?.nom ?? '');
    this.nom.valueChanges.subscribe((v) => {
      const present = v.trim() !== '';
      this.nomSaisi.set(present);
      if (!present && this.signature() === 'nom') {
        this.signature.set('pseudo');
      }
    });
  }

  protected choisirSignature(mode: ModeSignature): void {
    this.signature.set(mode);
  }

  protected enregistrerProfil(): void {
    this.messageProfil.set(null);
    this.erreurProfil.set(null);
    this.enregistrement.set(true);
    this.auth.majPreferences({ nom: this.nom.value.trim(), signatureDefaut: this.signature() }).subscribe({
      next: () => {
        this.enregistrement.set(false);
        this.messageProfil.set('Préférences enregistrées.');
      },
      error: (e: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurProfil.set(this.messageServeur(e, "L'enregistrement a échoué. Réessayez dans un instant."));
      },
    });
  }

  protected ouvrirSuppression(): void {
    this.suppressionOuverte.set(true);
    this.erreurSuppression.set(null);
    this.tentative.set(false);
    this.motDePasse.setValue('');
  }

  protected annulerSuppression(): void {
    this.suppressionOuverte.set(false);
    this.erreurSuppression.set(null);
  }

  protected supprimer(): void {
    this.tentative.set(true);
    this.erreurSuppression.set(null);
    if (this.motDePasse.value.trim() === '') {
      return;
    }
    this.suppressionEnCours.set(true);
    this.auth.supprimerCompte(this.motDePasse.value).subscribe({
      next: () => {
        this.suppressionEnCours.set(false);
        this.router.navigate(['/connexion']);
      },
      error: (e: HttpErrorResponse) => {
        this.suppressionEnCours.set(false);
        this.erreurSuppression.set(this.messageServeur(e, 'La suppression a échoué. Réessayez dans un instant.'));
      },
    });
  }

  private messageServeur(e: HttpErrorResponse, parDefaut: string): string {
    if (e.status === 0) {
      return 'Le serveur est injoignable. Vérifiez que l\'API est démarrée.';
    }
    const corps = e.error as { erreur?: string; detail?: string } | null;
    return corps?.erreur ?? corps?.detail ?? parDefaut;
  }
}
