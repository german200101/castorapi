<?php
// GET /ciudades - Obtener todas las ciudades
if ($request_method === 'GET') {
    try {
        $nombre = $_GET['nombre'] ?? null;
        
        $query = "SELECT * FROM ciudades WHERE 1=1";
        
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
        $ciudades = $stmt->fetchAll();
        
        sendResponse([
            'success' => true,
            'data' => $ciudades,
            'total' => count($ciudades)
        ]);
    } catch(PDOException $e) {
        sendResponse([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}
?>