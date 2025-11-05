<?php
// GET /postulaciones/trabajo/{id} - Obtener postulaciones de un trabajo
if ($request_method === 'GET' && $id === 'trabajo' && isset($segments[2])) {
    try {
        $id_trabajo = $segments[2];
        
        $query = "SELECT p.*, u.nombre, u.apellido, u.correo, u.telefono
                  FROM postulaciones p
                  JOIN usuarios u ON p.id_usuario = u.id_usuario
                  WHERE p.id_trabajo = :id_trabajo
                  ORDER BY p.fecha_postulacion DESC";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id_trabajo', $id_trabajo);
        $stmt->execute();
        
        $postulaciones = $stmt->fetchAll();
        
        sendResponse([
            'success' => true,
            'data' => $postulaciones,
            'total' => count($postulaciones)
        ]);
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// GET /postulaciones/usuario/{id} - Obtener postulaciones de un usuario
if ($request_method === 'GET' && $id === 'usuario' && isset($segments[2])) {
    try {
        $id_usuario = $segments[2];
        
        $query = "SELECT p.*, t.titulo, t.descripcion, t.ubicacion, t.tipo,
                  u.nombre as empresa_nombre
                  FROM postulaciones p
                  JOIN trabajos t ON p.id_trabajo = t.id_trabajo
                  JOIN usuarios u ON t.id_usuario = u.id_usuario
                  WHERE p.id_usuario = :id_usuario
                  ORDER BY p.fecha_postulacion DESC";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id_usuario', $id_usuario);
        $stmt->execute();
        
        $postulaciones = $stmt->fetchAll();
        
        sendResponse([
            'success' => true,
            'data' => $postulaciones,
            'total' => count($postulaciones)
        ]);
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// POST /postulaciones - Crear nueva postulación
if ($request_method === 'POST') {
    try {
        $data = getJsonInput();
        
        // Verificar si ya existe la postulación
        $query_check = "SELECT * FROM postulaciones WHERE id_trabajo = :id_trabajo AND id_usuario = :id_usuario";
        $stmt_check = $db->prepare($query_check);
        $stmt_check->bindParam(':id_trabajo', $data['id_trabajo']);
        $stmt_check->bindParam(':id_usuario', $data['id_usuario']);
        $stmt_check->execute();
        
        if ($stmt_check->rowCount() > 0) {
            sendResponse([
                'success' => false,
                'message' => 'Ya te has postulado a este trabajo'
            ], 400);
        }
        
        $query = "INSERT INTO postulaciones (id_trabajo, id_usuario) VALUES (:id_trabajo, :id_usuario)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id_trabajo', $data['id_trabajo']);
        $stmt->bindParam(':id_usuario', $data['id_usuario']);
        
        if ($stmt->execute()) {
            sendResponse([
                'success' => true,
                'message' => 'Postulación enviada exitosamente',
                'data' => ['id_postulacion' => $db->lastInsertId()]
            ], 201);
        }
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}
?>