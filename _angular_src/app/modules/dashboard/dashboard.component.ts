import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ReportesService } from '../../core/services/api.services';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [CommonModule, RouterLink],
  template: `
    <div class="page-header">
      <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Bienvenido, {{ auth.currentUser?.nombre }}</p>
      </div>
      <div class="page-actions">
        <span class="badge bg-success">En línea</span>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid" *ngIf="stats">
      <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-book"></i></div>
        <div class="stat-info">
          <h3>{{ stats.totales?.total_libros || 0 }}</h3>
          <p>Total Libros</p>
        </div>
        <div class="stat-footer">
          <span class="text-success">{{ stats.totales?.libros_disponibles || 0 }} disponibles</span>
        </div>
      </div>

      <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
        <div class="stat-info">
          <h3>{{ stats.totales?.total_estudiantes || 0 }}</h3>
          <p>Estudiantes</p>
        </div>
        <div class="stat-footer">Registrados</div>
      </div>

      <div class="stat-card stat-orange">
        <div class="stat-icon"><i class="fas fa-exchange-alt"></i></div>
        <div class="stat-info">
          <h3>{{ stats.totales?.prestamos_activos || 0 }}</h3>
          <p>Préstamos Activos</p>
        </div>
        <div class="stat-footer">
          <span class="text-danger" *ngIf="stats.totales?.prestamos_vencidos > 0">
            <i class="fas fa-exclamation-triangle"></i> {{ stats.totales?.prestamos_vencidos }} vencidos
          </span>
          <span class="text-success" *ngIf="stats.totales?.prestamos_vencidos == 0">Sin vencidos</span>
        </div>
      </div>

      <div class="stat-card stat-purple">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
          <h3>{{ stats.totales?.total_devueltos || 0 }}</h3>
          <p>Devoluciones</p>
        </div>
        <div class="stat-footer">Total historial</div>
      </div>
    </div>

    <div class="dashboard-grid">
      <!-- Top Libros -->
      <div class="card-panel">
        <div class="panel-header">
          <h5><i class="fas fa-trophy me-2 text-warning"></i>Libros Más Prestados</h5>
        </div>
        <div class="panel-body">
          <div class="top-book-item" *ngFor="let libro of stats?.top_libros; let i = index">
            <div class="top-rank" [class]="'rank-' + (i+1)">{{ i + 1 }}</div>
            <div class="top-info">
              <span class="top-title">{{ libro.titulo }}</span>
              <div class="top-bar-wrap">
                <div class="top-bar" [style.width]="getBarWidth(libro.total_prestamos, stats?.top_libros) + '%'"></div>
              </div>
            </div>
            <span class="top-count">{{ libro.total_prestamos }}</span>
          </div>
          <div *ngIf="!stats?.top_libros?.length" class="text-muted text-center py-3">Sin datos</div>
        </div>
      </div>

      <!-- Accesos rápidos -->
      <div class="card-panel">
        <div class="panel-header">
          <h5><i class="fas fa-bolt me-2 text-warning"></i>Accesos Rápidos</h5>
        </div>
        <div class="panel-body quick-actions">
          <a routerLink="/prestamos" class="quick-action-btn qa-blue">
            <i class="fas fa-plus-circle"></i>
            <span>Nuevo Préstamo</span>
          </a>
          <a routerLink="/libros" class="quick-action-btn qa-green">
            <i class="fas fa-book-medical"></i>
            <span>Registrar Libro</span>
          </a>
          <a routerLink="/estudiantes" class="quick-action-btn qa-purple">
            <i class="fas fa-user-plus"></i>
            <span>Nuevo Estudiante</span>
          </a>
          <a routerLink="/reportes" class="quick-action-btn qa-orange">
            <i class="fas fa-file-alt"></i>
            <span>Ver Reportes</span>
          </a>
        </div>

        <!-- Categorías con más préstamos -->
        <div class="panel-header mt-3">
          <h5><i class="fas fa-tags me-2 text-info"></i>Por Categoría</h5>
        </div>
        <div class="category-list">
          <div class="cat-item" *ngFor="let cat of stats?.por_categoria?.slice(0,5)">
            <span class="cat-name">{{ cat.categoria }}</span>
            <span class="cat-badge">{{ cat.total_prestamos }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Loading -->
    <div class="loading-overlay" *ngIf="loading">
      <div class="spinner-border text-primary"></div>
    </div>
  `
})
export class DashboardComponent implements OnInit {
  stats: any = null;
  loading = true;

  constructor(private reportesService: ReportesService, public auth: AuthService) {}

  ngOnInit(): void {
    this.reportesService.getEstadisticas().subscribe({
      next: (res: any) => { this.stats = res.data; this.loading = false; },
      error: () => this.loading = false
    });
  }

  getBarWidth(value: number, list: any[]): number {
    const max = Math.max(...(list || []).map(i => i.total_prestamos));
    return max ? (value / max) * 100 : 0;
  }
}
