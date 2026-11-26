# Paz y Salvos

Aplicacion MVC en Laravel con PostgreSQL y un servicio FastAPI para procesar
firmas, evidencias fotograficas y PDFs.

## Conectar PostgreSQL

1. En pgAdmin, selecciona explícitamente la base `paz_salvos` en el árbol del
   servidor y abre Query Tool desde esa base (no desde `postgres`). Confirma
   con `SELECT current_database();` que el resultado sea `paz_salvos`.
2. Ejecuta `database/schema.sql`. El archivo es SQL para pgAdmin; no usa
   comandos propios de `psql`.
3. Ejecuta `database/seed_admin.sql` en la misma base para crear el usuario
   inicial.
4. Define contrasenas seguras para `paz_php_login` y `paz_python_login` y
   colocalas en los `.env` locales correspondientes. No compartas ni subas esos
   archivos al repositorio.
5. Usa el mismo valor secreto en `EVIDENCE_API_TOKEN` (Laravel) y
   `SERVICE_TOKEN` (FastAPI).

La aplicacion utiliza los roles de base de datos `paz_salvos_php` y
`paz_salvos_python`, con permisos diferentes. Laravel no necesita ejecutar
migraciones: el esquema de negocio se administra con el SQL de `database/`.
No ejecutes `php artisan migrate` para este esquema.

## Laravel

Desde `C:\Paz_salvos\backend`:

```powershell
composer install
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=8000
```

La pagina de acceso se abre en http://127.0.0.1:8000/login.

## Servicio de evidencias

Desde `C:\Paz_salvos\services\evidence_api`:

```powershell
python -m venv .venv
.\.venv\Scripts\Activate.ps1
pip install -r requirements.txt
uvicorn app.main:app --reload --host=127.0.0.1 --port=8001
```

La documentacion interactiva de la API queda en http://127.0.0.1:8001/docs.
Los archivos se guardan bajo `C:\Paz_salvos\data\evidence`; conserva esta
carpeta privada y fuera del repositorio.

## Primer acceso

El script `database/seed_admin.sql` crea `admin@empresa.local` con la clave
temporal `Cambiar123!`. Cambiala antes de usar el sistema.
