import { Component } from '@angular/core';
import { RouterOutlet, RouterLink, RouterLinkActive } from '@angular/router';
import { CommonModule } from '@angular/common';
import { AuthService } from './core/services/auth.service';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [RouterOutlet, RouterLink, RouterLinkActive, CommonModule],
  template: `
    <div *ngIf="!isLoginPage(); else loginTpl">
      <!-- SIDEBAR -->
      <div class="app-wrapper">
        <nav class="sidebar" id="sidebar">
          <div class="sidebar-header">
            <div class="sidebar-logo">
              <i class="fas fa-book-open"></i>
            </div>
            <div class="sidebar-title">
              <h6>Biblioteca UTP</h6>
              <small>Sistema de Gestión</small>
            </div>
          </div>

          <div class="sidebar-user" *ngIf="auth.currentUser">
            <div class="user-avatar">{{ auth.currentUser.nombre[0] }}</div>
            <div class="user-info">
              <span class="user-name">{{ auth.currentUser.nombre }}</span>
              <span class="user-role badge" [class.bg-danger]="auth.isAdmin()" [class.bg-info]="!auth.isAdmin()">
                {{ auth.currentUser.rol }}
              </span>
            </div>
          </div>

          <ul class="nav flex-column sidebar-nav">
            <li class="nav-item">
              <a class="nav-link" routerLink="/dashboard" routerLinkActive="active">
                <i class="fas fa-tachometer-alt"></i><span>Dashboard</span>
              </a>
            </li>
            <li class="nav-section-label">CATÁLOGO</li>
            <li class="nav-item">
              <a class="nav-link" routerLink="/libros" routerLinkActive="active">
                <i class="fas fa-book"></i><span>Libros</span>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" routerLink="/autores" routerLinkActive="active">
                <i class="fas fa-pen-fancy"></i><span>Autores</span>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" routerLink="/categorias" routerLinkActive="active">
                <i class="fas fa-tags"></i><span>Categorías</span>
              </a>
            </li>
            <li class="nav-section-label">GESTIÓN</li>
            <li class="nav-item">
              <a class="nav-link" routerLink="/estudiantes" routerLinkActive="active">
                <i class="fas fa-user-graduate"></i><span>Estudiantes</span>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" routerLink="/prestamos" routerLinkActive="active">
                <i class="fas fa-exchange-alt"></i><span>Préstamos</span>
              </a>
            </li>
            <li class="nav-section-label">ANÁLISIS</li>
            <li class="nav-item">
              <a class="nav-link" routerLink="/reportes" routerLinkActive="active">
                <i class="fas fa-chart-bar"></i><span>Reportes</span>
              </a>
            </li>
            <li class="nav-section-label" *ngIf="auth.isAdmin()">ADMINISTRACIÓN</li>
            <li class="nav-item" *ngIf="auth.isAdmin()">
              <a class="nav-link" routerLink="/usuarios" routerLinkActive="active">
                <i class="fas fa-users-cog"></i><span>Usuarios</span>
              </a>
            </li>
          </ul>

          <div class="sidebar-footer">
            <button class="btn-logout" (click)="auth.logout()">
              <i class="fas fa-sign-out-alt"></i><span>Cerrar sesión</span>
            </button>
          </div>
        </nav>

        <!-- MAIN CONTENT -->
        <main class="main-content">
          <div class="topbar">
            <button class="sidebar-toggle" (click)="toggleSidebar()">
              <i class="fas fa-bars"></i>
            </button>
            <div class="topbar-right">
              <span class="topbar-date">{{ today | date:'EEEE, d MMMM yyyy' : '' : 'es' }}</span>
            </div>
          </div>
          <div class="page-content">
            <router-outlet></router-outlet>
          </div>
        </main>
      </div>
    </div>

    <ng-template #loginTpl>
      <router-outlet></router-outlet>
    </ng-template>
  `
})
export class AppComponent {
  today = new Date();
  constructor(public auth: AuthService) {}

  isLoginPage(): boolean {
    return window.location.pathname === '/login';
  }

  toggleSidebar(): void {
    document.getElementById('sidebar')?.classList.toggle('collapsed');
  }
}
