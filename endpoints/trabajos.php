<?php
// GET /trabajos - Obtener todos los trabajos con filtros
if ($request_method === 'GET' && !$id) {
    try {
        // Filtros disponibles
        $tipo = $_GET['tipo'] ?? null;
        $categoria = $_GET['categoria'] ?? null;
        $ciudad = $_GET['ciudad'] ?? null;
        $titulo = $_GET['titulo'] ?? null;
        $id_usuario = $_GET['id_usuario'] ?? null;
        
        $query = "SELECT t.*, u.nombre as empresa_nombre, u.telefono as empresa_telefono,
                  c.nombre as categoria_nombre,
                  GROUP_CONCAT(i.ruta_imagen) as imagenes
                  FROM trabajos t
                  LEFT JOIN usuarios u ON t.id_usuario = u.id_usuario
                  LEFT JOIN categorias_trabajo c ON t.id_categoria = c.id_categoria
                  LEFT JOIN imagenes_trabajo i ON t.id_trabajo = i.id_trabajo
                  WHERE 1=1";
        
        if ($tipo) {
            $query .= " AND t.tipo = :tipo";
        }
        if ($categoria) {
            $query .= " AND t.id_categoria = :categoria";
        }
        if ($ciudad) {
            $query .= " AND t.ubicacion LIKE :ciudad";
        }
        if ($titulo) {
            $query .= " AND (t.titulo LIKE :titulo OR t.descripcion LIKE :titulo)";
        }
        if ($id_usuario) {
            $query .= " AND t.id_usuario = :id_usuario";
        }
        
        $query .= " GROUP BY t.id_trabajo ORDER BY t.fecha_publicacion DESC";
        
        $stmt = $db->prepare($query);
        
        if ($tipo) $stmt->bindParam(':tipo', $tipo);
        if ($categoria) $stmt->bindParam(':categoria', $categoria);
        if ($ciudad) {
            $ciudad_like = "%$ciudad%";
            $stmt->bindParam(':ciudad', $ciudad_like);
        }
        if ($titulo) {
            $titulo_like = "%$titulo%";
            $stmt->bindParam(':titulo', $titulo_like);
        }
        if ($id_usuario) {
            $stmt->bindParam(':id_usuario', $id_usuario);
        }
        
        $stmt->execute();
        $trabajos = $stmt->fetchAll();
        
        // Convertir imagenes de string a array
        foreach ($trabajos as &$trabajo) {
            $trabajo['imagenes'] = $trabajo['imagenes'] ? explode(',', $trabajo['imagenes']) : [];
        }
        
        sendResponse([
            'success' => true,
            'data' => $trabajos,
            'total' => count($trabajos)
        ]);
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// GET /trabajos/{id} - Obtener un trabajo específico
if ($request_method === 'GET' && $id) {
    try {
        $query = "SELECT t.*, u.nombre as empresa_nombre, u.telefono as empresa_telefono,
                  u.correo as empresa_correo, c.nombre as categoria_nombre
                  FROM trabajos t
                  LEFT JOIN usuarios u ON t.id_usuario = u.id_usuario
                  LEFT JOIN categorias_trabajo c ON t.id_categoria = c.id_categoria
                  WHERE t.id_trabajo = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $trabajo = $stmt->fetch();
        
        if ($trabajo) {
            // Obtener imágenes
            $query_img = "SELECT ruta_imagen FROM imagenes_trabajo WHERE id_trabajo = :id";
            $stmt_img = $db->prepare($query_img);
            $stmt_img->bindParam(':id', $id);
            $stmt_img->execute();
            $trabajo['imagenes'] = $stmt_img->fetchAll(PDO::FETCH_COLUMN);
            
            sendResponse([
                'success' => true,
                'data' => $trabajo
            ]);
        } else {
            sendResponse([
                'success' => false,
                'message' => 'Trabajo no encontrado'
            ], 404);
        }
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// POST /trabajos - Crear nuevo trabajo
if ($request_method === 'POST') {
    try {
        $data = getJsonInput();
        
        $query = "INSERT INTO trabajos (id_usuario, titulo, descripcion, id_categoria, ubicacion, tipo) 
                  VALUES (:id_usuario, :titulo, :descripcion, :id_categoria, :ubicacion, :tipo)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id_usuario', $data['id_usuario']);
        $stmt->bindParam(':titulo', $data['titulo']);
        $stmt->bindParam(':descripcion', $data['descripcion']);
        $stmt->bindParam(':id_categoria', $data['id_categoria']);
        $stmt->bindParam(':ubicacion', $data['ubicacion']);
        $stmt->bindParam(':tipo', $data['tipo']);
        
        if ($stmt->execute()) {
            $trabajo_id = $db->lastInsertId();
            
            // Insertar imágenes si existen
            if (isset($data['imagenes']) && is_array($data['imagenes'])) {
                $query_img = "INSERT INTO imagenes_trabajo (id_trabajo, ruta_imagen) VALUES (:id_trabajo, :ruta)";
                $stmt_img = $db->prepare($query_img);
                
                foreach ($data['imagenes'] as $imagen) {
                    $stmt_img->bindParam(':id_trabajo', $trabajo_id);
                    $stmt_img->bindParam(':ruta', $imagen);
                    $stmt_img->execute();
                }
            }
            
            sendResponse([
                'success' => true,
                'message' => 'Trabajo publicado exitosamente',
                'data' => ['id_trabajo' => $trabajo_id]
            ], 201);
        }
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

// DELETE /trabajos/{id} - Eliminar trabajo
if ($request_method === 'DELETE' && $id) {
    try {
        $query = "DELETE FROM trabajos WHERE id_trabajo = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            sendResponse([
                'success' => true,
                'message' => 'Trabajo eliminado exitosamente'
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