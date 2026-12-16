import { Component, inject } from '@angular/core';
import { DaltonienService } from './daltonien.service';

@Component({
  selector: 'app-bouton-daltonien',
  template: `
    <button type="button" (click)="dalto.basculer()" [attr.aria-pressed]="dalto.actif()">
      Mode daltonien : {{ dalto.actif() ? 'activé' : 'désactivé' }}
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
    button[aria-pressed='true'] {
      background: #C9A24B;
      color: #2A2118;
    }
  `,
})
export class BoutonDaltonien {
  protected dalto = inject(DaltonienService);
}
