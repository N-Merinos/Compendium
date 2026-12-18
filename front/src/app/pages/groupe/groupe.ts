import { Component, computed, inject, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService } from '../../auth/auth.service';
import { messagesErreurGroupe } from '../../groupes/erreurs';
import { GroupesService } from '../../groupes/groupes.service';
import { GroupeDetail, LIBELLES_ROLE, MembreGroupe } from '../../groupes/modeles';
import { Note } from '../../notes/modeles';
import { Entete } from '../../shared/entete';

/** Un groupe : ses notes, ses membres et leurs rôles, et les actions permises selon le rôle de l'utilisateur. */
@Component({
  selector: 'app-groupe',
  imports: [Entete, RouterLink, ReactiveFormsModule],
  templateUrl: './groupe.html',
  styleUrl: './groupe.css',
})
export class Groupe {
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private service = inject(GroupesService);
  private fb = inject(NonNullableFormBuilder);
  protected auth = inject(AuthService);
  protected libelle = LIBELLES_ROLE;

  private id = Number(this.route.snapshot.paramMap.get('id'));

  protected groupe = signal<GroupeDetail | null>(null);
  protected notes = signal<Note[]>([]);
  protected chargement = signal(true);
  protected erreur = signal<string | null>(null);

  // Retours d'action
  protected info = signal<string | null>(null);
  protected erreursAction = signal<string[]>([]);
  protected enCours = signal(false);

  protected estProprietaire = computed(() => this.groupe()?.role === 'proprietaire');
  protected moi = computed(() => this.auth.utilisateur()?.id ?? -1);

  // Invitation
  protected invitationOuverte = signal(false);
  protected roleInvite = signal<'membre' | 'lecteur'>('membre');
  protected tentativeInvitation = signal(false);
  protected pseudo = this.fb.control('', [Validators.required]);

  // Confirmations
  protected confirmationQuitter = signal(false);
  protected confirmationSuppression = signal(false);

  // Exclusion
  protected cible = signal<MembreGroupe | null>(null);
  protected notesMembre = signal<Note[]>([]);
  protected chargementPreuves = signal(false);
  protected preuves = signal<number[]>([]);
  protected tentativeExclusion = signal(false);
  protected motif = this.fb.control('', [Validators.required, Validators.minLength(10), Validators.maxLength(1000)]);

  constructor() {
    this.charger(true);
  }

  private charger(premiere: boolean): void {
    this.service.detail(this.id).subscribe({
      next: (g) => {
        this.groupe.set(g);
        this.chargement.set(false);
      },
      error: (e) => {
        if (premiere) {
          this.erreur.set(messagesErreurGroupe(e).join(' '));
        } else {
          this.erreursAction.set(messagesErreurGroupe(e));
        }
        this.chargement.set(false);
      },
    });
    this.service.notes(this.id).subscribe({ next: (n) => this.notes.set(n), error: () => this.notes.set([]) });
  }

  private debut(): void {
    this.info.set(null);
    this.erreursAction.set([]);
  }

  private echec = (e: unknown): void => {
    this.erreursAction.set(messagesErreurGroupe(e));
    this.enCours.set(false);
  };

  protected valeur(e: Event): string {
    return (e.target as HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement).value;
  }

  // ---- Invitation ----

  protected inviter(): void {
    this.debut();
    this.tentativeInvitation.set(true);
    const pseudo = this.pseudo.value.trim();
    if (pseudo === '') {
      return;
    }
    this.enCours.set(true);
    this.service.inviter(this.id, pseudo, this.roleInvite()).subscribe({
      next: () => {
        this.info.set(`${pseudo} a été ajouté au groupe (${this.libelle[this.roleInvite()].toLowerCase()}).`);
        this.pseudo.setValue('');
        this.tentativeInvitation.set(false);
        this.invitationOuverte.set(false);
        this.enCours.set(false);
        this.charger(false);
      },
      error: this.echec,
    });
  }

  // ---- Rôles ----

  protected changerRole(m: MembreGroupe, evenement: Event): void {
    this.debut();
    const choix = this.valeur(evenement) as 'membre' | 'lecteur';
    this.service.changerRole(this.id, m.id, choix).subscribe({
      next: () => {
        this.info.set(`${m.pseudo} est maintenant ${this.libelle[choix].toLowerCase()}.`);
        this.charger(false);
      },
      error: (e) => {
        (evenement.target as HTMLSelectElement).value = m.role;
        this.echec(e);
      },
    });
  }

  // ---- Exclusion ----

  protected ouvrirExclusion(m: MembreGroupe): void {
    this.debut();
    this.cible.set(m);
    this.motif.setValue('');
    this.preuves.set([]);
    this.tentativeExclusion.set(false);
    this.notesMembre.set([]);
    this.chargementPreuves.set(true);
    this.service.notesDuMembre(this.id, m.id).subscribe({
      next: (n) => {
        this.notesMembre.set(n);
        this.chargementPreuves.set(false);
      },
      error: (e) => {
        this.chargementPreuves.set(false);
        this.echec(e);
      },
    });
  }

  protected basculerPreuve(idNote: number, coche: boolean): void {
    const actuelles = this.preuves().filter((i) => i !== idNote);
    this.preuves.set(coche ? [...actuelles, idNote] : actuelles);
  }

  protected erreurMotif(): string | null {
    const c = this.motif;
    if (!(this.tentativeExclusion() || c.touched) || c.valid) {
      return null;
    }
    if (c.errors?.['maxlength']) {
      return 'Le motif ne doit pas dépasser 1000 caractères.';
    }
    return c.errors?.['required'] ? "Le motif de l'exclusion est obligatoire." : 'Le motif doit faire au moins 10 caractères.';
  }

  protected exclure(): void {
    const m = this.cible();
    this.debut();
    this.tentativeExclusion.set(true);
    this.motif.markAsTouched();
    if (m === null || this.motif.invalid || this.motif.value.trim().length < 10) {
      return;
    }
    this.enCours.set(true);
    this.service.exclure(this.id, m.id, { motif: this.motif.value.trim(), notesIds: this.preuves() }).subscribe({
      next: () => {
        this.info.set(`${m.pseudo} a été exclu. Le motif et les preuves sont conservés dans le journal d'activité.`);
        this.cible.set(null);
        this.enCours.set(false);
        this.charger(false);
      },
      error: this.echec,
    });
  }

  // ---- Quitter, supprimer ----

  protected quitter(): void {
    this.debut();
    this.enCours.set(true);
    this.service.quitter(this.id, this.moi()).subscribe({
      next: () => this.router.navigate(['/groupes']),
      error: this.echec,
    });
  }

  protected supprimer(): void {
    this.debut();
    this.enCours.set(true);
    this.service.supprimer(this.id).subscribe({
      next: () => this.router.navigate(['/groupes']),
      error: this.echec,
    });
  }

  // ---- Affichage ----

  protected signature(n: Note): string {
    return n.signature === null ? 'Signature : anonyme' : `Signé : ${n.signature}`;
  }

  protected date(iso: string): string {
    return new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(iso));
  }
}
