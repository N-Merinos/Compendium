import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { API_URL } from '../config';
import { CorpsNote, CriteresRecherche, Note, TagCompte } from './modeles';

@Injectable({ providedIn: 'root' })
export class NotesService {
  private http = inject(HttpClient);

  /** Notes de l'utilisateur ; la recherche est faite par l'API (base de données). */
  lister(criteres: CriteresRecherche): Observable<Note[]> {
    let params = new HttpParams();
    if (criteres.q !== '') {
      params = params.set('q', criteres.q);
    }
    if (criteres.tag !== null) {
      params = params.set('tag', criteres.tag);
    }
    if (criteres.groupe !== '') {
      params = params.set('groupe', criteres.groupe);
    }
    return this.http.get<Note[]>(`${API_URL}/notes`, { params });
  }

  lire(id: number): Observable<Note> {
    return this.http.get<Note>(`${API_URL}/notes/${id}`);
  }

  creer(corps: CorpsNote): Observable<Note> {
    return this.http.post<Note>(`${API_URL}/notes`, corps);
  }

  modifier(id: number, corps: CorpsNote): Observable<Note> {
    return this.http.put<Note>(`${API_URL}/notes/${id}`, corps);
  }

  supprimer(id: number): Observable<void> {
    return this.http.delete<void>(`${API_URL}/notes/${id}`);
  }

  tags(): Observable<TagCompte[]> {
    return this.http.get<TagCompte[]>(`${API_URL}/tags`);
  }
}
