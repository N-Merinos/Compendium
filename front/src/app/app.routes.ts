import { Routes } from '@angular/router';
import { connecteGuard } from './auth/connecte.guard';
import { Carnet } from './pages/carnet/carnet';
import { Connexion } from './pages/connexion/connexion';

export const routes: Routes = [
  { path: '', pathMatch: 'full', redirectTo: 'carnet' },
  { path: 'connexion', component: Connexion, title: 'Compendium — Connexion' },
  { path: 'carnet', component: Carnet, canActivate: [connecteGuard], title: 'Compendium — Carnet' },
  { path: '**', redirectTo: 'carnet' },
];
