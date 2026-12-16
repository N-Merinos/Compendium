import { Component, inject, signal } from '@angular/core';
import { FormGroup, NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../../auth/auth.service';
import { messageErreur } from '../../auth/erreurs';
import { BoutonDaltonien } from '../../shared/bouton-daltonien';

type Mode = 'inscription' | 'connexion';

/** Page d'accueil : création de compte et connexion. */
@Component({
  selector: 'app-connexion',
  imports: [ReactiveFormsModule, BoutonDaltonien],
  templateUrl: './connexion.html',
  styleUrl: './connexion.css',
})
export class Connexion {
  private fb = inject(NonNullableFormBuilder);
  private auth = inject(AuthService);
  private router = inject(Router);

  protected mode = signal<Mode>('inscription');
  protected erreur = signal<string | null>(null);
  protected enCours = signal(false);
  protected tentative = signal(false);

  protected formInscription = this.fb.group({
    email: ['', [Validators.required, Validators.email]],
    pseudo: ['', [Validators.required, Validators.minLength(3), Validators.maxLength(50)]],
    nom: [''],
    motDePasse: ['', [Validators.required, Validators.minLength(12)]],
    estMajeur: [false, [Validators.requiredTrue]],
  });

  protected formConnexion = this.fb.group({
    email: ['', [Validators.required, Validators.email]],
    motDePasse: ['', [Validators.required]],
  });

  protected changerMode(mode: Mode): void {
    this.mode.set(mode);
    this.erreur.set(null);
    this.tentative.set(false);
  }

  /** Un champ est signalé en erreur une fois touché, ou après une tentative d'envoi. */
  protected invalide(formulaire: FormGroup, nom: string): boolean {
    const champ = formulaire.get(nom);
    return !!champ && champ.invalid && (champ.touched || this.tentative());
  }

  protected inscrire(): void {
    this.tentative.set(true);
    if (this.formInscription.invalid) {
      return;
    }
    const v = this.formInscription.getRawValue();
    this.enCours.set(true);
    this.erreur.set(null);

    this.auth
      .inscription({
        email: v.email.trim(),
        pseudo: v.pseudo.trim(),
        nom: v.nom.trim() === '' ? null : v.nom.trim(),
        motDePasse: v.motDePasse,
        estMajeur: v.estMajeur,
      })
      .subscribe({
        // Compte créé : on connecte directement l'utilisateur.
        next: () => this.connecter(v.email.trim(), v.motDePasse, 'inscription'),
        error: (e) => this.echec(e, 'inscription'),
      });
  }

  protected seConnecter(): void {
    this.tentative.set(true);
    if (this.formConnexion.invalid) {
      return;
    }
    const v = this.formConnexion.getRawValue();
    this.enCours.set(true);
    this.erreur.set(null);
    this.connecter(v.email.trim(), v.motDePasse, 'connexion');
  }

  private connecter(email: string, motDePasse: string, contexte: Mode): void {
    this.auth.connexion(email, motDePasse).subscribe({
      next: () => this.router.navigate(['/carnet']),
      error: (e) => this.echec(e, contexte),
    });
  }

  private echec(e: unknown, contexte: Mode): void {
    this.enCours.set(false);
    this.erreur.set(messageErreur(e, contexte));
  }
}
