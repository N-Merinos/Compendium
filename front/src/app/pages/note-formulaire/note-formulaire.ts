import { Component, ElementRef, computed, inject, signal } from '@angular/core';
import { AbstractControl, NonNullableFormBuilder, ReactiveFormsModule, ValidationErrors, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService } from '../../auth/auth.service';
import { GroupesService } from '../../groupes/groupes.service';
import { GroupeResume } from '../../groupes/modeles';
import { messagesErreurNote } from '../../notes/erreurs';
import { CorpsNote, ModeSignature } from '../../notes/modeles';
import { NotesService } from '../../notes/notes.service';
import { Entete } from '../../shared/entete';

const MAX_SOURCES = 20;
const MAX_TAGS = 30;

/** Refuse une valeur vide ou faite uniquement d'espaces. */
function pasVide(c: AbstractControl): ValidationErrors | null {
  return typeof c.value === 'string' && c.value.trim() === '' ? { vide: true } : null;
}

/** N'accepte que des adresses http ou https (comme l'API). */
function adresseWeb(c: AbstractControl): ValidationErrors | null {
  const v = typeof c.value === 'string' ? c.value.trim() : '';
  if (v === '') {
    return null;
  }
  try {
    const u = new URL(v);
    return u.protocol === 'http:' || u.protocol === 'https:' ? null : { adresse: true };
  } catch {
    return { adresse: true };
  }
}

/** Création et modification d'une note (même écran, deux adresses). */
@Component({
  selector: 'app-note-formulaire',
  imports: [Entete, ReactiveFormsModule, RouterLink],
  templateUrl: './note-formulaire.html',
  styleUrl: './note-formulaire.css',
})
export class NoteFormulaire {
  private fb = inject(NonNullableFormBuilder);
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private hote = inject<ElementRef<HTMLElement>>(ElementRef);
  private notesService = inject(NotesService);
  private groupesService = inject(GroupesService);
  protected auth = inject(AuthService);

  /** Identifiant de la note modifiée ; null quand on en crée une. */
  protected idNote = signal<number | null>(null);
  protected groupes = signal<GroupeResume[]>([]);

  protected chargement = signal(false);
  protected erreurChargement = signal<string | null>(null);
  protected envoi = signal(false);
  protected erreursServeur = signal<string[]>([]);
  protected tentative = signal(false);

  // Champs gérés par des signaux (boutons radio, liste de groupes, tags).
  protected signature = signal<ModeSignature>('pseudo');
  protected groupe = signal('');
  protected tags = signal<string[]>([]);
  protected erreurTag = signal<string | null>(null);

  protected formulaire = this.fb.group({
    titre: ['', [pasVide, Validators.maxLength(255)]],
    contenu: ['', [pasVide]],
    sources: this.fb.array([this.fb.control('', [pasVide, adresseWeb])]),
  });
  protected saisieTag = this.fb.control('');

  protected aUnNom = computed(() => (this.auth.utilisateur()?.nom ?? '').trim() !== '');

  /** Les groupes où l'on peut écrire : un lecteur ne peut pas y ajouter de note. */
  protected groupesProposes = computed(() =>
    this.groupes().filter((g) => g.role !== 'lecteur' || String(g.id) === this.groupe()),
  );

  protected get sources() {
    return this.formulaire.controls.sources;
  }

  constructor() {
    this.groupesService.lister().subscribe({ next: (g) => this.groupes.set(g), error: () => this.groupes.set([]) });

    const id = this.route.snapshot.paramMap.get('id');
    if (id !== null) {
      this.idNote.set(Number(id));
      this.charger(Number(id));
    } else {
      // Nouvelle note : la signature proposée est celle choisie dans les préférences.
      this.signature.set(this.auth.utilisateur()?.signatureDefaut ?? 'pseudo');
    }
  }

  private charger(id: number): void {
    this.chargement.set(true);
    this.notesService.lire(id).subscribe({
      next: (n) => {
        if (!n.estMienne) {
          this.erreurChargement.set("Seul l'auteur d'une note peut la modifier.");
        } else {
          this.formulaire.patchValue({ titre: n.titre, contenu: n.contenu });
          this.sources.clear();
          for (const s of n.sources.length > 0 ? n.sources : [{ url: '' }]) {
            this.sources.push(this.fb.control(s.url, [pasVide, adresseWeb]));
          }
          this.tags.set(n.tags);
          this.groupe.set(n.groupeId === null ? '' : String(n.groupeId));
          this.signature.set(n.modeSignature);
        }
        this.chargement.set(false);
      },
      error: (e) => {
        this.erreurChargement.set(messagesErreurNote(e).join(' '));
        this.chargement.set(false);
      },
    });
  }

  // ---- Affichage des erreurs de champ ----

  protected afficher(c: AbstractControl): boolean {
    return c.invalid && (c.touched || this.tentative());
  }

  protected messageTitre(): string {
    const e = this.formulaire.controls.titre.errors;
    if (e?.['maxlength']) {
      return 'Le titre ne doit pas dépasser 255 caractères.';
    }
    return 'Le titre est obligatoire.';
  }

  protected messageSource(c: AbstractControl): string {
    return c.errors?.['adresse']
      ? "Cette adresse n'est pas valide : elle doit commencer par http:// ou https://."
      : "Indiquez l'adresse de la source.";
  }

  // ---- Sources ----

  protected ajouterSource(): void {
    if (this.sources.length < MAX_SOURCES) {
      this.sources.push(this.fb.control('', [pasVide, adresseWeb]));
    }
  }

  protected retirerSource(i: number): void {
    if (this.sources.length > 1) {
      this.sources.removeAt(i);
    }
  }

  // ---- Tags ----

  protected ajouterTags(): void {
    const saisis = this.saisieTag.value
      .split(',')
      .map((t) => t.trim().toLowerCase())
      .filter((t) => t !== '');
    if (saisis.length === 0) {
      return;
    }
    const liste = [...this.tags()];
    this.erreurTag.set(null);
    for (const t of saisis) {
      if (t.length > 100) {
        this.erreurTag.set('Un tag ne doit pas dépasser 100 caractères.');
        continue;
      }
      if (liste.includes(t)) {
        continue;
      }
      if (liste.length >= MAX_TAGS) {
        this.erreurTag.set(`Vous ne pouvez pas mettre plus de ${MAX_TAGS} tags sur une note.`);
        break;
      }
      liste.push(t);
    }
    this.tags.set(liste);
    this.saisieTag.setValue('');
  }

  protected toucheTag(e: KeyboardEvent): void {
    if (e.key === 'Enter' || e.key === ',') {
      e.preventDefault();
      this.ajouterTags();
    }
  }

  protected retirerTag(tag: string): void {
    this.tags.set(this.tags().filter((t) => t !== tag));
  }

  protected valeur(e: Event): string {
    return (e.target as HTMLSelectElement).value;
  }

  // ---- Envoi ----

  protected enregistrer(): void {
    this.tentative.set(true);
    this.ajouterTags();
    this.formulaire.markAllAsTouched();
    if (this.formulaire.invalid) {
      // Place le curseur sur le premier champ à corriger.
      setTimeout(() => this.hote.nativeElement.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus());
      return;
    }

    const v = this.formulaire.getRawValue();
    const corps: CorpsNote = {
      titre: v.titre.trim(),
      contenu: v.contenu.trim(),
      sources: v.sources.map((s) => s.trim()),
      tags: this.tags(),
      modeSignature: this.signature(),
      groupeId: this.groupe() === '' ? null : Number(this.groupe()),
    };

    this.envoi.set(true);
    this.erreursServeur.set([]);
    const id = this.idNote();
    const requete = id === null ? this.notesService.creer(corps) : this.notesService.modifier(id, corps);
    requete.subscribe({
      next: (note) => this.router.navigate(['/notes', note.id]),
      error: (e) => {
        this.erreursServeur.set(messagesErreurNote(e));
        this.envoi.set(false);
      },
    });
  }
}
