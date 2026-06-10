import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { PrestamosService, LibrosService, EstudiantesService } from '../../core/services/api.services';

@Component({
  selector: 'app-prestamos',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <div class="page-header">
      <div>
        <h1 class="page-title"><i class="fas fa-exchange-alt me-2"></i>Gestión de Préstamos</h1>
        <p class="page-subtitle">{{ pagination.total }} registros totales</p>
      </div>
      <button class="btn-primary-action" (click)="openModal('nuevo')">
        <i class="fas fa-plus me-2"></i>Nuevo Préstamo
      </button>
    </div>

    <!-- Filtros de estado -->
    <div class="status-tabs">
      <button class="status-tab" [class.active]="filters.estado === ''" (click)="setEstado('')">
        Todos <span class="tab-count">{{ pagination.total }}</span>
      </button>
      <button class="status-tab tab-active" [class.active]="filters.estado === 'activo'" (click)="setEstado('activo')">
        <i class="fas fa-circle text-success me-1"></i>Activos
      </button>
      <button class="status-tab tab-warning" [class.active]="filters.estado === 'vencido'" (click)="setEstado('vencido')">
        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Vencidos
      </button>
      <button class="status-tab tab-done" [class.active]="filters.estado === 'devuelto'" (click)="setEstado('devuelto')">
        <i class="fas fa-check-circle text-muted me-1"></i>Devueltos
      </button>
    </div>

    <!-- Búsqueda -->
    <div class="filters-bar">
      <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Buscar por libro o estudiante..." [(ngModel)]="filters.search"
               (input)="onSearch()" [ngModelOptions]="{standalone: true}">
      </div>
    </div>

    <!-- Tabla -->
    <div class="table-card">
      <div class="loading-bar" *ngIf="loading"></div>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Libro</th>
              <th>Estudiante</th>
              <th>F. Préstamo</th>
              <th>F. Devolución</th>
              <th>Estado</th>
              <th class="text-center">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr *ngFor="let p of prestamos" [class.row-vencido]="p.esta_vencido">
              <td><strong>#{{ p.id }}</strong></td>
              <td>
                <span class="libro-title">{{ p.libro_titulo }}</span>
                <small class="d-block text-muted">{{ p.isbn }}</small>
              </td>
              <td>
                <span>{{ p.estudiante_nombre }}</span>
                <small class="d-block text-muted">{{ p.estudiante_codigo }} · {{ p.carrera }}</small>
              </td>
              <td>{{ p.fecha_prestamo | date:'dd/MM/yyyy' }}</td>
              <td>
                <span [class.text-danger]="p.esta_vencido">{{ p.fecha_devolucion_esperada | date:'dd/MM/yyyy' }}</span>
                <small class="d-block text-success" *ngIf="p.fecha_devolucion_real">
                  Real: {{ p.fecha_devolucion_real | date:'dd/MM/yyyy' }}
                </small>
              </td>
              <td>
                <span class="estado-badge"
                  [class.estado-activo]="p.estado === 'activo' && !p.esta_vencido"
                  [class.estado-vencido]="p.esta_vencido"
                  [class.estado-devuelto]="p.estado === 'devuelto'">
                  <i class="fas" [class.fa-circle]="p.estado === 'activo'" [class.fa-exclamation-triangle]="p.esta_vencido" [class.fa-check]="p.estado === 'devuelto'"></i>
                  {{ p.esta_vencido ? 'VENCIDO' : p.estado.toUpperCase() }}
                </span>
              </td>
              <td class="text-center">
                <button class="btn-icon btn-success" *ngIf="p.estado === 'activo'"
                        (click)="openModal('devolver', p)" title="Registrar devolución">
                  <i class="fas fa-undo-alt"></i>
                </button>
                <button class="btn-icon btn-info" (click)="viewDetalle(p)" title="Ver detalle">
                  <i class="fas fa-eye"></i>
                </button>
              </td>
            </tr>
            <tr *ngIf="!loading && prestamos.length === 0">
              <td colspan="7" class="empty-state">
                <i class="fas fa-exchange-alt"></i><p>No se encontraron préstamos</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="pagination-bar" *ngIf="pagination.pages > 1">
        <button (click)="changePage(pagination.page - 1)" [disabled]="pagination.page === 1" class="page-btn"><i class="fas fa-chevron-left"></i></button>
        <span class="page-info">Página {{ pagination.page }} de {{ pagination.pages }}</span>
        <button (click)="changePage(pagination.page + 1)" [disabled]="pagination.page === pagination.pages" class="page-btn"><i class="fas fa-chevron-right"></i></button>
      </div>
    </div>

    <!-- Modal Nuevo Préstamo -->
    <div class="modal-overlay" *ngIf="showModal === 'nuevo'" (click)="closeModal()">
      <div class="modal-panel modal-lg" (click)="$event.stopPropagation()">
        <div class="modal-header">
          <h4><i class="fas fa-plus-circle me-2"></i>Registrar Nuevo Préstamo</h4>
          <button class="modal-close" (click)="closeModal()"><i class="fas fa-times"></i></button>
        </div>
        <form [formGroup]="prestamoForm" (ngSubmit)="savePrestamo()" class="modal-body">
          <div class="form-group">
            <label>Libro <span class="required">*</span></label>
            <select class="form-control" formControlName="id_libro" [class.is-invalid]="pf['id_libro'].invalid && pf['id_libro'].touched">
              <option value="">Seleccionar libro...</option>
              <option *ngFor="let l of librosDisponibles" [value]="l.id">
                {{ l.titulo }} ({{ l.cantidad_disponible }} disp.)
              </option>
            </select>
          </div>
          <div class="form-group">
            <label>Estudiante <span class="required">*</span></label>
            <select class="form-control" formControlName="id_estudiante" [class.is-invalid]="pf['id_estudiante'].invalid && pf['id_estudiante'].touched">
              <option value="">Seleccionar estudiante...</option>
              <option *ngFor="let e of estudiantes" [value]="e.id">
                {{ e.codigo }} - {{ e.nombre }} {{ e.apellido }}
              </option>
            </select>
          </div>
          <div class="form-group">
            <label>Fecha de Devolución Esperada <span class="required">*</span></label>
            <input type="date" class="form-control" formControlName="fecha_devolucion_esperada"
                   [min]="minDate" [class.is-invalid]="pf['fecha_devolucion_esperada'].invalid && pf['fecha_devolucion_esperada'].touched">
          </div>
          <div class="form-group">
            <label>Observaciones</label>
            <textarea class="form-control" formControlName="observaciones" rows="2"></textarea>
          </div>
          <div class="alert alert-danger" *ngIf="errorMsg">{{ errorMsg }}</div>
          <div class="modal-footer-btns">
            <button type="button" class="btn-cancel" (click)="closeModal()">Cancelar</button>
            <button type="submit" class="btn-save" [disabled]="saving">
              <i class="fas fa-check me-1"></i>{{ saving ? 'Registrando...' : 'Registrar Préstamo' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Devolución -->
    <div class="modal-overlay" *ngIf="showModal === 'devolver'" (click)="closeModal()">
      <div class="modal-panel modal-sm" (click)="$event.stopPropagation()">
        <div class="modal-header">
          <h4><i class="fas fa-undo-alt me-2"></i>Registrar Devolución</h4>
          <button class="modal-close" (click)="closeModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" *ngIf="selectedPrestamo">
          <div class="devolucion-info">
            <p><strong>Libro:</strong> {{ selectedPrestamo.libro_titulo }}</p>
            <p><strong>Estudiante:</strong> {{ selectedPrestamo.estudiante_nombre }}</p>
            <p><strong>Fecha préstamo:</strong> {{ selectedPrestamo.fecha_prestamo | date:'dd/MM/yyyy' }}</p>
            <p><strong>Vencimiento:</strong> <span [class.text-danger]="selectedPrestamo.esta_vencido">{{ selectedPrestamo.fecha_devolucion_esperada | date:'dd/MM/yyyy' }}</span></p>
          </div>
          <div class="form-group">
            <label>Observaciones de devolución</label>
            <textarea class="form-control" [(ngModel)]="observacionDev" rows="2"></textarea>
          </div>
          <div class="alert alert-danger" *ngIf="errorMsg">{{ errorMsg }}</div>
          <div class="modal-footer-btns">
            <button type="button" class="btn-cancel" (click)="closeModal()">Cancelar</button>
            <button class="btn-save btn-success-solid" (click)="confirmarDevolucion()" [disabled]="saving">
              <i class="fas fa-check me-1"></i>{{ saving ? 'Procesando...' : 'Confirmar Devolución' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  `
})
export class PrestamosComponent implements OnInit {
  prestamos: any[] = [];
  librosDisponibles: any[] = [];
  estudiantes: any[] = [];
  loading = false;
  saving = false;
  showModal: string | null = null;
  selectedPrestamo: any = null;
  errorMsg = '';
  observacionDev = '';
  prestamoForm!: FormGroup;
  searchTimer: any;
  minDate = new Date().toISOString().split('T')[0];
  filters: any = { estado: 'activo', search: '', page: 1 };
  pagination = { total: 0, page: 1, pages: 1 };

  constructor(
    private prestamosService: PrestamosService,
    private librosService: LibrosService,
    private estudiantesService: EstudiantesService,
    private fb: FormBuilder
  ) {}

  ngOnInit(): void {
    this.initForm();
    this.loadPrestamos();
    this.librosService.getAll({ disponible: 'true', per_page: 200 }).subscribe((r: any) => this.librosDisponibles = r.data);
    this.estudiantesService.getAll({ per_page: 200 }).subscribe((r: any) => this.estudiantes = r.data);
  }

  initForm(): void {
    this.prestamoForm = this.fb.group({
      id_libro: ['', Validators.required],
      id_estudiante: ['', Validators.required],
      fecha_devolucion_esperada: ['', Validators.required],
      observaciones: ['']
    });
  }

  get pf() { return this.prestamoForm.controls; }

  loadPrestamos(): void {
    this.loading = true;
    this.prestamosService.getAll(this.filters).subscribe({
      next: (r: any) => { this.prestamos = r.data; this.pagination = r.pagination; this.loading = false; },
      error: () => this.loading = false
    });
  }

  setEstado(estado: string): void { this.filters.estado = estado; this.filters.page = 1; this.loadPrestamos(); }
  onSearch(): void { clearTimeout(this.searchTimer); this.searchTimer = setTimeout(() => this.loadPrestamos(), 400); }
  changePage(p: number): void { this.filters.page = p; this.loadPrestamos(); }

  openModal(tipo: string, prestamo?: any): void {
    this.showModal = tipo;
    this.errorMsg = '';
    this.observacionDev = '';
    if (tipo === 'devolver' && prestamo) this.selectedPrestamo = prestamo;
    if (tipo === 'nuevo') this.initForm();
  }

  closeModal(): void { this.showModal = null; this.selectedPrestamo = null; }

  savePrestamo(): void {
    if (this.prestamoForm.invalid) { this.prestamoForm.markAllAsTouched(); return; }
    this.saving = true;
    this.prestamosService.create(this.prestamoForm.value).subscribe({
      next: () => { this.closeModal(); this.loadPrestamos(); this.saving = false; },
      error: (e: any) => { this.errorMsg = e.error?.error || 'Error al registrar'; this.saving = false; }
    });
  }

  confirmarDevolucion(): void {
    this.saving = true;
    this.prestamosService.devolver(this.selectedPrestamo.id, { observaciones: this.observacionDev }).subscribe({
      next: () => { this.closeModal(); this.loadPrestamos(); this.saving = false; },
      error: (e: any) => { this.errorMsg = e.error?.error || 'Error al registrar devolución'; this.saving = false; }
    });
  }

  viewDetalle(p: any): void { this.selectedPrestamo = p; }
}
