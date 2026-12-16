import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { API_URL } from '../config';
import { GroupeResume } from './modeles';

@Injectable({ providedIn: 'root' })
export class GroupesService {
  private http = inject(HttpClient);

  /** Les groupes dont l'utilisateur est membre. */
  lister(): Observable<GroupeResume[]> {
    return this.http.get<GroupeResume[]>(`${API_URL}/groupes`);
  }
}
