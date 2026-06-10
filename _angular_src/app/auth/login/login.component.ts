import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <div class="login-page">
      <div class="login-bg-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
      </div>

      <div class="login-container">
        <div class="login-card">
          <div class="login-header">
            <div class="login-icon">
              <i class="fas fa-book-open"></i>
            </div>
            <h1>Biblioteca UTP</h1>
            <p>Universidad Tecnológica del Pacífico</p>
          </div>

          <form [formGroup]="loginForm" (ngSubmit)="onSubmit()" class="login-form">
            <div class="form-group mb-4">
              <label class="form-label">Correo electrónico</label>
              <div class="input-icon-wrapper">
                <i class="fas fa-envelope input-icon"></i>
                <input
                  id="email"
                  type="email"
                  class="form-control"
                  formControlName="email"
                  placeholder="usuario@utpacifico.edu"
                  [class.is-invalid]="f['email'].invalid && f['email'].touched">
              </div>
              <div class="invalid-feedback" *ngIf="f['email'].invalid && f['email'].touched">
                Email inválido
              </div>
            </div>

            <div class="form-group mb-4">
              <label class="form-label">Contraseña</label>
              <div class="input-icon-wrapper">
                <i class="fas fa-lock input-icon"></i>
                <input
                  id="password"
                  [type]="showPass ? 'text' : 'password'"
                  class="form-control"
                  formControlName="password"
                  placeholder="••••••••"
                  [class.is-invalid]="f['password'].invalid && f['password'].touched">
                <button type="button" class="toggle-pass" (click)="showPass = !showPass">
                  <i [class]="showPass ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                </button>
              </div>
            </div>

            <div class="alert alert-danger alert-sm" *ngIf="errorMsg">
              <i class="fas fa-exclamation-circle me-2"></i>{{ errorMsg }}
            </div>

            <button type="submit" class="btn-login" [disabled]="loading">
              <span *ngIf="!loading"><i class="fas fa-sign-in-alt me-2"></i>Iniciar sesión</span>
              <span *ngIf="loading"><i class="fas fa-spinner fa-spin me-2"></i>Verificando...</span>
            </button>
          </form>

          <div class="login-footer">
            <small>Sistema de Gestión Bibliotecaria © 2024</small>
          </div>
        </div>
      </div>
    </div>
  `
})
export class LoginComponent implements OnInit {
  loginForm!: FormGroup;
  loading = false;
  errorMsg = '';
  showPass = false;

  constructor(private fb: FormBuilder, private auth: AuthService, private router: Router) {}

  ngOnInit(): void {
    if (this.auth.isLoggedIn()) this.router.navigate(['/dashboard']);
    this.loginForm = this.fb.group({
      email:    ['admin@utpacífico.edu', [Validators.required, Validators.email]],
      password: ['Admin123!', Validators.required]
    });
  }

  get f() { return this.loginForm.controls; }

  onSubmit(): void {
    if (this.loginForm.invalid) { this.loginForm.markAllAsTouched(); return; }
    this.loading = true;
    this.errorMsg = '';
    this.auth.login(this.f['email'].value, this.f['password'].value).subscribe({
      next: () => this.router.navigate(['/dashboard']),
      error: (err) => {
        this.loading = false;
        this.errorMsg = err.error?.error || 'Error al iniciar sesión. Verifique sus credenciales.';
      },
      complete: () => this.loading = false
    });
  }
}
