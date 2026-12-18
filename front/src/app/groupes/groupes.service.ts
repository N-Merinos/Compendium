import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { API_URL } from '../config';
import { Note } from '../notes/modeles';
import { CorpsExclusion, CorpsGroupe, GroupeDetail, GroupeResume } from './modeles';

@Injectable({ providedIn: 'root' })
export class GroupesService {
  private http = inject(HttpClient);

  /** Les groupes dont l'utilisateur est membre. */
  lister(): Observable<GroupeResume[]> {
    return this.http.get<GroupeResume[]>(`${API_URL}/groupes`);
  }

  creer(corps: CorpsGroupe): Observable<GroupeResume> {
    return this.http.post<GroupeResume>(`${API_URL}/groupes`, corps);
  }

  detail(id: number): Observable<GroupeDetail> {
    return this.http.get<GroupeDetail>(`${API_URL}/groupes/${id}`);
  }

  notes(id: number): Observable<Note[]> {
    return this.http.get<Note[]>(`${API_URL}/groupes/${id}/notes`);
  }

  supprimer(id: number): Observable<void> {
    return this.http.delete<void>(`${API_URL}/groupes/${id}`);
  }

  inviter(id: number, pseudo: string, role: 'membre' | 'lecteur'): Observable<unknown> {
    return this.http.post(`${API_URL}/groupes/${id}/membres`, { pseudo, role });
  }

  changerRole(id: number, idUtilisateur: number, role: 'membre' | 'lecteur'): Observable<unknown> {
    return this.http.patch(`${API_URL}/groupes/${id}/membres/${idUtilisateur}`, { role });
  }

  /** Un membre quitte le groupe (sa propre adhésion). */
  quitter(id: number, idUtilisateur: number): Observable<void> {
    return this.http.delete<void>(`${API_URL}/groupes/${id}/membres/${idUtilisateur}`);
  }

  /** Notes signées d'un membre, proposées au propriétaire comme preuves. */
  notesDuMembre(id: number, idUtilisateur: number): Observable<Note[]> {
    return this.http.get<Note[]>(`${API_URL}/groupes/${id}/membres/${idUtilisateur}/notes`);
  }

  exclure(id: number, idUtilisateur: number, corps: CorpsExclusion): Observable<void> {
    return this.http.post<void>(`${API_URL}/groupes/${id}/membres/${idUtilisateur}/exclusion`, corps);
  }
}
