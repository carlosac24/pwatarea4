# Sistema de Punto de Venta (POS) - Papelería Carpio

### Primer Acceso
1. **Login como Administrador:**
   - Usuario: `admin`
   - Contraseña: `admin123`
### Segundo Acceso
2. **Login como Usuario Normal:**
   - Usuario: `jenifer.a.carpio`
   - Contraseña: `user123`

## 📋 Descripción
Sistema web completo de punto de venta y facturación desarrollado en PHP, MySQL, HTML5, CSS3 y JavaScript para la gestión integral de una papelería.

## 🚀 Características Principales

### 🔐 Sistema de Autenticación
- Control de acceso basado en roles (Administrador/Cajero)
- Sesiones seguras con protección CSRF
- Gestión de permisos por módulo

### 👥 Gestión de Usuarios (Administrador)
- Crear y administrar cuentas de empleados
- Activar/desactivar usuarios
- Asignación automática de rol "Cajero"

### 📦 Gestión de Inventario (Administrador)
- CRUD completo de productos
- Control de stock con alertas de stock bajo
- Categorización de productos
- Historial de movimientos de stock
- Ajustes de inventario con auditoría

### 👤 Gestión de Clientes (Cajero/Admin)
- Registro de clientes (personas naturales/empresas)
- Búsqueda rápida por cédula/RUC
- Validación de identificaciones únicas

### 🛒 Punto de Venta Interactivo
- Interfaz intuitiva tipo POS
- Búsqueda de productos en tiempo real
- Carrito de compras dinámico
- Múltiples métodos de pago
- Cálculo automático de totales e IVA
- Control de cambio para efectivo

### 🧾 Sistema de Facturación Automático
- Generación automática de números de factura
- Ticket térmico para impresión inmediata
- Factura formal en formato PDF/HTML
- Envío automático por email al cliente
- Plantillas profesionales personalizables

### 📊 Reportería Completa
- **Administrador:**
  - Reportes por empleado
  - Análisis de ventas por período
  - Control de productos más vendidos
  - Estadísticas generales
- **Cajero:**
  - Mis ventas del día/período
  - Cuadre de caja personal
  - Historial de transacciones

## 🛠️ Tecnologías Utilizadas

- **Backend:** PHP 7.4+ con PDO
- **Base de Datos:** MySQL 8.0+
- **Frontend:** HTML5, CSS3, JavaScript (Vanilla)
- **Servidor:** Apache (XAMPP)
- **Seguridad:** Prepared Statements, CSRF Protection, Password Hashing

## 📁 Estructura del Proyecto

```
tarea4/
├── 📄 database.sql          # Base de datos completa con datos de prueba
├── 📄 login.php             # Página de inicio de sesión
├── 📄 dashboard.php         # Panel principal del sistema
├── 📁 includes/
│   └── 📄 config.php        # Configuración y funciones globales
├── 📁 modules/
│   ├── 📄 users.php         # Gestión de usuarios (Admin)
│   ├── 📄 inventory.php     # Gestión de inventario (Admin)
│   ├── 📄 clients.php       # Gestión de clientes
│   ├── 📄 pos.php           # Punto de venta principal
│   ├── 📄 pos_api.php       # API REST para el POS
│   ├── 📄 invoice.php       # Generación de facturas y tickets
│   └── 📄 send_email.php    # Sistema de envío de emails
├── 📁 reports/
│   └── 📄 cashier_reports.php # Reportes para cajeros
├── 📁 css/
│   ├── 📄 style.css         # Estilos principales
│   └── 📄 pos.css           # Estilos específicos del POS
├── 📁 js/
│   ├── 📄 dashboard.js      # JavaScript del dashboard
│   ├── 📄 pos.js            # JavaScript del POS (completo)
│   ├── 📄 inventory.js      # JavaScript del inventario
│   ├── 📄 clients.js        # JavaScript de clientes
│   └── 📄 users.js          # JavaScript de usuarios
└── 📁 assets/              # Recursos adicionales
```

## 🔧 Instalación

### Requisitos Previos
- XAMPP con Apache y MySQL
- PHP 7.4 o superior
- MySQL 8.0 o superior
- Navegador web moderno

### Pasos de Instalación

1. **Configurar XAMPP:**
   ```
   - Iniciar Apache y MySQL en el panel de control de XAMPP
   - Verificar que funcionen correctamente
   ```

2. **Copiar archivos:**
   ```
   - Copiar la carpeta 'tarea4' a C:\xampp\htdocs\
   - Verificar permisos de lectura/escritura
   ```

3. **Crear base de datos:**
   ```
   - Abrir phpMyAdmin: http://localhost/phpmyadmin
   - Crear nueva base de datos: 'papeleria_carpio'
   - Seleccionar la base de datos creada
   - Ir a la pestaña 'SQL'
   - Copiar y ejecutar todo el contenido de 'database.sql'
   ```

4. **Verificar instalación:**
   ```
   - Acceder a: http://localhost/tarea4/login.php
   - Usar credenciales: admin / admin123
   ```

## 🎯 Uso del Sistema

### Primer Acceso
1. **Login como Administrador:**
   - Usuario: `admin`
   - Contraseña: `admin123`
### Segundo Acceso
2. **Login como Usuario Normal:**
   - Usuario: `carlosacarpio`
   - Contraseña: `conejo123`

2. **Configuración Inicial:**
   - Actualizar datos de la empresa
   - Crear usuarios cajeros
   - Agregar productos al inventario
   - Registrar clientes

### Flujo de Trabajo Típico

#### Como Administrador:
1. Gestionar inventario de productos
2. Crear y administrar usuarios cajeros
3. Revisar reportes de ventas detallados
4. Configurar parámetros del sistema

#### Como Cajero:
1. Acceder al POS
2. Buscar/registrar cliente
3. Agregar productos al carrito
4. Procesar venta
5. Imprimir ticket automáticamente
6. Sistema envía factura por email

## 🔑 Funcionalidades Clave

### Punto de Venta (POS)
- **Búsqueda inteligente:** Por nombre o SKU de producto
- **Carrito dinámico:** Agregar/quitar productos, modificar cantidades
- **Validaciones:** Stock disponible, cliente requerido
- **Métodos de pago:** Efectivo, tarjetas, transferencias
- **Cálculos automáticos:** Subtotal, IVA, total, cambio

### Sistema de Facturación
- **Ticket térmico:** Optimizado para impresoras de 80mm
- **Factura PDF/HTML:** Diseño profesional y corporativo
- **Envío automático:** Email al cliente tras completar venta
- **Numeración automática:** Secuencial con prefijo configurable

### Gestión de Stock
- **Control en tiempo real:** Actualización automática tras ventas
- **Alertas de stock bajo:** Visual y en reportes
- **Auditoría completa:** Historial de todos los movimientos
- **Ajustes manuales:** Con justificación y registro

## 🛡️ Seguridad Implementada

- **Autenticación robusta:** Password hashing con PHP password_hash()
- **Control de sesiones:** Timeout automático y validaciones
- **Protección CSRF:** Tokens únicos por formulario
- **Validación de entrada:** Sanitización de todos los datos
- **Prepared Statements:** Prevención de inyección SQL
- **Control de roles:** Verificación de permisos por módulo

## 📊 Base de Datos

### Tablas Principales:
- `usuarios` - Información de empleados y administradores
- `roles` - Definición de roles del sistema
- `productos` - Catálogo completo de productos
- `clientes` - Base de datos de clientes
- `ventas` - Registro de todas las transacciones
- `detalle_ventas` - Items individuales por venta
- `movimientos_stock` - Auditoría de cambios de inventario
- `configuracion` - Parámetros configurables del sistema

### Datos de Prueba Incluidos:
- ✅ Usuario administrador (admin/admin123)
- ✅ 10 productos de ejemplo con stock
- ✅ 5 clientes de prueba
- ✅ 2 ventas de ejemplo
- ✅ Configuración empresa predeterminada

## 🎨 Interfaz de Usuario

### Diseño Responsivo
- **Desktop:** Layout optimizado para pantallas grandes
- **Tablet:** Adaptación automática del POS
- **Mobile:** Interfaz táctil amigable

### Características UX/UI:
- **Tema moderno:** Gradientes y colores corporativos
- **Iconografía clara:** Emojis y símbolos intuitivos
- **Feedback visual:** Alertas, confirmaciones y estados
- **Navegación fluida:** Breadcrumbs y enlaces contextuales

## 🔧 Configuración Avanzada

### Email (Opcional):
```php
// En módulo de configuración del administrador
SMTP Host: smtp.gmail.com
SMTP Port: 587
SMTP User: tu-email@gmail.com  
SMTP Pass: tu-password-app
```

### Personalización:
- Logos y colores corporativos
- Formatos de factura
- Reglas de negocio específicas
- Reportes personalizados

## 🐛 Solución de Problemas

### Problemas Comunes:

**Error de conexión a la base de datos:**
```
- Verificar que MySQL esté iniciado en XAMPP
- Confirmar que la base de datos 'papeleria_carpio' exista
- Revisar credenciales en includes/config.php
```

**No se pueden enviar emails:**
```
- Configurar SMTP en el panel de administrador
- Verificar configuración de firewall
- Para Gmail: usar contraseñas de aplicación
```

**Problemas de permisos:**
```
- Verificar permisos de escritura en la carpeta tarea4
- Ejecutar XAMPP como administrador si es necesario
```

## 📈 Próximas Mejoras

- [ ] Integración con API de bancos para pagos
- [ ] Código de barras para productos
- [ ] Dashboard con gráficos avanzados
- [ ] Módulo de compras a proveedores
- [ ] App móvil complementaria
- [ ] Sincronización en la nube

## 📞 Soporte

Para soporte técnico o consultas:
- **Desarrollador:** Sistema POS Papelería Carpio
- **Versión:** 1.0.0
- **Fecha:** Noviembre 2024

## 📄 Licencia

Este sistema ha sido desarrollado específicamente para Papelería Carpio. 
Todos los derechos reservados © 2024.

---

**¡Sistema listo para usar!** 🎉


Accede a `http://localhost/tarea4/login.php` y comienza a gestionar tu papelería de manera profesional.
