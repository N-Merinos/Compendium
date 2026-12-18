import { Component, inject, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { messagesErreurGroupe } from '../../groupes/erreurs';
import { GroupesService } from '../../groupes/groupes.service';
import { GroupeResume, LIBELLES_ROLE } from '../../groupes/modeles';
import { Entete } from '../../shared/entete';

/** Liste des groupes de l'utilisateur et création d'un groupe. */
@Component({
  selector: 'app-groupes',
  imports: [Entete, RouterLink, ReactiveFormsModule],
  templateUrl: './groupes.html',
  styleUrl: './groupes.css',
})
export class Groupes {
  private service = inject(GroupesService);
  private router = inject(Router);
  private fb = inject(NonNullableFormBuilder);

  protected groupes = signal<GroupeResume[]>([]);
  protected chargement = signal(true);
  protected erreur = signal<string | null>(null);

  protected creation = signal(false);
  protected envoi = signal(false);
  protected tentative = signal(false);
  protected erreursServeur = signal<string[]>([]);
  protected libelle = LIBELLES_ROLE;

  protected formulaire = this.fb.group({
    nom: ['', [Validators.required, Validators.maxLength(100)]],
    sujet: ['', [Validators.maxLength(1000)]],
  });

  constructor() {
    this.service.lister().subscribe({
      next: (g) => {
        this.groupes.set(g);
        this.chargement.set(false);
      },
      error: (e) => {
        this.erreur.set(messagesErreurGroupe(e).join(' '));
        this.chargement.set(false);
      },
    });
  }

  protected ouvrirCreation(): void {
    this.creation.set(true);
    this.tentative.set(false);
    this.erreursServeur.set([]);
  }

  protected erreurNom(): string | null {
    const c = this.formulaire.controls.nom;
    if (!c.invalid || !(c.touched || this.tentative())) {
      return null;
    }
    return c.errors?.['maxlength'] ? 'Le nom ne doit pas dépasser 100 caractères.' : 'Le nom du groupe est obligatoire.';
  }

  protected creer(): void {
    this.tentative.set(true);
    this.formulaire.markAllAsTouched();
    const v = this.formulaire.getRawValue();
    if (this.formulaire.invalid || v.nom.trim() === '') {
      return;
    }
    this.envoi.set(true);
    this.erreursServeur.set([]);
    this.service.creer({ nom: v.nom.trim(), sujet: v.sujet.trim() === '' ? null : v.sujet.trim() }).subscribe({
      next: (g) => this.router.navigate(['/groupes', g.id]),
      error: (e) => {
        this.erreursServeur.set(messagesErreurGroupe(e));
        this.envoi.set(false);
      },
    });
  }
}
