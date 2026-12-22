import { Component, inject, input } from '@angular/core';
import { DaltonienService } from './daltonien.service';

@Component({
  selector: 'app-bouton-daltonien',
  template: `
    <button type="button" (click)="dalto.basculer()" [attr.aria-pressed]="dalto.actif()" [class.clair]="clair()">
      <span class="long">Mode daltonien : {{ dalto.actif() ? 'activé' : 'désactivé' }}</span>
      <span class="court" aria-hidden="true">Daltonien : {{ dalto.actif() ? 'oui' : 'non' }}</span>
    </button>
  `,
  styles: `
    button {
      background: transparent;
      color: #7A2323;
      border: 1px solid #7A2323;
      border-radius: 6px;
      padding: 8px 12px;
      font: inherit;
      font-size: 13px;
      min-height: 36px;
      cursor: pointer;
    }
    button.clair {
      color: #F3E7C4;
      border-color: #C9A24B;
    }
    button[aria-pressed='true'] {
      background: #C9A24B;
      color: #2A2118;
    }
    .court {
      display: none;
    }
    button {
      white-space: nowrap;
    }
    /* Écran étroit : libellé plus court pour que l'en-tête tienne sur une ligne. */
    @media (max-width: 900px) {
      .long {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
        white-space: nowrap;
      }
      .court {
        display: inline;
      }
      button {
        padding: 6px 8px;
        min-height: 44px;
        font-size: 12px;
      }
    }
  `,
})
export class BoutonDaltonien {
  protected dalto = inject(DaltonienService);
  /** Variante pour fond sombre (en-tête). */
  readonly clair = input(false);
}
