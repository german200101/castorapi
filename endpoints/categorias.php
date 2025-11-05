<?php
// GET /categorias - Obtener todas las categorías
if ($request_method === 'GET') {
    try {
        $nombre = $_GET['nombre'] ?? null;
        
        $query = "SELECT * FROM categorias_trabajo WHERE 1=1";
        
        if ($nombre) {
            $query .= " AND nombre LIKE :nombre";
        }
        
        $query .= " ORDER BY nombre";
        
        $stmt = $db->prepare($query);
        
        if ($nombre) {
            $nombre_like = "%$nombre%";
            $stmt->bindParam(':nombre', $nombre_like);
        }
        
        $stmt->execute();
        $categorias = $stmt->fetchAll();
        
        sendResponse([
            'success' => true,
            'data' => $categorias,
            'total' => count($categorias)
        ]);
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}
?>