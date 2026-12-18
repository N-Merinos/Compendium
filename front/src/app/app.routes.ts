import { Routes } from '@angular/router';
import { connecteGuard } from './auth/connecte.guard';
import { Carnet } from './pages/carnet/carnet';
import { Connexion } from './pages/connexion/connexion';
import { Fiche } from './pages/fiche/fiche';
import { Groupe } from './pages/groupe/groupe';
import { Groupes } from './pages/groupes/groupes';
import { NoteFormulaire } from './pages/note-formulaire/note-formulaire';
import { Preferences } from './pages/preferences/preferences';

export const routes: Routes = [
  { path: '', pathMatch: 'full', redirectTo: 'carnet' },
  { path: 'connexion', component: Connexion, title: 'Compendium — Connexion' },
  { path: 'carnet', component: Carnet, canActivate: [connecteGuard], title: 'Compendium — Carnet' },
  // « nouvelle » doit rester avant « :id », sinon il serait pris pour un identifiant.
  { path: 'notes/nouvelle', component: NoteFormulaire, canActivate: [connecteGuard], title: 'Compendium — Nouvelle note' },
  { path: 'notes/:id/modifier', component: NoteFormulaire, canActivate: [connecteGuard], title: 'Compendium — Modifier la note' },
  { path: 'notes/:id', component: Fiche, canActivate: [connecteGuard], title: 'Compendium — Note' },
  { path: 'groupes', component: Groupes, canActivate: [connecteGuard], title: 'Compendium — Groupes' },
  { path: 'groupes/:id', component: Groupe, canActivate: [connecteGuard], title: 'Compendium — Groupe' },
  { path: 'preferences', component: Preferences, canActivate: [connecteGuard], title: 'Compendium — Préférences' },
  { path: '**', redirectTo: 'carnet' },
];
