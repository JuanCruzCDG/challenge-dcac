# Challenge DCAC - Gestión de Productos

Implementación del challenge PHP: API REST en PHP nativo (MVC/arquitectura limpia) + MySQL + frontend HTML/CSS/JS, orquestado con Docker Compose. El backend sirve la API y también el frontend.

## Stack

- PHP 8.2 + Apache (`php:8.2-apache`)
- MySQL 8.4
- PDO con consultas preparadas
- Frontend HTML/CSS/JS puro, servido desde `backend/public/`
- Docker / Docker Compose

## Estructura

```text
backend/
  database/
    init.sql
  public/
    app.html
    css/
      styles.css
    js/
      app.js
    index.php
    .htaccess
  src/
    Config/
      Database.php
      Env.php
    Core/
      ApiException.php
      Autoloader.php
      Request.php
      Response.php
      Router.php
    Entity/
      Product.php
    Repository/
      ProductRepository.php
    Service/
      ProductService.php
    Controller/
      ProductController.php
    Routes/
      api.php
  Dockerfile
docker-compose.yml
README.md
```

## Requisitos

- Docker Desktop / Docker Engine con Docker Compose v2
- Puertos disponibles en el host: `7777` (app) y `5001` (MySQL)

## Configuración

### Variables de entorno

El backend toma configuración por variables de entorno. `docker-compose.yml` ya define valores por defecto, por lo que la aplicación levanta sin pasos adicionales.

| Variable | Valor por defecto | Descripción |
|---|---:|---|
| `APP_DEBUG` | `false` | Muestra detalle de errores internos en respuestas JSON |
| `DB_HOST` | `db` | Host MySQL dentro de Docker |
| `DB_PORT` | `3306` | Puerto MySQL dentro de Docker |
| `DB_NAME` | `productos_db` | Base de datos |
| `DB_USER` | `app` | Usuario MySQL |
| `DB_PASS` | `app` | Password MySQL |
| `DB_CHARSET` | `utf8mb4` | Charset de conexión PDO |
| `PRECIO_USD` | `1200` | Cotización USD usada para calcular `precio_usd` |

`PRECIO_USD` es la variable solicitada por el challenge. Se utiliza en `backend/src/Service/ProductService.php` para calcular:

```text
precio_usd = precio / PRECIO_USD
```

El valor no se persiste en la base; se calcula al responder la API.

Para cambiarlo, se puede editar `docker-compose.yml` o exportar la variable antes de levantar:

```bash
PRECIO_USD=1350 docker compose up --build -d
```

En PowerShell:

```powershell
$env:PRECIO_USD="1350"; docker compose up --build -d
```

También existe `backend/.env.example` como referencia. El backend carga `backend/.env` si está presente, pero las variables ya definidas en el entorno tienen prioridad.

## Levantar la aplicación

Desde la raíz del proyecto:

```bash
docker compose up --build -d
```

Verificar estado:

```bash
docker compose ps
```

Estado esperado:

- `challenge_backend` en `0.0.0.0:7777->80/tcp`
- `challenge_db` en `0.0.0.0:5001->3306/tcp` y estado `healthy`

Ver logs si hace falta:

```bash
docker compose logs backend --tail=100
docker compose logs db --tail=100
```

## Probar la aplicación

### Frontend

Abrir en el navegador:

```text
http://localhost:7777
```

El frontend se sirve desde el propio backend. Desde la UI se puede:

- Listar productos
- Crear producto
- Editar producto
- Eliminar producto
- Ver precio en ARS y USD (USD calculado por la API con `PRECIO_USD`)

El campo “URL API” apunta por defecto al mismo origen (`http://localhost:7777`).

### API

Base URL: `http://localhost:7777`

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/productos` | Lista productos con `precio` y `precio_usd` |
| GET | `/productos/{id}` | Detalle de producto |
| POST | `/productos` | Crea producto |
| PUT | `/productos/{id}` | Actualiza producto |
| DELETE | `/productos/{id}` | Elimina producto |

#### Ejemplos curl

Listar:

```bash
curl http://localhost:7777/productos
```

Detalle:

```bash
curl http://localhost:7777/productos/1
```

Crear:

```bash
curl -X POST http://localhost:7777/productos \
  -H "Content-Type: application/json" \
  -d '{"nombre":"Toro de prueba","descripcion":"Animal de prueba","precio":2500000.00}'
```

Actualizar:

```bash
curl -X PUT http://localhost:7777/productos/1 \
  -H "Content-Type: application/json" \
  -d '{"nombre":"Vaca Holando-Argentina Premium","descripcion":"Vaca lechera de alta producción","precio":1900000.00}'
```

Eliminar:

```bash
curl -X DELETE http://localhost:7777/productos/1
```

## Formato de respuesta

Éxito:

```json
{
  "data": {
    "id": 1,
    "nombre": "Vaca Holando-Argentina",
    "descripcion": "Vaca lechera de alta producción, 5 años, 650 kg, apta para tambo.",
    "precio": 1850000,
    "precio_usd": 1541.67,
    "created_at": "2026-01-01 12:00:00",
    "updated_at": "2026-01-01 12:00:00"
  }
}
```

Error:

```json
{
  "error": "Validation failed",
  "details": {
    "precio": "precio must be greater than 0"
  }
}
```

## Datos de prueba

`backend/database/init.sql` crea la base `productos_db`, la tabla `productos` y carga datos mock para probar la UI y la API.

El script de inicialización de MySQL se ejecuta solo la primera vez que se crea el volumen. Para recargar los datos mock desde cero:

```bash
docker compose down -v
docker compose up --build -d
```

`-v` elimina el volumen de datos MySQL. Usarlo solo si se quiere resetear la base.

## Reset / limpieza

Detener contenedores:

```bash
docker compose down
```

Detener y borrar volumen de DB:

```bash
docker compose down -v
```

## Notas de implementación

- **MVC/clean layering**: Controller maneja HTTP; Service valida reglas y calcula USD; Repository ejecuta SQL con PDO preparado; Entity modela el dominio.
- **Seguridad SQL**: todas las operaciones usan consultas preparadas.
- **Conversión USD**: calculada en backend con `PRECIO_USD`; no se guarda en DB.
- **Errores**: respuestas JSON con códigos HTTP apropiados (`400`, `404`, `405`, `422`, `500`).
- **UTF-8**: DB/tabla en `utf8mb4`, conexión PDO con charset `utf8mb4`, respuestas con `charset=utf-8`.
- **Frontend servido por backend**: al entrar a `http://localhost:7777` se carga la UI; no hace falta servidor estático aparte.
