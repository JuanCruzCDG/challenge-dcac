# Challenge DCAC - Gestión de Productos

Implementación del challenge: API REST PHP nativa (MVC/arquitectura limpia) + MySQL + Docker.

## Estructura

```text
backend/
  public/           # Front controller, frontend estático servido por backend
  src/
    Config/
    Core/
    Entity/
    Repository/
    Service/
    Controller/
    Routes/
  database/init.sql
docker-compose.yml
```

## Requisitos

- Docker y Docker Compose

## Configuración

1. Copiar variables de entorno:

```bash
cp backend/.env.example backend/.env
```

2. Ajustar `PRECIO_USD` en `backend/.env` (o en `docker-compose.yml` vía entorno). El backend usa `PRECIO_USD` para calcular `precio_usd = precio / PRECIO_USD`.

## Levantar el entorno

```bash
docker compose up --build -d
```

Servicios:
- Aplicación (frontend + API): `http://localhost:7777`
- MySQL: `localhost:5001`

La base se inicializa con `backend/database/init.sql`.

## Frontend

El frontend es HTML/CSS/JS puro y lo sirve el backend desde `backend/public/`. Al levantar el contenedor del backend, entrá a `http://localhost:7777` y aparece la interfaz.

Desde la interfaz se puede listar, crear, editar y eliminar productos. Los precios en USD se muestran según `precio_usd` devuelto por la API.

## Endpoints

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/productos` | Lista productos con `precio` y `precio_usd` |
| GET | `/productos/{id}` | Detalle de producto |
| POST | `/productos` | Crea producto |
| PUT | `/productos/{id}` | Actualiza producto |
| DELETE | `/productos/{id}` | Elimina producto |

### Ejemplos curl

Crear:

```bash
curl -X POST http://localhost:7777/productos \
  -H "Content-Type: application/json" \
  -d '{"nombre":"Mouse","descripcion":"Mouse inalámbrico","precio":15000.50}'
```

Listar:

```bash
curl http://localhost:7777/productos
```

Detalle:

```bash
curl http://localhost:7777/productos/1
```

Actualizar:

```bash
curl -X PUT http://localhost:7777/productos/1 \
  -H "Content-Type: application/json" \
  -d '{"nombre":"Mouse Pro","descripcion":"Mouse inalámbrico","precio":18000}'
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
    "nombre": "Mouse",
    "descripcion": "Mouse inalámbrico",
    "precio": 15000.5,
    "precio_usd": 12.5,
    "created_at": "2026-01-01 12:00:00",
    "updated_at": "2026-01-01 12:00:00"
  }
}
```

Error:

```json
{
  "error": "Validation failed",
  "details": { "precio": "precio must be greater than 0" }
}
```

## Notas de diseño

- **MVC/clean layering**: Controller maneja HTTP; Service valida/reglas/conversión USD; Repository SQL con PDO preparado; Entity modela dominio.
- **Seguridad DB**: consultas preparadas en todas las operaciones.
- **Conversión USD**: se calcula en `ProductService` usando `PRECIO_USD`, no se persiste en DB.
- **Errores**: `ApiException` + handler JSON; validación retorna `422`, no encontrado `404`.
