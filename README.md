# API REST Castor - Documentación

API REST para aplicación móvil de trabajos/empleos.

## Configuración

1. Importa el archivo [castorapi.db](cci:7://file:///c:/xampp/htdocs/castorapi/castorapi.db:0:0-0:0) en tu MySQL
2. Configura las credenciales en `database.php`
3. Accede a la API desde: `http://localhost/castorapi/api.php/`

## Endpoints Disponibles

### Ciudades
- `GET /ciudades` - Obtener todas las ciudades

### Categorías
- `GET /categorias` - Obtener todas las categorías de trabajo

### Usuarios
- `POST /usuarios/registro` - Registrar nuevo usuario
- `POST /usuarios/login` - Iniciar sesión
- `GET /usuarios/{id}` - Obtener perfil de usuario
- `PUT /usuarios/{id}` - Actualizar perfil

### Trabajos
- `GET /trabajos` - Obtener todos los trabajos (filtros: ?tipo=emergencia&categoria=3&ciudad=Salvador)
- `GET /trabajos/{id}` - Obtener trabajo específico
- `POST /trabajos` - Publicar nuevo trabajo
- `DELETE /trabajos/{id}` - Eliminar trabajo

### Postulaciones
- `GET /postulaciones/trabajo/{id}` - Obtener postulaciones de un trabajo
- `GET /postulaciones/usuario/{id}` - Obtener postulaciones de un usuario
- `POST /postulaciones` - Postularse a un trabajo

### Chat
- `GET /chat/{id_usuario}` - Obtener conversaciones
- `GET /chat/{id_usuario}?con={otro_id}` - Obtener mensajes con otro usuario
- `POST /chat` - Enviar mensaje
- `PUT /chat/{id}` - Marcar mensaje como leído

### Notificaciones
- `GET /notificaciones/{id_usuario}` - Obtener notificaciones (filtro: ?estado=activa