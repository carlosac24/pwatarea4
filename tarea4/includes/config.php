<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'papeleria_carpio');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuración de la aplicación
define('APP_NAME', 'Sistema POS - Papelería Carpio');
define('APP_VERSION', '1.0.0');
define('TIMEZONE', 'America/Guayaquil');

// Configuración de sesión
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Cambiar a 1 si usas HTTPS
session_start();

// Configurar zona horaria
date_default_timezone_set(TIMEZONE);

// Clase para manejo de base de datos
class Database {
    private $conn;
    
    public function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $this->conn = new PDO($dsn, DB_USER, DB_PASS);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            die("Error de conexión: " . $e->getMessage());
        }
    }
    
    public function getConnection() {
        return $this->conn;
    }
}

// Función para verificar si el usuario está logueado
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

// Función para verificar el rol del usuario
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Función para redirigir si no está autorizado
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

// Función para requerir un rol específico
function requireRole($role) {
    requireAuth();
    if (!hasRole($role)) {
        header('Location: dashboard.php?error=no_permission');
        exit();
    }
}

// Función para limpiar datos de entrada
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Función para generar token CSRF
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Función para verificar token CSRF
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Función para formatear moneda
function formatCurrency($amount) {
    return '$' . number_format($amount, 2, '.', ',');
}

// Función para generar número de factura
function generateInvoiceNumber() {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener el prefijo de configuración
    $stmt = $conn->prepare("SELECT valor FROM configuracion WHERE clave = 'prefijo_factura'");
    $stmt->execute();
    $prefix = $stmt->fetchColumn() ?: 'FC-';
    
    // Obtener el último número de factura
    $stmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING(numero_factura, LENGTH(?) + 1) AS UNSIGNED)) as ultimo_numero FROM ventas WHERE numero_factura LIKE ?");
    $stmt->execute([$prefix, $prefix . '%']);
    $lastNumber = $stmt->fetchColumn() ?: 0;
    
    $nextNumber = $lastNumber + 1;
    return $prefix . str_pad($nextNumber, 8, '0', STR_PAD_LEFT);
}

// Función para registrar movimiento de stock
function registerStockMovement($productId, $type, $quantity, $previousStock, $newStock, $reason, $userId = null, $saleId = null) {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("INSERT INTO movimientos_stock (producto_id, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, motivo, usuario_id, venta_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    return $stmt->execute([$productId, $type, $quantity, $previousStock, $newStock, $reason, $userId, $saleId]);
}

// Función para obtener configuración
function getConfig($key) {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT valor FROM configuracion WHERE clave = ?");
    $stmt->execute([$key]);
    return $stmt->fetchColumn();
}

// Función para actualizar configuración
function updateConfig($key, $value) {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("UPDATE configuracion SET valor = ? WHERE clave = ?");
    return $stmt->execute([$value, $key]);
}
?>