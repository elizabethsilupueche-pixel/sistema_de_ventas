<?php
// Incluye la conexión a la base de datos
require '../includes/db.php';
// Ya no necesitamos la librería de Composer para generar la imagen
// require '../vendor/autoload.php';

$mensaje = "";

// Lógica para agregar un nuevo producto
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['agregar_producto'])) {
    $nombre = $_POST['nombre'];
    $precio_compra = $_POST['precio_compra'];
    $precio_venta = $_POST['precio_venta'];
    $stock = $_POST['stock'];
    $codigo_barra = $_POST['codigo_barra'];

    // Si el campo de código de barras está vacío, genera uno numérico
    if (empty($codigo_barra)) {
        // Genera un código único combinando el tiempo actual con un número aleatorio
        $codigo_barra = time() . rand(100, 999);
    }

    $stmt = $conn->prepare("INSERT INTO productos (nombre, codigo_barra, precio_compra, precio_venta, stock) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssddi", $nombre, $codigo_barra, $precio_compra, $precio_venta, $stock);
    
    if ($stmt->execute()) {
        $mensaje = "Producto agregado con éxito.";
    } else {
        $mensaje = "Error al agregar el producto: " . $conn->error;
    }
    $stmt->close();
}

// Lógica para eliminar un producto
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    $stmt = $conn->prepare("DELETE FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensaje = "Producto eliminado con éxito.";
    } else {
        $mensaje = "Error al eliminar el producto: " . $conn->error;
    }
    $stmt->close();
}

// Consulta para listar y buscar productos
$sql = "SELECT * FROM productos";
if (isset($_GET['buscar']) && !empty($_GET['buscar_texto'])) {
    $buscar_texto = '%' . $_GET['buscar_texto'] . '%';
    $sql .= " WHERE nombre LIKE ? OR codigo_barra LIKE ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $buscar_texto, $buscar_texto);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inventario</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<header class="header">
    <h1>Mi Tienda POS</h1>
    <nav class="nav-bar">
    <a href="index.php">Punto de Venta</a>
    <a href="inventario.php">Inventario</a>
    <a href="reportes.php">Reportes</a>
    <a href="imprimir_codigos.php">Imprimir precios</a>
</nav>
</header>
<body>
    <div class="container">
        <h2>Gestión de Inventario</h2>
        <?php if (!empty($mensaje)): ?>
            <p class="mensaje"><?php echo $mensaje; ?></p>
        <?php endif; ?>

        <h3>Agregar Nuevo Producto</h3>
        <form action="inventario.php" method="post">
            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" required>

            <label for="codigo_barra">Código de Barras (Opcional):</label>
            <input type="text" id="codigo_barra" name="codigo_barra">

            <label for="precio_compra">Precio de Compra:</label>
            <input type="number" step="0.01" id="precio_compra" name="precio_compra" required>

            <label for="precio_venta">Precio de Venta:</label>
            <input type="number" step="0.01" id="precio_venta" name="precio_venta" required>

            <label for="stock">Stock:</label>
            <input type="number" id="stock" name="stock" required>

            <button type="submit" name="agregar_producto">Agregar Producto</button>
        </form>

        <hr>

        <h3>Lista de Productos</h3>
        <form action="inventario.php" method="get" class="buscador">
            <input type="text" name="buscar_texto" placeholder="Buscar por nombre o código">
            <button type="submit" name="buscar">Buscar</button>
        </form>
        
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Código de Barra</th>
                    <th>Precio Venta</th>
                    <th>Stock</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['nombre']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['codigo_barra']) . "</td>";
                        echo "<td>$" . number_format($row['precio_venta'], 2) . "</td>";
                        echo "<td>" . htmlspecialchars($row['stock']) . "</td>";
                        echo "<td><a href='editar_producto.php?id=" . htmlspecialchars($row['id']) . "'>Editar</a> | <a href='inventario.php?eliminar=" . htmlspecialchars($row['id']) . "' onclick='return confirm(\"¿Estás seguro de que quieres eliminar este producto?\")'>Eliminar</a></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='5'>No hay productos registrados.</td></tr>";
                }
                $conn->close();
                ?>
            </tbody>
        </table>
    </div>
</body>
</html>