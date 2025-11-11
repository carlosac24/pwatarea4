<?php
require_once '../includes/config.php';

// Verificar permisos
if (!hasRole('cajero') && !hasRole('administrador')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Sin permisos']);
    exit();
}

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

// Verificar token CSRF
if (!verifyCSRFToken($_POST['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'Token inválido']);
    exit();
}

$saleId = (int)$_POST['sale_id'];

if (!$saleId) {
    echo json_encode(['success' => false, 'message' => 'ID de venta no válido']);
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener información de la venta
    $stmt = $conn->prepare("
        SELECT v.*, c.nombre as cliente_nombre, c.email as cliente_email, 
               c.identificacion as cliente_identificacion, c.tipo_identificacion
        FROM ventas v 
        INNER JOIN clientes c ON v.cliente_id = c.id 
        WHERE v.id = ?
    ");
    $stmt->execute([$saleId]);
    $sale = $stmt->fetch();
    
    if (!$sale) {
        echo json_encode(['success' => false, 'message' => 'Venta no encontrada']);
        exit();
    }
    
    if (!$sale['cliente_email']) {
        echo json_encode(['success' => false, 'message' => 'Cliente no tiene email registrado']);
        exit();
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
    
    // Generar HTML de la factura
    $invoiceHtml = generateInvoiceHTML($sale, $details, $companyName, $companyRuc, $companyAddress, $companyPhone, $companyEmail);
    
    // Enviar email
    $emailSent = sendInvoiceEmail($sale['cliente_email'], $sale['cliente_nombre'], $sale['numero_factura'], $invoiceHtml);
    
    if ($emailSent) {
        // Marcar email como enviado
        $stmt = $conn->prepare("UPDATE ventas SET email_enviado = 1 WHERE id = ?");
        $stmt->execute([$saleId]);
        
        echo json_encode(['success' => true, 'message' => 'Factura enviada por email exitosamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al enviar el email']);
    }
    
} catch (Exception $e) {
    error_log("Error enviando email: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function generateInvoiceHTML($sale, $details, $companyName, $companyRuc, $companyAddress, $companyPhone, $companyEmail) {
    ob_start();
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
                line-height: 1.4;
            }
            .container {
                max-width: 800px;
                margin: 0 auto;
                background: white;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
                padding: 30px;
            }
            .header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 30px;
                border-bottom: 3px solid #007bff;
                padding-bottom: 20px;
            }
            .company-info h1 {
                color: #007bff;
                margin: 0 0 10px 0;
                font-size: 28px;
            }
            .company-info p {
                margin: 5px 0;
                color: #666;
            }
            .invoice-info {
                text-align: right;
            }
            .invoice-number {
                font-size: 24px;
                font-weight: bold;
                color: #007bff;
                margin-bottom: 10px;
            }
            .client-section {
                background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
                padding: 25px;
                margin: 30px 0;
                border-radius: 8px;
                border-left: 4px solid #007bff;
            }
            .client-section h3 {
                color: #007bff;
                margin-top: 0;
            }
            .items-table {
                width: 100%;
                border-collapse: collapse;
                margin: 30px 0;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            .items-table th {
                background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
                color: white;
                padding: 15px 12px;
                text-align: left;
                font-weight: bold;
            }
            .items-table td {
                padding: 12px;
                border-bottom: 1px solid #eee;
            }
            .items-table tbody tr:hover {
                background-color: #f8f9fa;
            }
            .total-section {
                float: right;
                width: 350px;
                margin-top: 30px;
                background: #f8f9fa;
                border-radius: 8px;
                overflow: hidden;
            }
            .total-row {
                display: flex;
                justify-content: space-between;
                padding: 15px 20px;
                border-bottom: 1px solid #dee2e6;
            }
            .total-final {
                background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
                color: white;
                font-weight: bold;
                font-size: 18px;
            }
            .payment-info {
                clear: both;
                margin-top: 40px;
                padding: 20px;
                background: #fff3cd;
                border-radius: 8px;
                border-left: 4px solid #ffc107;
            }
            .footer {
                text-align: center;
                margin-top: 50px;
                padding-top: 30px;
                border-top: 2px solid #dee2e6;
                color: #666;
            }
            .footer p {
                margin: 10px 0;
            }
            .thank-you {
                background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
                color: white;
                padding: 20px;
                text-align: center;
                border-radius: 8px;
                margin-top: 30px;
            }
        </style>
    </head>
    <body>
        <div class="container">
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
                <h3>📋 DATOS DEL CLIENTE</h3>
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
                    <span>💰 TOTAL A PAGAR:</span>
                    <span><?php echo formatCurrency($sale['total']); ?></span>
                </div>
            </div>
            
            <div class="payment-info">
                <p><strong>💳 Método de Pago:</strong> <?php echo ucfirst(str_replace('_', ' ', $sale['metodo_pago'])); ?></p>
                <?php if ($sale['metodo_pago'] === 'efectivo'): ?>
                    <p><strong>💵 Monto Recibido:</strong> <?php echo formatCurrency($sale['monto_pagado']); ?></p>
                    <p><strong>💸 Cambio:</strong> <?php echo formatCurrency($sale['cambio']); ?></p>
                <?php endif; ?>
            </div>
            
            <div class="thank-you">
                <h3>🎉 ¡Gracias por su compra!</h3>
                <p>Esperamos verle pronto de nuevo en Papelería Carpio</p>
            </div>
            
            <div class="footer">
                <p><strong>Esta es una factura generada electrónicamente</strong></p>
                <p>Si tiene alguna consulta sobre esta factura, contáctenos:</p>
                <p><?php echo htmlspecialchars($companyPhone); ?> | <?php echo htmlspecialchars($companyEmail); ?></p>
                <p style="margin-top: 20px;"><small>&copy; <?php echo date('Y'); ?> Papelería Carpio - Todos los derechos reservados</small></p>
            </div>
        </div>
    </body>
    </html>
    <?php
    return ob_get_clean();
}

function sendInvoiceEmail($to, $customerName, $invoiceNumber, $htmlContent) {
    // Obtener configuración SMTP
    $smtpHost = getConfig('smtp_host');
    $smtpPort = getConfig('smtp_port');
    $smtpUser = getConfig('smtp_user');
    $smtpPass = getConfig('smtp_password');
    $companyName = getConfig('empresa_nombre');
    $companyEmail = getConfig('empresa_email');
    
    // Si no hay configuración SMTP, usar mail() básico de PHP
    if (empty($smtpHost)) {
        return sendBasicEmail($to, $customerName, $invoiceNumber, $htmlContent, $companyName, $companyEmail);
    }
    
    // Aquí iría la implementación con PHPMailer o similar para SMTP
    // Por simplicidad, usamos mail() básico
    return sendBasicEmail($to, $customerName, $invoiceNumber, $htmlContent, $companyName, $companyEmail);
}

function sendBasicEmail($to, $customerName, $invoiceNumber, $htmlContent, $companyName, $companyEmail) {
    $subject = "Factura $invoiceNumber - $companyName";
    
    $headers = array(
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/html; charset=UTF-8',
        'From' => "$companyName <$companyEmail>",
        'Reply-To' => $companyEmail,
        'X-Mailer' => 'PHP/' . phpversion()
    );
    
    $headerString = '';
    foreach ($headers as $key => $value) {
        $headerString .= "$key: $value\r\n";
    }
    
    try {
        return mail($to, $subject, $htmlContent, $headerString);
    } catch (Exception $e) {
        error_log("Error enviando email: " . $e->getMessage());
        return false;
    }
}
?>