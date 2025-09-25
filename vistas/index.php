<?php
session_start();
require '../includes/db.php';

$mensaje = "";

// Lógica para agregar un producto a la "boleta" (el carrito en la sesión)
// Esta lógica se mantiene igual ya que sigue funcionando bien.
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['agregar_a_boleta'])) {
    $id_producto = $_POST['id_producto'];
    $cantidad = $_POST['cantidad'];
    
    $stmt = $conn->prepare("SELECT * FROM productos WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id_producto);
        $stmt->execute();
        $result = $stmt->get_result();
        $producto_a_agregar = $result->fetch_assoc();
        $stmt->close();
    
        if ($producto_a_agregar) {
            if (!isset($_SESSION['boleta'])) {
                $_SESSION['boleta'] = [];
            }
            
            $producto_a_agregar['cantidad'] = $cantidad;
            $producto_a_agregar['subtotal'] = $producto_a_agregar['precio_venta'] * $cantidad;
            
            $encontrado = false;
            foreach ($_SESSION['boleta'] as $key => $item) {
                if ($item['id'] == $producto_a_agregar['id']) {
                    $_SESSION['boleta'][$key]['cantidad'] += $cantidad;
                    $_SESSION['boleta'][$key]['subtotal'] += $producto_a_agregar['subtotal'];
                    $encontrado = true;
                    break;
                }
            }
            
            if (!$encontrado) {
                $_SESSION['boleta'][] = $producto_a_agregar;
            }
        }
    } else {
        $mensaje = "Error al preparar la consulta de agregar a boleta: " . $conn->error;
    }
    header("Location: index.php");
    exit();
}

// Lógica para eliminar un producto del carrito
if (isset($_GET['eliminar_item'])) {
    $indice = $_GET['eliminar_item'];
    if (isset($_SESSION['boleta'][$indice])) {
        unset($_SESSION['boleta'][$indice]);
        $_SESSION['boleta'] = array_values($_SESSION['boleta']);
    }
    header("Location: index_venta.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Generar Venta</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .search-container {
            position: relative;
        }
        .search-results {
            position: absolute;
            background: white;
            border: 1px solid #ccc;
            width: calc(100% - 20px);
            max-height: 200px;
            overflow-y: auto;
            z-index: 10;
            display: none; /* Oculto por defecto */
        }
        .search-results .result-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
        }
        .search-results .result-item:hover {
            background-color: #f0f0f0;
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
        <h2>Punto de Venta</h2>
        <?php if (isset($_GET['mensaje'])): ?>
            <p class="mensaje"><?php echo htmlspecialchars($_GET['mensaje']); ?></p>
        <?php endif; ?>
        
        <div class="search-container">
            <label for="buscar_producto_ajax">Buscar Producto:</label>
            <input type="text" id="buscar_producto_ajax" name="buscar_producto_ajax" placeholder="Nombre o código de barras..." autofocus>
            <div id="search-results" class="search-results"></div>
        </div>
        
        <hr>

        <h3>Productos en la Boleta</h3>
        <table class="boleta-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Cantidad</th>
                    <th>Subtotal</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $total_compra = 0;
                if (isset($_SESSION['boleta']) && !empty($_SESSION['boleta'])):
                    foreach ($_SESSION['boleta'] as $indice => $item):
                        $total_compra += $item['subtotal'];
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['nombre']); ?></td>
                    <td><?php echo htmlspecialchars($item['cantidad']); ?></td>
                    <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                    <td><a href="index_venta.php?eliminar_item=<?php echo $indice; ?>">Eliminar</a></td>
                </tr>
                <?php
                    endforeach;
                else:
                ?>
                <tr>
                    <td colspan="4">No hay productos en la boleta</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
        
        <h4 id="total_venta_display">Total: $<?php echo number_format($total_compra, 2); ?></h4>
        
        <button type="button" id="finalizar_compra_btn" class="btn">Finalizar Compra</button>
    </div>

    <script>
    // --- Lógica de la búsqueda en vivo (Live Search) ---
    document.getElementById('buscar_producto_ajax').addEventListener('keyup', function() {
        const query = this.value;
        const searchResultsDiv = document.getElementById('search-results');
        
        // Muestra u oculta los resultados
        if (query.length > 0) {
            searchResultsDiv.style.display = 'block';
        } else {
            searchResultsDiv.style.display = 'none';
        }
        
        // Realiza la búsqueda si hay al menos 2 caracteres
        if (query.length >= 2) {
            fetch('buscar_producto_live.php?query=' + encodeURIComponent(query))
                .then(response => response.json())
                .then(productos => {
                    searchResultsDiv.innerHTML = ''; // Limpia resultados anteriores
                    if (productos.length > 0) {
                        productos.forEach(producto => {
                            const resultItem = document.createElement('div');
                            resultItem.className = 'result-item';
                            resultItem.textContent = `${producto.nombre} - $${parseFloat(producto.precio_venta).toFixed(2)}`;
                            resultItem.onclick = () => agregarProductoALaBoleta(producto.id);
                            searchResultsDiv.appendChild(resultItem);
                        });
                    } else {
                        searchResultsDiv.innerHTML = '<p style="padding: 10px;">No se encontraron productos.</p>';
                    }
                })
                .catch(error => {
                    console.error('Error al buscar productos:', error);
                    searchResultsDiv.innerHTML = '<p style="padding: 10px; color: red;">Error en la búsqueda.</p>';
                });
        } else {
            searchResultsDiv.innerHTML = '';
        }
    });

    // Función para agregar un producto a la boleta usando su ID
    function agregarProductoALaBoleta(id_producto) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'index.php';
        form.style.display = 'none';

        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id_producto';
        idInput.value = id_producto;

        const cantidadInput = document.createElement('input');
        cantidadInput.type = 'hidden';
        cantidadInput.name = 'cantidad';
        cantidadInput.value = 1; // Por defecto, se agrega 1 unidad

        const agregarInput = document.createElement('input');
        agregarInput.type = 'hidden';
        agregarInput.name = 'agregar_a_boleta';
        agregarInput.value = '1';

        form.appendChild(idInput);
        form.appendChild(cantidadInput);
        form.appendChild(agregarInput);
        document.body.appendChild(form);
        form.submit();
    }
    
    // --- Lógica para finalizar la compra (mantenida) ---
    document.getElementById('finalizar_compra_btn').addEventListener('click', function() {
        // 1. Recopila los datos del carrito de la tabla HTML
        const boleta = [];
        const filas = document.querySelectorAll('.boleta-table tbody tr');
        let total = 0;

        filas.forEach(fila => {
            const celdas = fila.cells;
            if (celdas.length > 1) {
                const nombre = celdas[0].textContent;
                const cantidad = parseInt(celdas[1].textContent);
                const subtotal = parseFloat(celdas[2].textContent.replace('$', ''));
                boleta.push({ nombre: nombre, cantidad: cantidad, subtotal: subtotal });
                total += subtotal;
            }
        });

        if (boleta.length === 0) {
            alert('No hay productos en la boleta para procesar.');
            return;
        }

        fetch('procesar_venta_async.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ boleta: boleta })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                generarTicketYImprimir(boleta, data.id_venta, total);
                // Limpia el carrito y el total después de la impresión
                document.querySelector('.boleta-table tbody').innerHTML = '<tr><td colspan="4">No hay productos en la boleta</td></tr>';
                document.getElementById('total_venta_display').textContent = 'Total: $0.00';
            } else {
                alert('Error al procesar la venta: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Hubo un problema al conectar con el servidor.');
        });
    });

    function generarTicketYImprimir(boleta, idVenta, total) {
        const printWindow = window.open('', 'ImprimirBoleta', 'height=600,width=400');
        if (printWindow) {
            let ticketContent = `
            <html>
            <head>
                <title>Ticket de Venta</title>
                <style>
                    body { font-family: 'Courier New', monospace; font-size: 12px; margin: 0; }
                    .boleta-ticket { width: 300px; padding: 10px; border: 1px dashed black; margin: auto; }
                    .boleta-header, .boleta-footer { text-align: center; }
                    .boleta-line { border-bottom: 1px dashed black; margin: 5px 0; }
                    .total-row { font-weight: bold; font-size: 14px; text-align: right; }
                    table { width: 100%; border-collapse: collapse; }
                    th, td { text-align: left; padding: 2px 0; }
                </style>
            </head>
            <body>
                <div class="boleta-ticket">
                    <div class="boleta-header">
                        <h3>Mi Tienda POS</h3>
                        <p>Ticket de Venta</p>
                        <p>Fecha: ${new Date().toLocaleDateString()}</p>
                        <p>Boleta #${idVenta}</p>
                    </div>
                    <div class="boleta-line"></div>
                    <table>
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Cant.</th>
                                <th style="text-align:right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            boleta.forEach(item => {
                ticketContent += `<tr><td>${item.nombre}</td><td>${item.cantidad}</td><td style="text-align:right;">$${item.subtotal.toFixed(2)}</td></tr>`;
            });
            ticketContent += `
                        </tbody>
                    </table>
                    <div class="boleta-line"></div>
                    <p class="total-row">Total: $${total.toFixed(2)}</p>
                    <div class="boleta-footer">
                        <p>¡Gracias por su compra!</p>
                    </div>
                </div>
            </body>
            </html>
            `;
            printWindow.document.write(ticketContent);
            printWindow.document.close();
            printWindow.focus();
            setTimeout(function() {
                printWindow.print();
                printWindow.close();
            }, 500);
        } else {
            alert('Por favor, permite ventanas emergentes para imprimir el ticket.');
        }
    }
    </script>
</body>
</html>
<?php
$conn->close();
?>