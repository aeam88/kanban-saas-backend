# Kanban SaaS (Trello-Lite) API

[![Laravel](https://img.shields.io/badge/Laravel-v13.0+-FF2D20?style=flat-square&logo=laravel)](https://laravel.com)
[![Sanctum](https://img.shields.io/badge/Sanctum-Auth-blue?style=flat-square)](https://laravel.com/docs/sanctum)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Managed-336791?style=flat-square&logo=postgresql)](https://www.postgresql.org/)
[![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?style=flat-square&logo=docker)](https://www.docker.com/)
[![CI](https://github.com/aeam88/kanban-saas-backend/actions/workflows/ci.yml/badge.svg)](https://github.com/aeam88/kanban-saas-backend/actions/workflows/ci.yml)

API profesional de tableros Kanban multi-tenant construida con Laravel. Este proyecto entrega una base sólida para crear aplicaciones SaaS tipo Trello, con workspaces, proyectos, movimiento de tareas en tiempo real y políticas de autorización estrictas.

- **Mira el Frontend de este proyecto**: [Lo quiero ver](https://github.com/aeam88/kanban-saas-frontend)

- **📚 Documentación de la API**: [Docs interactivos](https://kanban-saas-backend.onrender.com/docs/api) · [Especificación OpenAPI (JSON)](https://kanban-saas-backend.onrender.com/docs/api.json)


## 🚀 Características principales

- **Multi-tenancy**: datos estrictamente separados por Workspaces. Los usuarios pueden pertenecer a varios workspaces con distintos roles.
- **Gestión de proyectos**: organiza el trabajo en proyectos y tableros (columnas kanban).
- **Gestión de tareas**: tareas con soporte de arrastrar y soltar, con posiciones, asignaciones y fechas límite.
- **Eventos en tiempo real**: transmite eventos `TaskMoved` para actualizaciones en vivo en el frontend.
- **Autorización robusta**: Policies granulares que garantizan que cada usuario solo acceda a los datos que le corresponde.
- **Autenticación con Sanctum**: autenticación segura para API y SPA.
- **Entorno con Docker**: listo para ejecutar con Docker Compose (PostgreSQL).

## 🛠️ Stack tecnológico

- **Backend**: Laravel 13
- **Autenticación**: Laravel Sanctum
- **Base de datos**: PostgreSQL 14
- **Tiempo real**: Laravel Reverb / Events
- **Desarrollo**: Docker Compose, Vite

## 🗄️ Esquema de base de datos

La arquitectura sigue una estructura jerárquica para soportar el multi-tenancy de un SaaS:

- **Users (usuarios)**: autenticación e identidad.
- **Workspaces**: el contenedor de inquilino de más alto nivel.
- **WorkspaceUser (tabla pivote)**: gestiona la membresía del workspace y los roles (`admin`, `member`).
- **Projects**: asociados a un workspace.
- **Boards**: columnas kanban dentro de un proyecto (por ejemplo, "Por hacer", "En proceso", "Terminado").
- **Tasks**: unidades de trabajo con ordenamiento por posición.
- **Comments**: comentarios colaborativos sobre las tareas.

## 🏁 Para empezar

### Requisitos previos

- PHP 8.3+
- Composer
- Docker y Docker Compose
- Node.js y NPM

### Instalación

1. **Clona el repositorio**:
   ```bash
   git clone <repository-url>
   cd kanban-saas
   ```

2. **Instala las dependencias**:
   ```bash
   composer install
   npm install
   ```

3. **Configura el entorno**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Levanta la base de datos**:
   ```bash
   docker compose up -d db
   ```

5. **Ejecuta las migraciones**:
   ```bash
   php artisan migrate
   ```

6. **Inicia el servidor de desarrollo**:
   ```bash
   composer run dev
   ```

## 🧪 Tests y CI

La API cuenta con una suite de tests (PHPUnit) que cubre todos los endpoints
(autenticación, workspaces, proyectos, tableros, tareas, comentarios y los
endpoints de documentación), junto con sus políticas de autorización.

```bash
php artisan test        # ejecuta toda la suite (63 tests)
vendor/bin/pint         # corrige el estilo del código
vendor/bin/pint --test  # revisa el estilo sin modificar archivos
```

Detalles:

- **Base de datos**: los tests corren contra una base SQLite en memoria
  (`phpunit.xml` define `DB_CONNECTION=sqlite` + `:memory:`), así que no
  necesitas un servidor de PostgreSQL ni en local ni en CI. `RefreshDatabase`
  migra un esquema nuevo para cada test.
- **Autenticación**: las peticiones usan tokens bearer reales de Sanctum
  (`$this->tokenFor($user)`), de modo que el middleware `auth:sanctum` y las
  policies se ejercitan exactamente igual que en producción.
- **CI**: [GitHub Actions](.github/workflows/ci.yml) corre en cada push a `main`
  y en los pull requests, realizando tres chequeos:
  1. `vendor/bin/pint --test` — estilo del código,
  2. `php artisan test` — la suite completa,
  3. `php artisan scramble:analyze` — verifica que la especificación OpenAPI
     siga generándose sin problemas (corre contra una base SQLite desechable ya
     migrada, ya que la inferencia de tipos de Scramble consulta el esquema).

## 📚 Documentación de la API

La especificación **OpenAPI 3.1** se genera automáticamente desde el código con
[Scramble](https://scramble.dedoc.co/) (no hay un archivo de spec manual que
mantener) y la sirve la misma API:

| Recurso | URL |
|---------|-----|
| Documentación interactiva (Stoplight Elements) | https://kanban-saas-backend.onrender.com/docs/api |
| Especificación OpenAPI (JSON) | https://kanban-saas-backend.onrender.com/docs/api.json |

Notas:

- Ambos endpoints son públicos y siempre están sincronizados con el último código desplegado.
- Las peticiones de "Try it" usan por defecto el servidor de **Producción**; cambia a
  **Local** en el selector de servidores cuando desarrollas con `php artisan serve`.
- Los endpoints se documentan con PHPDoc en los métodos de los controladores
  (`summary` + `description`), los cuerpos de petición y los esquemas se infieren
  de las reglas de validación y de los tipos de retorno, y las rutas con
  `auth:sanctum` reciben automáticamente la seguridad `bearerAuth`.

### Regenerar / revisar la documentación

```bash
php artisan scramble:analyze   # informa problemas de documentación
php artisan scramble:cache     # guarda la spec en caché (se ejecuta solo en el deploy)
php artisan scramble:clear     # invalida la spec en caché
php artisan scramble:export    # exporta la spec a api.json (ignorado por git)
```

## 📡 Endpoints de la API

### Autenticación
| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `POST` | `/api/register` | Registrar un nuevo usuario |
| `POST` | `/api/login` | Autenticarse y obtener un token |
| `GET`  | `/api/me` | Obtener la información del usuario actual |
| `POST` | `/api/logout` | Revocar el token actual |

### Workspaces
| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET`  | `/api/workspaces` | Listar todos los workspaces del usuario |
| `POST` | `/api/workspaces` | Crear un nuevo workspace |
| `GET`  | `/api/workspaces/{id}` | Ver los detalles del workspace |
| `DELETE`| `/api/workspaces/{id}` | Eliminar un workspace |
| `POST` | `/api/workspaces/{id}/invite` | Invitar a un usuario por email |

### Proyectos
| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET`  | `/api/workspaces/{id}/projects` | Listar los proyectos del workspace |
| `POST` | `/api/projects` | Crear un proyecto |
| `GET`  | `/api/projects/{id}/board` | Obtener la vista completa del tablero (columnas y tareas) |
| `PUT`  | `/api/projects/{id}` | Actualizar los datos del proyecto |
| `DELETE`| `/api/projects/{id}` | Eliminar un proyecto |

### Tableros (columnas)
| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET`  | `/api/projects/{id}/boards` | Listar las columnas de un proyecto |
| `POST` | `/api/boards` | Crear una nueva columna |
| `PUT`  | `/api/boards/reorder` | Reordenar las columnas del proyecto |
| `DELETE`| `/api/boards/{id}` | Eliminar una columna |

### Tareas y comentarios
| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET`  | `/api/boards/{id}/tasks` | Listar las tareas de una columna |
| `POST` | `/api/tasks` | Crear una tarea |
| `PUT`  | `/api/tasks/{id}` | Actualizar los datos de la tarea |
| `PATCH`| `/api/tasks/{id}/move` | Mover una tarea (reordenar / cambiar de tablero) |
| `DELETE`| `/api/tasks/{id}` | Eliminar una tarea |
| `POST` | `/api/tasks/{id}/comments` | Agregar un comentario a una tarea |

## 💡 Lógica principal

### Reindexación al arrastrar y soltar
Para garantizar un orden consistente entre columnas, usamos un sistema de
posición (`position`) basado en enteros. Cuando una tarea se mueve, el backend
actualiza su `board_id` y su `position`.

### Lógica de autorización
Cada petición pasa por las **Laravel Policies**. Por ejemplo, un usuario solo
puede ver un proyecto si es miembro del workspace al que pertenece:

```php
public function view(User $user, Project $project)
{
    return $project->workspace->users->contains($user);
}
```

## 🎬 Video

https://github.com/user-attachments/assets/8620ef56-0216-4100-9eeb-e636e7e0a9be


## 📄 Licencia

Código disponible para revisión; todos los derechos reservados.

El código fuente se comparte únicamente con fines de evaluación y revisión. No está permitido copiarlo, modificarlo, desplegarlo ni distribuirlo sin el consentimiento expreso del autor.
