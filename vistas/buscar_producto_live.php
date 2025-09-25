<?php
// buscar_producto_live.php
require '../includes/db.php';
header('Content-Type: application/json');

$resultados = [];
$query = isset($_GET['query']) ? $_GET['query'] : '';

if (!empty($query)) {
    // Usamos el operador LIKE para buscar coincidencias parciales por nombre y código de barras
    $search_term = "%" . $query . "%";
    
    // Preparar la consulta
    $stmt = $conn->prepare("SELECT id, nombre, precio_venta FROM productos WHERE nombre LIKE ? OR codigo_barra LIKE ? LIMIT 10");
    
    if ($stmt) {
        $stmt->bind_param("ss", $search_term, $search_term);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($producto = $result->fetch_assoc()) {
            $resultados[] = $producto;
        }
        $stmt->close();
    }
}

// Devuelve los resultados en formato JSON
echo json_encode($resultados);

$conn->close();
?>