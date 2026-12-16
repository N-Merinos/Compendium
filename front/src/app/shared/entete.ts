import { Component, computed, inject } from '@angular/core';
import { RouterLink, RouterLinkActive } from '@angular/router';
import { AuthService } from '../auth/auth.service';
import { BoutonDaltonien } from './bouton-daltonien';

interface LienMenu {
  texte: string;
  chemin: string;
  /** Passer à true quand la page correspondante existe. */
  pret: boolean;
}

/** En-tête commun à toutes les pages connectées, avec le menu du bas sur mobile. */
@Component({
  selector: 'app-entete',
  imports: [RouterLink, RouterLinkActive, BoutonDaltonien],
  templateUrl: './entete.html',
  styleUrl: './entete.css',
})
export class Entete {
  protected auth = inject(AuthService);

  protected liens: LienMenu[] = [
    { texte: 'Mon carnet', chemin: '/carnet', pret: true },
    { texte: 'Groupes', chemin: '/groupes', pret: false },
    { texte: 'Préférences', chemin: '/preferences', pret: false },
  ];
  protected nouvelle: LienMenu = { texte: '+ Nouvelle note', chemin: '/notes/nouvelle', pret: false };

  protected initiale = computed(() => (this.auth.utilisateur()?.pseudo ?? '?').charAt(0).toUpperCase());
}
