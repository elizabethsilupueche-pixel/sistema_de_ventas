<?php
require '../includes/db.php';

// Consulta para el total vendido de hoy
$stmt_hoy = $conn->prepare("SELECT SUM(total_venta) AS total FROM ventas WHERE DATE(fecha) = CURDATE()");
if ($stmt_hoy === false) {
    die("Error al preparar la consulta de hoy: " . $conn->error);
}
$stmt_hoy->execute();
$result_hoy = $stmt_hoy->get_result();
$total_hoy = ($result_hoy->num_rows > 0) ? $result_hoy->fetch_assoc()['total'] : 0;
$stmt_hoy->close();

// Consulta para el total vendido del mes
$stmt_mes = $conn->prepare("SELECT SUM(total_venta) AS total FROM ventas WHERE MONTH(fecha) = MONTH(CURDATE()) AND YEAR(fecha) = YEAR(CURDATE())");
if ($stmt_mes === false) {
    die("Error al preparar la consulta del mes: " . $conn->error);
}
$stmt_mes->execute();
$result_mes = $stmt_mes->get_result();
$total_mes = ($result_mes->num_rows > 0) ? $result_mes->fetch_assoc()['total'] : 0;
$stmt_mes->close();

// Consulta para el total vendido del año
$stmt_year = $conn->prepare("SELECT SUM(total_venta) AS total FROM ventas WHERE YEAR(fecha) = YEAR(CURDATE())");
if ($stmt_year === false) {
    die("Error al preparar la consulta del año: " . $conn->error);
}
$stmt_year->execute();
$result_year = $stmt_year->get_result();
$total_year = ($result_year->num_rows > 0) ? $result_year->fetch_assoc()['total'] : 0;
$stmt_year->close();

// Consulta para la ganancia neta del mes
$stmt_ganancia_mes = $conn->prepare("SELECT SUM(total_venta - total_costo) AS ganancia FROM ventas WHERE MONTH(fecha) = MONTH(CURDATE()) AND YEAR(fecha) = YEAR(CURDATE())");
if ($stmt_ganancia_mes === false) {
    die("Error al preparar la consulta de ganancia del mes: " . $conn->error);
}
$stmt_ganancia_mes->execute();
$result_ganancia_mes = $stmt_ganancia_mes->get_result();
$ganancia_mes = ($result_ganancia_mes->num_rows > 0) ? $result_ganancia_mes->fetch_assoc()['ganancia'] : 0;
$stmt_ganancia_mes->close();

// Consulta para la ganancia neta del año
$stmt_ganancia_year = $conn->prepare("SELECT SUM(total_venta - total_costo) AS ganancia FROM ventas WHERE YEAR(fecha) = YEAR(CURDATE())");
if ($stmt_ganancia_year === false) {
    die("Error al preparar la consulta de ganancia del año: " . $conn->error);
}
$stmt_ganancia_year->execute();
$result_ganancia_year = $stmt_ganancia_year->get_result();
$ganancia_year = ($result_ganancia_year->num_rows > 0) ? $result_ganancia_year->fetch_assoc()['ganancia'] : 0;
$stmt_ganancia_year->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes de Ventas</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header class="header">
        <h1>Mi Tienda POS</h1>
        <nav class="nav-bar">
    <a href="index.php">Punto de Venta</a>
    <a href="inventario.php">Inventario</a>
    <a href="reportes.php">Reportes</a>
    <a href="imprimir_codigos.php">Imprimir precios</a>
</nav>
    </header>

    <div class="container">
        <h2>Reportes de Ventas</h2>
        <hr>
        
        <h3>Ventas Totales</h3>
        <table>
            <thead>
                <tr>
                    <th>Periodo</th>
                    <th>Total Vendido</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Hoy</td>
                    <td>$<?php echo number_format($total_hoy, 2); ?></td>
                </tr>
                <tr>
                    <td>Este Mes</td>
                    <td>$<?php echo number_format($total_mes, 2); ?></td>
                </tr>
                <tr>
                    <td>Este Año</td>
                    <td>$<?php echo number_format($total_year, 2); ?></td>
                </tr>
            </tbody>
        </table>

        <hr>

        <h3>Ganancias Netas</h3>
        <table>
            <thead>
                <tr>
                    <th>Periodo</th>
                    <th>Ganancia</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Este Mes</td>
                    <td>$<?php echo number_format($ganancia_mes, 2); ?></td>
                </tr>
                <tr>
                    <td>Este Año</td>
                    <td>$<?php echo number_format($ganancia_year, 2); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>