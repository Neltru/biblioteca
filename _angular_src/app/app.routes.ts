import { Routes } from '@angular/router';
import { authGuard, adminGuard } from './core/guards/auth.guard';

export const routes: Routes = [
  { path: '', redirectTo: '/dashboard', pathMatch: 'full' },
  {
    path: 'login',
    loadComponent: () => import('./auth/login/login.component').then(m => m.LoginComponent)
  },
  {
    path: 'dashboard',
    canActivate: [authGuard],
    loadComponent: () => import('./modules/dashboard/dashboard.component').then(m => m.DashboardComponent)
  },
  {
    path: 'libros',
    canActivate: [authGuard],
    loadComponent: () => import('./modules/libros/libros.component').then(m => m.LibrosComponent)
  },
  {
    path: 'autores',
    canActivate: [authGuard],
    loadComponent: () => import('./modules/autores/autores.component').then(m => m.AutoresComponent)
  },
  {
    path: 'categorias',
    canActivate: [authGuard],
    loadComponent: () => import('./modules/categorias/categorias.component').then(m => m.CategoriasComponent)
  },
  {
    path: 'estudiantes',
    canActivate: [authGuard],
    loadComponent: () => import('./modules/estudiantes/estudiantes.component').then(m => m.EstudiantesComponent)
  },
  {
    path: 'prestamos',
    canActivate: [authGuard],
    loadComponent: () => import('./modules/prestamos/prestamos.component').then(m => m.PrestamosComponent)
  },
  {
    path: 'reportes',
    canActivate: [authGuard],
    loadComponent: () => import('./modules/reportes/reportes.component').then(m => m.ReportesComponent)
  },
  {
    path: 'usuarios',
    canActivate: [authGuard, adminGuard],
    loadComponent: () => import('./modules/usuarios/usuarios.component').then(m => m.UsuariosComponent)
  },
  { path: '**', redirectTo: '/dashboard' }
];
