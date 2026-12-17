# Turnoges

Aplicación web para la gestión personal de turnos de trabajo, cálculo de horas, registro de cambios con compañeros, informes en PDF/Excel y administración de usuarios.

## Requisitos

- PHP 8.4+
- Composer
- Node.js y npm
- MySQL / MariaDB (o SQLite para desarrollo local)

## Instalación local

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

## Pruebas

```bash
php artisan test
```
