import { Component, inject } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { DaltonienService } from './shared/daltonien.service';

@Component({
  selector: 'app-root',
  imports: [RouterOutlet],
  templateUrl: './app.html',
  styleUrl: './app.css',
})
export class App {
  // Instancié dès le démarrage pour appliquer le mode daltonien mémorisé.
  private daltonien = inject(DaltonienService);
}
