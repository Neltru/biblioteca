import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { LibrosService, AutoresService, CategoriasService } from '../../core/services/api.services';

@Component({
  selector: 'app-libros',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <div class="page-header">
      <div>
        <h1 class="page-title"><i class="fas fa-book me-2"></i>Gestión de Libros</h1>
        <p class="page-subtitle">{{ pagination.total }} libros registrados</p>
      </div>
      <button class="btn-primary-action" (click)="openModal()">
        <i class="fas fa-plus me-2"></i>Nuevo Libro
      </button>
    </div>

    <!-- Filtros -->
    <div class="filters-bar">
      <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Buscar por título, ISBN o autor..." [(ngModel)]="filters.search"
               (input)="onSearch()" [ngModelOptions]="{standalone: true}">
      </div>
      <select class="filter-select" [(ngModel)]="filters.categoria" (change)="loadLibros()" [ngModelOptions]="{standalone: true}">
        <option value="">Todas las categorías</option>
        <option *ngFor="let c of categorias" [value]="c.id">{{ c.nombre }}</option>
      </select>
      <select class="filter-select" [(ngModel)]="filters.disponible" (change)="loadLibros()" [ngModelOptions]="{standalone: true}">
        <option value="">Todos</option>
        <option value="true">Solo disponibles</option>
      </select>
    </div>

    <!-- Tabla -->
    <div class="table-card">
      <div class="loading-bar" *ngIf="loading"></div>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>ISBN</th>
              <th>Título</th>
              <th>Autor</th>
              <th>Categoría</th>
              <th>Año</th>
              <th class="text-center">Disponibles</th>
              <th class="text-center">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr *ngFor="let libro of libros">
              <td><code>{{ libro.isbn || '—' }}</code></td>
              <td><strong>{{ libro.titulo }}</strong></td>
              <td>{{ libro.autor_nombre }}</td>
              <td><span class="badge-cat">{{ libro.categoria_nombre }}</span></td>
              <td>{{ libro.anio_publicacion || '—' }}</td>
              <td class="text-center">
                <span class="disponibilidad" [class.disponible]="libro.cantidad_disponible > 0"
                      [class.agotado]="libro.cantidad_disponible === 0">
                  {{ libro.cantidad_disponible }}/{{ libro.cantidad_total }}
                </span>
              </td>
              <td class="text-center">
                <button class="btn-icon btn-edit" (click)="editLibro(libro)" title="Editar">
                  <i class="fas fa-edit"></i>
                </button>
                <button class="btn-icon btn-delete" (click)="deleteLibro(libro.id)" title="Eliminar">
                  <i class="fas fa-trash"></i>
                </button>
              </td>
            </tr>
            <tr *ngIf="!loading && libros.length === 0">
              <td colspan="7" class="empty-state">
                <i class="fas fa-book-open"></i>
                <p>No se encontraron libros</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Paginación -->
      <div class="pagination-bar" *ngIf="pagination.pages > 1">
        <button (click)="changePage(pagination.page - 1)" [disabled]="pagination.page === 1" class="page-btn">
          <i class="fas fa-chevron-left"></i>
        </button>
        <span class="page-info">Página {{ pagination.page }} de {{ pagination.pages }}</span>
        <button (click)="changePage(pagination.page + 1)" [disabled]="pagination.page === pagination.pages" class="page-btn">
          <i class="fas fa-chevron-right"></i>
        </button>
      </div>
    </div>

    <!-- Modal -->
    <div class="modal-overlay" *ngIf="showModal" (click)="closeModal()">
      <div class="modal-panel" (click)="$event.stopPropagation()">
        <div class="modal-header">
          <h4>{{ editingId ? 'Editar Libro' : 'Nuevo Libro' }}</h4>
          <button class="modal-close" (click)="closeModal()"><i class="fas fa-times"></i></button>
        </div>
        <form [formGroup]="libroForm" (ngSubmit)="saveLibro()" class="modal-body">
          <div class="form-row-2">
            <div class="form-group">
              <label>ISBN</label>
              <input type="text" class="form-control" formControlName="isbn" placeholder="978-...">
            </div>
            <div class="form-group">
              <label>Año de Publicación</label>
              <input type="number" class="form-control" formControlName="anio_publicacion" placeholder="2024">
            </div>
          </div>
          <div class="form-group">
            <label>Título <span class="required">*</span></label>
            <input type="text" class="form-control" formControlName="titulo"
                   [class.is-invalid]="f['titulo'].invalid && f['titulo'].touched">
            <div class="invalid-feedback">El título es requerido</div>
          </div>
          <div class="form-row-2">
            <div class="form-group">
              <label>Autor <span class="required">*</span></label>
              <select class="form-control" formControlName="id_autor"
                      [class.is-invalid]="f['id_autor'].invalid && f['id_autor'].touched">
                <option value="">Seleccionar autor...</option>
                <option *ngFor="let a of autores" [value]="a.id">{{ a.nombre }} {{ a.apellido }}</option>
              </select>
            </div>
            <div class="form-group">
              <label>Categoría <span class="required">*</span></label>
              <select class="form-control" formControlName="id_categoria"
                      [class.is-invalid]="f['id_categoria'].invalid && f['id_categoria'].touched">
                <option value="">Seleccionar categoría...</option>
                <option *ngFor="let c of categorias" [value]="c.id">{{ c.nombre }}</option>
              </select>
            </div>
          </div>
          <div class="form-row-2">
            <div class="form-group">
              <label>Editorial</label>
              <input type="text" class="form-control" formControlName="editorial">
            </div>
            <div class="form-group">
              <label>Cantidad Total <span class="required">*</span></label>
              <input type="number" class="form-control" formControlName="cantidad_total" min="1">
            </div>
          </div>
          <div class="form-group">
            <label>Descripción</label>
            <textarea class="form-control" formControlName="descripcion" rows="3"></textarea>
          </div>
          <div class="alert alert-danger" *ngIf="errorMsg">{{ errorMsg }}</div>
          <div class="modal-footer-btns">
            <button type="button" class="btn-cancel" (click)="closeModal()">Cancelar</button>
            <button type="submit" class="btn-save" [disabled]="saving">
              <i class="fas fa-save me-1"></i>{{ saving ? 'Guardando...' : 'Guardar' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  `
})
export class LibrosComponent implements OnInit {
  libros: any[] = [];
  autores: any[] = [];
  categorias: any[] = [];
  loading = false;
  saving = false;
  showModal = false;
  editingId: number | null = null;
  errorMsg = '';
  libroForm!: FormGroup;
  searchTimer: any;
  filters: any = { search: '', categoria: '', disponible: '', page: 1 };
  pagination = { total: 0, page: 1, pages: 1 };

  constructor(
    private librosService: LibrosService,
    private autoresService: AutoresService,
    private categoriasService: CategoriasService,
    private fb: FormBuilder
  ) {}

  ngOnInit(): void {
    this.initForm();
    this.loadLibros();
    this.autoresService.getAll().subscribe((r: any) => this.autores = r.data);
    this.categoriasService.getAll().subscribe((r: any) => this.categorias = r.data);
  }

  initForm(): void {
    this.libroForm = this.fb.group({
      isbn: [''],
      titulo: ['', Validators.required],
      id_autor: ['', Validators.required],
      id_categoria: ['', Validators.required],
      anio_publicacion: [''],
      editorial: [''],
      descripcion: [''],
      cantidad_total: [1, [Validators.required, Validators.min(1)]]
    });
  }

  get f() { return this.libroForm.controls; }

  loadLibros(): void {
    this.loading = true;
    this.librosService.getAll(this.filters).subscribe({
      next: (r: any) => {
        this.libros = r.data;
        this.pagination = r.pagination;
        this.loading = false;
      },
      error: () => this.loading = false
    });
  }

  onSearch(): void {
    clearTimeout(this.searchTimer);
    this.searchTimer = setTimeout(() => { this.filters.page = 1; this.loadLibros(); }, 400);
  }

  changePage(p: number): void { this.filters.page = p; this.loadLibros(); }

  openModal(): void { this.editingId = null; this.initForm(); this.showModal = true; this.errorMsg = ''; }

  editLibro(libro: any): void {
    this.editingId = libro.id;
    this.libroForm.patchValue({
      isbn: libro.isbn, titulo: libro.titulo, id_autor: libro.autor_id,
      id_categoria: libro.categoria_id, anio_publicacion: libro.anio_publicacion,
      editorial: libro.editorial, descripcion: libro.descripcion, cantidad_total: libro.cantidad_total
    });
    this.showModal = true;
    this.errorMsg = '';
  }

  saveLibro(): void {
    if (this.libroForm.invalid) { this.libroForm.markAllAsTouched(); return; }
    this.saving = true;
    const data = this.libroForm.value;
    const req = this.editingId
      ? this.librosService.update(this.editingId, data)
      : this.librosService.create(data);

    req.subscribe({
      next: () => { this.closeModal(); this.loadLibros(); this.saving = false; },
      error: (e: any) => { this.errorMsg = e.error?.error || 'Error al guardar'; this.saving = false; }
    });
  }

  deleteLibro(id: number): void {
    if (!confirm('¿Eliminar este libro?')) return;
    this.librosService.delete(id).subscribe(() => this.loadLibros());
  }

  closeModal(): void { this.showModal = false; this.initForm(); }
}
