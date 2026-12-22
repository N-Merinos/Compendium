import { Component, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { catchError, map, of, switchMap, tap } from 'rxjs';
import { GroupesService } from '../../groupes/groupes.service';
import { GroupeResume } from '../../groupes/modeles';
import { Note, SourceNote } from '../../notes/modeles';
import { messageErreurNote } from '../../notes/erreurs';
import { NotesService } from '../../notes/notes.service';
import { Entete } from '../../shared/entete';

const ROLES = { lecteur: 'Lecteur', membre: 'Membre', proprietaire: 'Propriétaire' } as const;

/** Fiche d'une note : lecture complète, sources, informations, suppression. */
@Component({
  selector: 'app-fiche',
  imports: [Entete, RouterLink],
  templateUrl: './fiche.html',
  styleUrl: './fiche.css',
})
export class Fiche {
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private notesService = inject(NotesService);
  private groupesService = inject(GroupesService);

  protected note = signal<Note | null>(null);
  protected groupes = signal<GroupeResume[]>([]);
  protected chargement = signal(true);
  protected erreur = signal<string | null>(null);

  protected confirmation = signal(false);
  protected suppressionEnCours = signal(false);
  protected erreurSuppression = signal<string | null>(null);

  protected groupe = computed(() => {
    const n = this.note();
    return n === null || n.groupeId === null ? null : (this.groupes().find((g) => g.id === n.groupeId) ?? null);
  });

  /** Même règle que l'API : l'auteur, ou le propriétaire du groupe où la note est partagée. */
  protected peutSupprimer = computed(() => {
    const n = this.note();
    return n !== null && (n.estMienne || this.groupe()?.role === 'proprietaire');
  });

  protected role = computed(() => {
    const n = this.note();
    if (n === null) {
      return '';
    }
    if (n.estMienne) {
      return 'Auteur';
    }
    const g = this.groupe();
    return g === null ? 'Lecteur' : ROLES[g.role];
  });

  /** Le contenu est du texte brut : les paragraphes sont séparés par une ligne vide. */
  protected paragraphes = computed(() =>
    (this.note()?.contenu ?? '')
      .split(/\n\s*\n/)
      .map((p) => p.trim())
      .filter((p) => p !== ''),
  );

  constructor() {
    this.groupesService.lister().subscribe({ next: (g) => this.groupes.set(g), error: () => this.groupes.set([]) });

    this.route.paramMap
      .pipe(
        map((p) => Number(p.get('id'))),
        tap(() => {
          this.chargement.set(true);
          this.erreur.set(null);
          this.note.set(null);
          this.confirmation.set(false);
        }),
        switchMap((id) =>
          this.notesService.lire(id).pipe(
            catchError((e) => {
              this.erreur.set(messageErreurNote(e));
              return of(null);
            }),
          ),
        ),
        takeUntilDestroyed(),
      )
      .subscribe((n) => {
        this.note.set(n);
        this.chargement.set(false);
      });
  }

  protected supprimer(): void {
    const n = this.note();
    if (n === null || this.suppressionEnCours()) {
      return;
    }
    this.suppressionEnCours.set(true);
    this.erreurSuppression.set(null);
    this.notesService.supprimer(n.id).subscribe({
      next: () => this.router.navigate(['/carnet']),
      error: (e) => {
        this.erreurSuppression.set(messageErreurNote(e));
        this.suppressionEnCours.set(false);
      },
    });
  }

  /** Éditeur, année et passage d'un ouvrage, à la suite de son titre (« , Éditeur, 2008, chapitre 3 »). */
  protected detailsOuvrage(s: SourceNote): string {
    const morceaux = [s.editeur, s.annee === null ? null : String(s.annee), s.passage].filter((m) => m !== null && m !== '');
    return morceaux.length > 0 ? ', ' + morceaux.join(', ') : '';
  }

  protected adresse(url: string | null): string {
    if (url === null) {
      return '';
    }
    try {
      const u = new URL(url);
      return (u.hostname.replace(/^www\./, '') + u.pathname).replace(/\/$/, '');
    } catch {
      return url;
    }
  }

  protected nomSource(url: string | null): string {
    if (url === null) {
      return '';
    }
    try {
      return new URL(url).hostname.replace(/^www\./, '');
    } catch {
      return url;
    }
  }

  protected date(iso: string): string {
    return new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(iso));
  }

  protected modifieeUnAutreJour(n: Note): boolean {
    return this.date(n.dateModification) !== this.date(n.dateCreation);
  }

  protected signatureCourte(n: Note): string {
    return n.signature === null ? 'Note anonyme' : `Signé ${n.signature}`;
  }

  protected signatureDetail(n: Note): string {
    if (n.modeSignature === 'anonyme' || n.signature === null) {
      return 'Anonyme';
    }
    return `${n.modeSignature === 'nom' ? 'Nom' : 'Pseudo'} : ${n.signature}`;
  }
}
