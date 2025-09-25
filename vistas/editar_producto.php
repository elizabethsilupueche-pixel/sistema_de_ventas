<?php
require '../includes/db.php';

$mensaje = "";
$producto = null;

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $producto = $result->fetch_assoc();
    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['editar_producto'])) {
    $id = $_POST['id'];
    $nombre = $_POST['nombre'];
    $precio_compra = $_POST['precio_compra'];
    $precio_venta = $_POST['precio_venta'];
    $stock = $_POST['stock'];
    $codigo_barra = $_POST['codigo_barra'];

    $stmt = $conn->prepare("UPDATE productos SET nombre = ?, codigo_barra = ?, precio_compra = ?, precio_venta = ?, stock = ? WHERE id = ?");
    $stmt->bind_param("ssddii", $nombre, $codigo_barra, $precio_compra, $precio_venta, $stock, $id);
    
    if ($stmt->execute()) {
        $mensaje = "Producto actualizado con éxito.";
    } else {
        $mensaje = "Error al actualizar el producto: " . $conn->error;
    }
    $stmt->close();
    $conn->close();
    header("Location: inventario.php");
    exit();
}

if (!$producto) {
    echo "Producto no encontrado.";
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Producto</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<header class="header">
    <h1>Mi Tienda POS</h1>
    <nav class="nav-bar">
    <a href="index.php">Punto de Venta</a>
    <a href="inventario.php">Inventario</a>
    <a href="reportes.php">Reportes</a>
    <a href="imprimir_codigos.php">Imprimir Códigos</a>
</nav>
</header>
<body>
    <div class="container">
        <h2>Editar Producto</h2>
        <?php if (!empty($mensaje)): ?>
            <p class="mensaje"><?php echo $mensaje; ?></p>
        <?php endif; ?>

        <form action="editar_producto.php" method="post">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($producto['id']); ?>">

            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($producto['nombre']); ?>" required>

            <label for="codigo_barra">Código de Barras:</label>
            <input type="text" id="codigo_barra" name="codigo_barra" value="<?php echo htmlspecialchars($producto['codigo_barra']); ?>">

            <label for="precio_compra">Precio de Compra:</label>
            <input type="number" step="0.01" id="precio_compra" name="precio_compra" value="<?php echo htmlspecialchars($producto['precio_compra']); ?>" required>

            <label for="precio_venta">Precio de Venta:</label>
            <input type="number" step="0.01" id="precio_venta" name="precio_venta" value="<?php echo htmlspecialchars($producto['precio_venta']); ?>" required>

            <label for="stock">Stock:</label>
            <input type="number" id="stock" name="stock" value="<?php echo htmlspecialchars($producto['stock']); ?>" required>

            <button type="submit" name="editar_producto">Guardar Cambios</button>
        </form>
        <a href="inventario.php">Volver al inventario</a>
    </div>
</body>
</html>