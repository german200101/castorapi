<?php
// GET /chat/{id_usuario} - Obtener conversaciones de un usuario
if ($request_method === 'GET' && $id) {
    try {
        $id_otro_usuario = $_GET['con'] ?? null;
        $buscar = $_GET['buscar'] ?? null;
        $no_leidos = $_GET['no_leidos'] ?? null;
        
        if ($id_otro_usuario) {
            // Obtener mensajes entre dos usuarios
            $query = "SELECT c.*, 
                      u1.nombre as emisor_nombre,
                      u2.nombre as receptor_nombre
                      FROM chat c
                      JOIN usuarios u1 ON c.id_usuario_emisor = u1.id_usuario
                      JOIN usuarios u2 ON c.id_usuario_receptor = u2.id_usuario
                      WHERE (c.id_usuario_emisor = :id AND c.id_usuario_receptor = :otro)
                      OR (c.id_usuario_emisor = :otro AND c.id_usuario_receptor = :id)";
            
            if ($buscar) {
                $query .= " AND c.mensaje LIKE :buscar";
            }
            if ($no_leidos) {
                $query .= " AND c.leido = FALSE AND c.id_usuario_receptor = :id";
            }
            
            $query .= " ORDER BY c.fecha_envio ASC";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':otro', $id_otro_usuario);
            
            if ($buscar) {
                $buscar_like = "%$buscar%";
                $stmt->bindParam(':buscar', $buscar_like);
            }
            
            $stmt->execute();
        } else {
            // Obtener lista de conversaciones
            $query = "SELECT DISTINCT 
                      CASE 
                        WHEN c.id_usuario_emisor = :id THEN c.id_usuario_receptor
                        ELSE c.id_usuario_emisor
                      END as id_contacto,
                      u.nombre as contacto_nombre,
                      (SELECT mensaje FROM chat 
                       WHERE (id_usuario_emisor = :id AND id_usuario_receptor = id_contacto)
                       OR (id_usuario_emisor = id_contacto AND id_usuario_receptor = :id)
                       ORDER BY fecha_envio DESC LIMIT 1) as ultimo_mensaje,
                      (SELECT fecha_envio FROM chat 
                       WHERE (id_usuario_emisor = :id AND id_usuario_receptor = id_contacto)
                       OR (id_usuario_emisor = id_contacto AND id_usuario_receptor = :id)
                       ORDER BY fecha_envio DESC LIMIT 1) as fecha_ultimo_mensaje
                      FROM chat c
                      JOIN usuarios u ON u.id_usuario = CASE 
                        WHEN c.id_usuario_emisor = :id THEN c.id_usuario_receptor
                        ELSE c.id_usuario_emisor
                      END
                      WHERE c.id_usuario_emisor = :id OR c.id_usuario_receptor = :id
                      ORDER BY fecha_ultimo_mensaje DESC";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
        }
        
        $mensajes = $stmt->fetchAll();
        
        sendResponse([
            'success' => true,
            'data' => $mensajes
        ]);
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// POST /chat - Enviar mensaje
if ($request_method === 'POST') {
    try {
        $data = getJsonInput();
        
        $query = "INSERT INTO chat (id_usuario_emisor, id_usuario_receptor, mensaje) 
                  VALUES (:emisor, :receptor, :mensaje)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':emisor', $data['id_usuario_emisor']);
        $stmt->bindParam(':receptor', $data['id_usuario_receptor']);
        $stmt->bindParam(':mensaje', $data['mensaje']);
        
        if ($stmt->execute()) {
            sendResponse([
                'success' => true,
                'message' => 'Mensaje enviado',
                'data' => ['id_chat' => $db->lastInsertId()]
            ], 201);
        }
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// PUT /chat/{id} - Marcar mensaje como leído
if ($request_method === 'PUT' && $id) {
    try {
        $query = "UPDATE chat SET leido = TRUE WHERE id_chat = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            sendResponse([
                'success' => true,
                'message' => 'Mensaje marcado como leído'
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