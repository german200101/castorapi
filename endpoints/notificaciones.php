<?php
// GET /notificaciones/{id_usuario} - Obtener notificaciones de un usuario
if ($request_method === 'GET' && $id) {
    try {
        $estado = $_GET['estado'] ?? null;
        $buscar = $_GET['buscar'] ?? null;
        
        $query = "SELECT * FROM notificaciones WHERE id_usuario = :id";
        
        if ($estado) {
            $query .= " AND estado = :estado";
        }
        if ($buscar) {
            $query .= " AND (titulo LIKE :buscar OR mensaje LIKE :buscar)";
        }
        
        $query .= " ORDER BY fecha DESC";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($estado) {
            $stmt->bindParam(':estado', $estado);
        }
        if ($buscar) {
            $buscar_like = "%$buscar%";
            $stmt->bindParam(':buscar', $buscar_like);
        }
        
        $stmt->execute();
        $notificaciones = $stmt->fetchAll();
        
        sendResponse([
            'success' => true,
            'data' => $notificaciones,
            'total' => count($notificaciones)
        ]);
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// POST /notificaciones - Crear notificación
if ($request_method === 'POST') {
    try {
        $data = getJsonInput();
        
        $query = "INSERT INTO notificaciones (id_usuario, titulo, mensaje) 
                  VALUES (:id_usuario, :titulo, :mensaje)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id_usuario', $data['id_usuario']);
        $stmt->bindParam(':titulo', $data['titulo']);
        $stmt->bindParam(':mensaje', $data['mensaje']);
        
        if ($stmt->execute()) {
            sendResponse([
                'success' => true,
                'message' => 'Notificación creada',
                'data' => ['id_notificacion' => $db->lastInsertId()]
            ], 201);
        }
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// PUT /notificaciones/{id} - Marcar notificación como vista
if ($request_method === 'PUT' && $id) {
    try {
        $query = "UPDATE notificaciones SET estado = 'vista' WHERE id_notificacion = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            sendResponse([
                'success' => true,
                'message' => 'Notificación marcada como vista'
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