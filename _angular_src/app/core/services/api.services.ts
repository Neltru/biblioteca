import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../environments/environment';

@Injectable({ providedIn: 'root' })
export class ApiService {
  protected apiUrl = environment.apiUrl;

  constructor(protected http: HttpClient) {}

  protected buildParams(filters: Record<string, any>): HttpParams {
    let params = new HttpParams();
    Object.entries(filters).forEach(([k, v]) => {
      if (v !== null && v !== undefined && v !== '') params = params.set(k, String(v));
    });
    return params;
  }
}

// ─── Libros ────────────────────────────────────────────────
@Injectable({ providedIn: 'root' })
export class LibrosService extends ApiService {
  getAll(filters: any = {}): Observable<any> {
    return this.http.get(`${this.apiUrl}/libros`, { params: this.buildParams(filters) });
  }
  getById(id: number): Observable<any> { return this.http.get(`${this.apiUrl}/libros/${id}`); }
  create(data: any): Observable<any>   { return this.http.post(`${this.apiUrl}/libros`, data); }
  update(id: number, data: any): Observable<any> { return this.http.put(`${this.apiUrl}/libros/${id}`, data); }
  delete(id: number): Observable<any>  { return this.http.delete(`${this.apiUrl}/libros/${id}`); }
}

// ─── Autores ───────────────────────────────────────────────
@Injectable({ providedIn: 'root' })
export class AutoresService extends ApiService {
  getAll(filters: any = {}): Observable<any> {
    return this.http.get(`${this.apiUrl}/autores`, { params: this.buildParams(filters) });
  }
  getById(id: number): Observable<any> { return this.http.get(`${this.apiUrl}/autores/${id}`); }
  create(data: any): Observable<any>   { return this.http.post(`${this.apiUrl}/autores`, data); }
  update(id: number, data: any): Observable<any> { return this.http.put(`${this.apiUrl}/autores/${id}`, data); }
  delete(id: number): Observable<any>  { return this.http.delete(`${this.apiUrl}/autores/${id}`); }
}

// ─── Categorías ────────────────────────────────────────────
@Injectable({ providedIn: 'root' })
export class CategoriasService extends ApiService {
  getAll(): Observable<any>            { return this.http.get(`${this.apiUrl}/categorias`); }
  getById(id: number): Observable<any> { return this.http.get(`${this.apiUrl}/categorias/${id}`); }
  create(data: any): Observable<any>   { return this.http.post(`${this.apiUrl}/categorias`, data); }
  update(id: number, data: any): Observable<any> { return this.http.put(`${this.apiUrl}/categorias/${id}`, data); }
  delete(id: number): Observable<any>  { return this.http.delete(`${this.apiUrl}/categorias/${id}`); }
}

// ─── Estudiantes ───────────────────────────────────────────
@Injectable({ providedIn: 'root' })
export class EstudiantesService extends ApiService {
  getAll(filters: any = {}): Observable<any> {
    return this.http.get(`${this.apiUrl}/estudiantes`, { params: this.buildParams(filters) });
  }
  getById(id: number): Observable<any> { return this.http.get(`${this.apiUrl}/estudiantes/${id}`); }
  create(data: any): Observable<any>   { return this.http.post(`${this.apiUrl}/estudiantes`, data); }
  update(id: number, data: any): Observable<any> { return this.http.put(`${this.apiUrl}/estudiantes/${id}`, data); }
  delete(id: number): Observable<any>  { return this.http.delete(`${this.apiUrl}/estudiantes/${id}`); }
}

// ─── Préstamos ─────────────────────────────────────────────
@Injectable({ providedIn: 'root' })
export class PrestamosService extends ApiService {
  getAll(filters: any = {}): Observable<any> {
    return this.http.get(`${this.apiUrl}/prestamos`, { params: this.buildParams(filters) });
  }
  getById(id: number): Observable<any>  { return this.http.get(`${this.apiUrl}/prestamos/${id}`); }
  create(data: any): Observable<any>    { return this.http.post(`${this.apiUrl}/prestamos`, data); }
  devolver(id: number, data: any = {}): Observable<any> {
    return this.http.put(`${this.apiUrl}/prestamos/${id}/devolver`, data);
  }
  delete(id: number): Observable<any>   { return this.http.delete(`${this.apiUrl}/prestamos/${id}`); }
}

// ─── Reportes ──────────────────────────────────────────────
@Injectable({ providedIn: 'root' })
export class ReportesService extends ApiService {
  getDisponibles(filters: any = {}): Observable<any> {
    return this.http.get(`${this.apiUrl}/reportes/disponibles`, { params: this.buildParams(filters) });
  }
  getHistorial(filters: any = {}): Observable<any> {
    return this.http.get(`${this.apiUrl}/reportes/historial`, { params: this.buildParams(filters) });
  }
  getEstadisticas(): Observable<any> { return this.http.get(`${this.apiUrl}/reportes/estadisticas`); }
  getVencidos(): Observable<any>     { return this.http.get(`${this.apiUrl}/reportes/vencidos`); }
}

// ─── Usuarios ──────────────────────────────────────────────
@Injectable({ providedIn: 'root' })
export class UsuariosService extends ApiService {
  getAll(): Observable<any>            { return this.http.get(`${this.apiUrl}/usuarios`); }
  getById(id: number): Observable<any> { return this.http.get(`${this.apiUrl}/usuarios/${id}`); }
  create(data: any): Observable<any>   { return this.http.post(`${this.apiUrl}/usuarios`, data); }
  update(id: number, data: any): Observable<any> { return this.http.put(`${this.apiUrl}/usuarios/${id}`, data); }
  delete(id: number): Observable<any>  { return this.http.delete(`${this.apiUrl}/usuarios/${id}`); }
}
