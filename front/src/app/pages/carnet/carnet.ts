import { Component, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed, toObservable } from '@angular/core/rxjs-interop';
import { RouterLink } from '@angular/router';
import { catchError, debounceTime, distinctUntilChanged, of, switchMap, tap } from 'rxjs';
import { GroupeResume } from '../../groupes/modeles';
import { GroupesService } from '../../groupes/groupes.service';
import { CriteresRecherche, Note, TagCompte } from '../../notes/modeles';
import { NotesService } from '../../notes/notes.service';
import { Entete } from '../../shared/entete';

/** Carnet : les notes de l'utilisateur, avec recherche et filtres par tag et par groupe. */
@Component({
  selector: 'app-carnet',
  imports: [Entete, RouterLink],
  templateUrl: './carnet.html',
  styleUrl: './carnet.css',
})
export class Carnet {
  private notesService = inject(NotesService);
  private groupesService = inject(GroupesService);

  // Filtres choisis par l'utilisateur
  protected q = signal('');
  protected tag = signal<string | null>(null);
  protected groupe = signal('');

  // Données reçues de l'API
  protected notes = signal<Note[]>([]);
  protected tags = signal<TagCompte[]>([]);
  protected groupes = signal<GroupeResume[]>([]);

  protected chargement = signal(true);
  protected erreur = signal<string | null>(null);

  protected filtreActif = computed(() => this.q().trim() !== '' || this.tag() !== null || this.groupe() !== '');
  private nomsGroupes = computed(() => new Map(this.groupes().map((g) => [g.id, g.nom])));

  private criteres = computed<CriteresRecherche>(() => ({
    q: this.q().trim(),
    tag: this.tag(),
    groupe: this.groupe(),
  }));

  constructor() {
    this.notesService.tags().subscribe({ next: (t) => this.tags.set(t), error: () => this.tags.set([]) });
    this.groupesService.lister().subscribe({ next: (g) => this.groupes.set(g), error: () => this.groupes.set([]) });

    // Chaque changement de filtre relance la recherche, après une courte pause de saisie.
    toObservable(this.criteres)
      .pipe(
        debounceTime(250),
        distinctUntilChanged((a, b) => a.q === b.q && a.tag === b.tag && a.groupe === b.groupe),
        tap(() => this.chargement.set(true)),
        switchMap((c) =>
          this.notesService.lister(c).pipe(
            catchError(() => {
              this.erreur.set('Impossible de charger vos notes. Vérifiez que l\'API est démarrée.');
              return of(null);
            }),
          ),
        ),
        takeUntilDestroyed(),
      )
      .subscribe((notes) => {
        if (notes !== null) {
          this.erreur.set(null);
          this.notes.set(notes);
        }
        this.chargement.set(false);
      });
  }

  protected valeur(evenement: Event): string {
    return (evenement.target as HTMLInputElement | HTMLSelectElement).value;
  }

  /** Cliquer sur le tag déjà choisi retire le filtre. */
  protected choisirTag(libelle: string): void {
    this.tag.set(this.tag() === libelle ? null : libelle);
  }

  protected reinitialiser(): void {
    this.q.set('');
    this.tag.set(null);
    this.groupe.set('');
  }

  protected extrait(note: Note): string {
    const texte = note.contenu.replace(/\s+/g, ' ').trim();
    return texte.length > 180 ? texte.slice(0, 180).trimEnd() + '…' : texte;
  }

  protected source(note: Note): string {
    const premiere = note.sources[0];
    if (!premiere) {
      return 'aucune';
    }
    let nom: string;
    if (premiere.type === 'ouvrage' || premiere.url === null) {
      nom = `${premiere.auteur ?? ''}, ${premiere.titre ?? ''}`.replace(/^, |, $/g, '');
    } else {
      try {
        nom = new URL(premiere.url).hostname.replace(/^www\./, '');
      } catch {
        nom = premiere.url;
      }
    }
    return note.sources.length > 1 ? `${nom} (+${note.sources.length - 1})` : nom;
  }

  protected lieu(note: Note): string {
    if (note.groupeId === null) {
      return 'Note privée';
    }
    return `Groupe : ${this.nomsGroupes().get(note.groupeId) ?? 'inconnu'}`;
  }

  protected signature(note: Note): string {
    return note.signature === null ? 'Signature : anonyme' : `Signé : ${note.signature}`;
  }

  protected date(note: Note): string {
    return new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }).format(
      new Date(note.dateModification),
    );
  }
}
