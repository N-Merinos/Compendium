import { Component, inject } from '@angular/core';
import { AuthService } from '../../auth/auth.service';
import { BoutonDaltonien } from '../../shared/bouton-daltonien';

/** Page provisoire : le carnet (liste des notes) sera construit à l'étape suivante. */
@Component({
  selector: 'app-carnet',
  imports: [BoutonDaltonien],
  templateUrl: './carnet.html',
  styleUrl: './carnet.css',
})
export class Carnet {
  protected auth = inject(AuthService);
}
