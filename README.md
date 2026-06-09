# Sistema de Gestión de Biblioteca Universitaria
**Universidad Tecnológica del Pacífico**

Aplicación web para automatizar la administración de la biblioteca universitaria.

## Tecnologías
- **Frontend**: Angular 20+ · TypeScript · Bootstrap 5
- **Backend**: PHP 8.2 · Slim Framework 4 (REST API)
- **Base de Datos**: PostgreSQL 18
- **Control de Versiones**: Git

## Estructura del Proyecto
```
biblioteca-universitaria/
├── frontend/      # Angular 20 App
├── backend/       # PHP REST API
├── database/      # Scripts SQL
└── docs/          # Documentación
```

## Instalación

### Base de Datos
```bash
psql -U postgres -c "CREATE DATABASE biblioteca_db;"
psql -U postgres -d biblioteca_db -f database/schema.sql
psql -U postgres -d biblioteca_db -f database/seed.sql
```

### Backend
```bash
cd backend
composer install
cp config/database.example.php config/database.php
# Editar config/database.php con tus credenciales
php -S localhost:8080 -t public/
```

### Frontend
```bash
cd frontend
npm install
ng serve
```

## Módulos del Sistema
- 📚 Gestión de Libros (CRUD)
- ✍️ Gestión de Autores y Categorías
- 🎓 Gestión de Estudiantes
- 🔄 Préstamos y Devoluciones
- 📊 Reportes y Estadísticas
- 👤 Administración de Usuarios

## Credenciales por defecto
- **Admin**: admin@utpacífico.edu / Admin123!
- **Bibliotecario**: mgonzalez@utpacifico.edu / Admin123!
