import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';

@Component({
  selector: 'app-home',
  imports: [CommonModule],
  templateUrl: './home.component.html',
  styleUrl: './home.component.css'
})
export class HomeComponent {
  features = [
    { id: 1, title: 'Búsqueda de Libros', description: 'Encuentra libros por título, autor o categoría', icon: '🔍' },
    { id: 2, title: 'Catálogo', description: 'Explora nuestro amplio catálogo de libros', icon: '📚' },
    { id: 3, title: 'Mis Reservas', description: 'Gestiona tus reservas y préstamos', icon: '📋' },
    { id: 4, title: 'Mi Cuenta', description: 'Accede a tu perfil y configuración', icon: '👤' }
  ];
}
