<?php
// GET /usuarios - Obtener todos los usuarios con filtros opcionales
if ($request_method === 'GET' && !$id) {
    try {
        // Obtener parámetros de búsqueda
        $nombre = $_GET['nombre'] ?? null;
        $correo = $_GET['correo'] ?? null;
        $tipo = $_GET['tipo'] ?? null;
        $ciudad_id = $_GET['ciudad_id'] ?? null;
        
        $query = "SELECT u.id_usuario, u.tipo, u.nombre, u.apellido, u.correo, u.telefono, 
                  c.nombre as ciudad_nombre, u.ciudad_id, u.fecha_registro
                  FROM usuarios u 
                  LEFT JOIN ciudades c ON u.ciudad_id = c.id_ciudad 
                  WHERE 1=1";
        
        // Agregar filtros dinámicamente
        if ($nombre) {
            $query .= " AND (u.nombre LIKE :nombre OR u.apellido LIKE :nombre)";
        }
        if ($correo) {
            $query .= " AND u.correo LIKE :correo";
        }
        if ($tipo) {
            $query .= " AND u.tipo = :tipo";
        }
        if ($ciudad_id) {
            $query .= " AND u.ciudad_id = :ciudad_id";
        }
        
        $query .= " ORDER BY u.fecha_registro DESC";
        
        $stmt = $db->prepare($query);
        
        // Vincular parámetros
        if ($nombre) {
            $nombre_like = "%$nombre%";
            $stmt->bindParam(':nombre', $nombre_like);
        }
        if ($correo) {
            $correo_like = "%$correo%";
            $stmt->bindParam(':correo', $correo_like);
        }
        if ($tipo) {
            $stmt->bindParam(':tipo', $tipo);
        }
        if ($ciudad_id) {
            $stmt->bindParam(':ciudad_id', $ciudad_id);
        }
        
        $stmt->execute();
        $usuarios = $stmt->fetchAll();
        
        sendResponse([
            'success' => true,
            'data' => $usuarios,
            'total' => count($usuarios)
        ]);
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// POST /usuarios/registro - Registrar nuevo usuario
if ($request_method === 'POST' && $id === 'registro') {
    try {
        $data = getJsonInput();
        
        $query = "INSERT INTO usuarios (tipo, nombre, apellido, correo, telefono, contrasena, ciudad_id) 
                  VALUES (:tipo, :nombre, :apellido, :correo, :telefono, :contrasena, :ciudad_id)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':tipo', $data['tipo']);
        $stmt->bindParam(':nombre', $data['nombre']);
        $stmt->bindParam(':apellido', $data['apellido']);
        $stmt->bindParam(':correo', $data['correo']);
        $stmt->bindParam(':telefono', $data['telefono']);
        $hashed_password = password_hash($data['contrasena'], PASSWORD_DEFAULT);
        $stmt->bindParam(':contrasena', $hashed_password);
        $stmt->bindParam(':ciudad_id', $data['ciudad_id']);
        
        if ($stmt->execute()) {
            $usuario_id = $db->lastInsertId();
            
            sendResponse([
                'success' => true,
                'message' => 'Usuario registrado exitosamente',
                'data' => ['id_usuario' => $usuario_id]
            ], 201);
        }
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// POST /usuarios/login - Iniciar sesión
if ($request_method === 'POST' && $id === 'login') {
    try {
        $data = getJsonInput();
        
        $query = "SELECT u.*, c.nombre as ciudad_nombre 
                  FROM usuarios u 
                  LEFT JOIN ciudades c ON u.ciudad_id = c.id_ciudad 
                  WHERE u.correo = :correo";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':correo', $data['correo']);
        $stmt->execute();
        
        $usuario = $stmt->fetch();
        
        if ($usuario && password_verify($data['contrasena'], $usuario['contrasena'])) {
            unset($usuario['contrasena']);
            
            sendResponse([
                'success' => true,
                'message' => 'Login exitoso',
                'data' => $usuario
            ]);
        } else {
            sendResponse([
                'success' => false,
                'message' => 'Credenciales incorrectas'
            ], 401);
        }
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// GET /usuarios/{id} - Obtener perfil de usuario
if ($request_method === 'GET' && $id) {
    try {
        $query = "SELECT u.*, c.nombre as ciudad_nombre 
                  FROM usuarios u 
                  LEFT JOIN ciudades c ON u.ciudad_id = c.id_ciudad 
                  WHERE u.id_usuario = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $usuario = $stmt->fetch();
        
        if ($usuario) {
            unset($usuario['contrasena']);
            
            sendResponse([
                'success' => true,
                'data' => $usuario
            ]);
        } else {
            sendResponse([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// PUT /usuarios/{id} - Actualizar perfil
if ($request_method === 'PUT' && $id) {
    try {
        $data = getJsonInput();
        
        $query = "UPDATE usuarios SET 
                  nombre = :nombre, 
                  apellido = :apellido, 
                  telefono = :telefono, 
                  ciudad_id = :ciudad_id 
                  WHERE id_usuario = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':nombre', $data['nombre']);
        $stmt->bindParam(':apellido', $data['apellido']);
        $stmt->bindParam(':telefono', $data['telefono']);
        $stmt->bindParam(':ciudad_id', $data['ciudad_id']);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            sendResponse([
                'success' => true,
                'message' => 'Perfil actualizado exitosamente'
            ]);
        }
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}
?>