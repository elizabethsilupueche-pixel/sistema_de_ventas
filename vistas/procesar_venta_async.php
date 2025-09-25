<?php
// procesar_venta_async.php
session_start();
header('Content-Type: application/json');

require '../includes/db.php';

// Obtiene los datos enviados por JavaScript
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['boleta']) || empty($data['boleta'])) {
    echo json_encode(['success' => false, 'message' => 'No hay productos para procesar.']);
    exit();
}

try {
    // Inicia una transacción para asegurar que todas las operaciones se completen o ninguna
    $conn->begin_transaction();

    $total_compra = 0;
    foreach ($data['boleta'] as $producto) {
        $total_compra += $producto['subtotal'];
    }

    // Inserta la venta principal
    $stmt_venta = $conn->prepare("INSERT INTO ventas (fecha, total_venta) VALUES (NOW(), ?)");
    if (!$stmt_venta) {
        throw new Exception("Error al preparar la consulta de venta: " . $conn->error);
    }
    $stmt_venta->bind_param("d", $total_compra);
    $stmt_venta->execute();
    $id_ultima_venta = $conn->insert_id;
    $stmt_venta->close();

    // Inserta los detalles y actualiza el stock
    foreach ($data['boleta'] as $producto) {
        // Asumiendo que 'id' es la clave en el objeto del producto
        $id_producto = isset($producto['id']) ? $producto['id'] : null;
        if (!$id_producto) {
            continue; // Si no hay ID, omite este producto
        }
        
        // Actualiza el stock
        $stmt_stock = $conn->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
        if (!$stmt_stock) {
            throw new Exception("Error al preparar la consulta de stock: " . $conn->error);
        }
        $stmt_stock->bind_param("ii", $producto['cantidad'], $id_producto);
        $stmt_stock->execute();
        $stmt_stock->close();

        // Inserta el detalle de venta
        $stmt_detalle = $conn->prepare("INSERT INTO detalle_venta (id_venta, id_producto, cantidad, subtotal) VALUES (?, ?, ?, ?)");
        if (!$stmt_detalle) {
            throw new Exception("Error al preparar la consulta de detalle: " . $conn->error);
        }
        $stmt_detalle->bind_param("iidi", $id_ultima_venta, $id_producto, $producto['cantidad'], $producto['subtotal']);
        $stmt_detalle->execute();
        $stmt_detalle->close();
    }

    // Si todo salió bien, confirma la transacción
    $conn->commit();

    // Responde con éxito y el ID de la venta
    echo json_encode(['success' => true, 'id_venta' => $id_ultima_venta, 'total_compra' => $total_compra]);
    
} catch (Exception $e) {
    // Si algo falló, revierte todos los cambios
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>