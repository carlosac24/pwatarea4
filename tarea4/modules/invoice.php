<?php
require_once '../includes/config.php';

// Verificar que el usuario tenga permisos
if (!hasRole('cajero') && !hasRole('administrador')) {
    http_response_code(403);
    exit('Sin permisos');
}

// Obtener ID de venta
$saleId = isset($_GET['sale_id']) ? (int)$_GET['sale_id'] : 0;
$type = isset($_GET['type']) ? $_GET['type'] : 'ticket';

if (!$saleId) {
    exit('ID de venta no válido');
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener información de la venta
    $stmt = $conn->prepare("
        SELECT v.*, c.nombre as cliente_nombre, c.email as cliente_email, 
               c.identificacion as cliente_identificacion, c.tipo_identificacion,
               u.nombre as cajero_nombre, u.apellido as cajero_apellido
        FROM ventas v 
        INNER JOIN clientes c ON v.cliente_id = c.id 
        INNER JOIN usuarios u ON v.usuario_id = u.id 
        WHERE v.id = ?
    ");
    $stmt->execute([$saleId]);
    $sale = $stmt->fetch();
    
    if (!$sale) {
        exit('Venta no encontrada');
    }
    
    // Obtener detalles de la venta
    $stmt = $conn->prepare("
        SELECT dv.*, p.nombre as producto_nombre, p.sku 
        FROM detalle_ventas dv 
        INNER JOIN productos p ON dv.producto_id = p.id 
        WHERE dv.venta_id = ?
    ");
    $stmt->execute([$saleId]);
    $details = $stmt->fetchAll();
    
    // Obtener configuración de la empresa
    $companyName = getConfig('empresa_nombre');
    $companyRuc = getConfig('empresa_ruc');
    $companyAddress = getConfig('empresa_direccion');
    $companyPhone = getConfig('empresa_telefono');
    $companyEmail = getConfig('empresa_email');
    
} catch (Exception $e) {
    error_log("Error obteniendo venta: " . $e->getMessage());
    exit('Error obteniendo información de la venta');
}

if ($type === 'ticket') {
    // Generar ticket HTML para impresión térmica
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Ticket - <?php echo $sale['numero_factura']; ?></title>
        <style>
            body {
                font-family: 'Courier New', monospace;
                font-size: 12px;
                margin: 0;
                padding: 10px;
                width: 300px;
                background: white;
            }
            .header {
                text-align: center;
                border-bottom: 1px dashed #000;
                padding-bottom: 10px;
                margin-bottom: 10px;
            }
            .header h1 {
                font-size: 16px;
                margin: 0;
            }
            .header p {
                margin: 2px 0;
                font-size: 10px;
            }
            .section {
                margin: 10px 0;
            }
            .row {
                display: flex;
                justify-content: space-between;
                margin: 2px 0;
            }
            .items {
                border-top: 1px dashed #000;
                border-bottom: 1px dashed #000;
                padding: 5px 0;
                margin: 10px 0;
            }
            .item {
                margin: 3px 0;
            }
            .item-name {
                font-weight: bold;
            }
            .item-details {
                display: flex;
                justify-content: space-between;
                font-size: 10px;
            }
            .totals {
                margin-top: 10px;
            }
            .total-final {
                font-weight: bold;
                font-size: 14px;
                border-top: 1px solid #000;
                padding-top: 5px;
            }
            .footer {
                text-align: center;
                margin-top: 15px;
                font-size: 10px;
                border-top: 1px dashed #000;
                padding-top: 10px;
            }
            @media print {
                body {
                    width: auto;
                }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1><?php echo htmlspecialchars($companyName); ?></h1>
            <p>RUC: <?php echo htmlspecialchars($companyRuc); ?></p>
            <p><?php echo htmlspecialchars($companyAddress); ?></p>
            <p>Tel: <?php echo htmlspecialchars($companyPhone); ?></p>
        </div>
        
        <div class="section">
            <div class="row">
                <span>Ticket:</span>
                <span><?php echo $sale['numero_factura']; ?></span>
            </div>
            <div class="row">
                <span>Fecha:</span>
                <span><?php echo date('d/m/Y H:i', strtotime($sale['fecha_venta'])); ?></span>
            </div>
            <div class="row">
                <span>Cajero:</span>
                <span><?php echo $sale['cajero_nombre'] . ' ' . $sale['cajero_apellido']; ?></span>
            </div>
        </div>
        
        <div class="section">
            <strong>CLIENTE:</strong>
            <p><?php echo htmlspecialchars($sale['cliente_nombre']); ?></p>
            <p><?php echo strtoupper($sale['tipo_identificacion']) . ': ' . $sale['cliente_identificacion']; ?></p>
        </div>
        
        <div class="items">
            <?php foreach ($details as $detail): ?>
                <div class="item">
                    <div class="item-name"><?php echo htmlspecialchars($detail['producto_nombre']); ?></div>
                    <div class="item-details">
                        <span><?php echo $detail['cantidad']; ?> x <?php echo formatCurrency($detail['precio_unitario']); ?></span>
                        <span><?php echo formatCurrency($detail['subtotal']); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="totals">
            <div class="row">
                <span>Subtotal:</span>
                <span><?php echo formatCurrency($sale['subtotal']); ?></span>
            </div>
            <div class="row">
                <span>IVA:</span>
                <span><?php echo formatCurrency($sale['iva']); ?></span>
            </div>
            <div class="row total-final">
                <span>TOTAL:</span>
                <span><?php echo formatCurrency($sale['total']); ?></span>
            </div>
        </div>
        
        <div class="section">
            <div class="row">
                <span>Método de Pago:</span>
                <span><?php echo ucfirst(str_replace('_', ' ', $sale['metodo_pago'])); ?></span>
            </div>
            <?php if ($sale['metodo_pago'] === 'efectivo'): ?>
                <div class="row">
                    <span>Recibido:</span>
                    <span><?php echo formatCurrency($sale['monto_pagado']); ?></span>
                </div>
                <div class="row">
                    <span>Cambio:</span>
                    <span><?php echo formatCurrency($sale['cambio']); ?></span>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="footer">
            <p>¡Gracias por su compra!</p>
            <p>Factura enviada a: <?php echo htmlspecialchars($sale['cliente_email']); ?></p>
            <p><?php echo date('d/m/Y H:i:s'); ?></p>
        </div>
        
        <script>
            // Auto-imprimir cuando se carga la página
            window.onload = function() {
                window.print();
            };
        </script>
    </body>
    </html>
    <?php
    
} else if ($type === 'pdf') {
    // Para PDF necesitaríamos una librería como TCPDF o FPDF
    // Por simplicidad, aquí muestro el HTML que se convertiría a PDF
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Factura <?php echo $sale['numero_factura']; ?></title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 0;
                padding: 20px;
                color: #333;
            }
            .header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 30px;
                border-bottom: 2px solid #007bff;
                padding-bottom: 20px;
            }
            .company-info h1 {
                color: #007bff;
                margin: 0;
            }
            .invoice-info {
                text-align: right;
            }
            .invoice-number {
                font-size: 24px;
                font-weight: bold;
                color: #007bff;
            }
            .client-section {
                background: #f8f9fa;
                padding: 20px;
                margin: 20px 0;
                border-radius: 5px;
            }
            .items-table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
            }
            .items-table th,
            .items-table td {
                border: 1px solid #ddd;
                padding: 12px;
                text-align: left;
            }
            .items-table th {
                background-color: #007bff;
                color: white;
            }
            .items-table tfoot td {
                font-weight: bold;
            }
            .total-section {
                float: right;
                width: 300px;
                margin-top: 20px;
            }
            .total-row {
                display: flex;
                justify-content: space-between;
                padding: 10px;
                border-bottom: 1px solid #eee;
            }
            .total-final {
                background: #007bff;
                color: white;
                font-weight: bold;
                font-size: 18px;
            }
            .footer {
                clear: both;
                text-align: center;
                margin-top: 50px;
                padding-top: 20px;
                border-top: 1px solid #eee;
                color: #666;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <div class="company-info">
                <h1><?php echo htmlspecialchars($companyName); ?></h1>
                <p><strong>RUC:</strong> <?php echo htmlspecialchars($companyRuc); ?></p>
                <p><?php echo htmlspecialchars($companyAddress); ?></p>
                <p><strong>Tel:</strong> <?php echo htmlspecialchars($companyPhone); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($companyEmail); ?></p>
            </div>
            <div class="invoice-info">
                <div class="invoice-number">FACTURA</div>
                <div class="invoice-number"><?php echo $sale['numero_factura']; ?></div>
                <p><strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($sale['fecha_venta'])); ?></p>
                <p><strong>Hora:</strong> <?php echo date('H:i:s', strtotime($sale['fecha_venta'])); ?></p>
            </div>
        </div>
        
        <div class="client-section">
            <h3>DATOS DEL CLIENTE</h3>
            <p><strong>Nombre:</strong> <?php echo htmlspecialchars($sale['cliente_nombre']); ?></p>
            <p><strong><?php echo strtoupper($sale['tipo_identificacion']); ?>:</strong> <?php echo $sale['cliente_identificacion']; ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($sale['cliente_email']); ?></p>
        </div>
        
        <table class="items-table">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Descripción</th>
                    <th>Cantidad</th>
                    <th>Precio Unit.</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($details as $detail): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($detail['sku']); ?></td>
                        <td><?php echo htmlspecialchars($detail['producto_nombre']); ?></td>
                        <td><?php echo $detail['cantidad']; ?></td>
                        <td><?php echo formatCurrency($detail['precio_unitario']); ?></td>
                        <td><?php echo formatCurrency($detail['subtotal']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="total-section">
            <div class="total-row">
                <span>Subtotal:</span>
                <span><?php echo formatCurrency($sale['subtotal']); ?></span>
            </div>
            <div class="total-row">
                <span>IVA (<?php echo getConfig('iva_porcentaje'); ?>%):</span>
                <span><?php echo formatCurrency($sale['iva']); ?></span>
            </div>
            <div class="total-row total-final">
                <span>TOTAL A PAGAR:</span>
                <span><?php echo formatCurrency($sale['total']); ?></span>
            </div>
        </div>
        
        <div style="clear: both; margin-top: 30px;">
            <p><strong>Método de Pago:</strong> <?php echo ucfirst(str_replace('_', ' ', $sale['metodo_pago'])); ?></p>
            <p><strong>Atendido por:</strong> <?php echo $sale['cajero_nombre'] . ' ' . $sale['cajero_apellido']; ?></p>
        </div>
        
        <div class="footer">
            <p>Esta es una factura generada electrónicamente</p>
            <p>Papelería Carpio - Todos los derechos reservados</p>
        </div>
    </body>
    </html>
    <?php
}
?>