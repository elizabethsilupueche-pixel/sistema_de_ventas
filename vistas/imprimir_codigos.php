<?php
// Inicia la sesión de PHP al principio de la página
session_start();
require '../includes/db.php';

// Lógica para obtener la lista de productos
$productos = [];
$stmt = $conn->prepare("SELECT id, nombre, codigo_barra, precio_venta FROM productos ORDER BY nombre ASC");
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $productos[] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Imprimir Códigos de Barra</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .codigo-container {
            text-align: center;
            padding: 10px;
            margin: 20px auto;
            width: 250px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .codigo-container h4 {
            margin: 0 0 5px;
            font-size: 16px; 
            font-weight: bold;
        }
        .codigo-container .barcode-value {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            margin: 5px 0;
            font-weight: bold;
        }
        .codigo-container .precio-tag {
            font-size: 18px; 
            font-weight: bold;
            color: #333;
            margin: 5px 0 0;
        }
        .codigo-container svg {
            width: 100%;
            height: 60px;
            display: block; 
            margin: 0 auto;
        }
        .print-btn {
            margin-top: 20px;
        }
        
        /* Estilos para la impresión */
        @media print {
            body * {
                visibility: hidden;
            }
            #codigo-barra-display, #codigo-barra-display * {
                visibility: visible;
            }
            #codigo-barra-display {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                text-align: center;
                padding: 10mm;
            }
            .codigo-container {
                border: none;
                box-shadow: none;
                width: 100%;
                max-width: 250px;
                margin: auto;
            }
        }
    </style>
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
        <h2>Imprimir precios</h2>

        <div class="form-group">
            <label for="producto_selector">Seleccione un producto:</label>
            <select id="producto_selector" class="form-control">
                <option value="">Seleccione un producto...</option>
                <?php foreach ($productos as $producto): ?>
                    <option value="<?php echo htmlspecialchars($producto['codigo_barra']); ?>" 
                            data-nombre="<?php echo htmlspecialchars($producto['nombre']); ?>"
                            data-precio="<?php echo htmlspecialchars($producto['precio_venta']); ?>">
                        <?php echo htmlspecialchars($producto['nombre']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="codigo-barra-display">
            </div>

        <button id="imprimir-btn" class="btn print-btn" style="display:none;">Imprimir Código</button>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>
    <script>
    document.getElementById('producto_selector').addEventListener('change', function() {
        const codigoBarra = this.value;
        const nombreProducto = this.options[this.selectedIndex].getAttribute('data-nombre');
        const precioProducto = this.options[this.selectedIndex].getAttribute('data-precio');
        const displayDiv = document.getElementById('codigo-barra-display');
        const imprimirBtn = document.getElementById('imprimir-btn');

        if (codigoBarra) {
            // 1. Limpia el contenedor para evitar duplicados
            displayDiv.innerHTML = '';
            imprimirBtn.style.display = 'block';

            // 2. Crea los elementos HTML
            const codigoContainer = document.createElement('div');
            codigoContainer.className = 'codigo-container';

            const nombreSpan = document.createElement('h4');
            nombreSpan.textContent = nombreProducto.toUpperCase();
            codigoContainer.appendChild(nombreSpan);

            const svgElement = document.createElement('svg');
            svgElement.id = 'barcode-svg';
            codigoContainer.appendChild(svgElement);

            const codigoSpan = document.createElement('p');
            codigoSpan.className = 'barcode-value';
            codigoSpan.textContent = codigoBarra;
            codigoContainer.appendChild(codigoSpan);

            const precioSpan = document.createElement('p');
            precioSpan.className = 'precio-tag';
            precioSpan.textContent = `S/ ${parseFloat(precioProducto).toFixed(2)}`;
            codigoContainer.appendChild(precioSpan);

            // 3. Inserta el contenedor en el DOM
            displayDiv.appendChild(codigoContainer);

            // 4. Dibuja el código de barras en el elemento SVG
            JsBarcode("#barcode-svg", codigoBarra, {
                format: "CODE128",
                width: 2,
                height: 60,
                displayValue: false
            });
        } else {
            // Si no hay producto seleccionado, oculta todo
            displayDiv.innerHTML = '';
            imprimirBtn.style.display = 'none';
        }
    });

    document.getElementById('imprimir-btn').addEventListener('click', function() {
        window.print();
    });
    </script>
</body>
</html>
<?php
$conn->close();
?>