# CurrenSearch — Sistema de Administración de Monedas del Mundo

Aplicación web MVC en PHP 8 para organizar tu colección personal de monedas del mundo por álbumes, países (195 países precargados con su moneda oficial y símbolo corto), fotografías de anverso/reverso y generación de planillas imprimibles y exportables a Excel (CSV).

## Características principales

- **Instalador Web paso a paso (`/install/`):** Asistente estilo WordPress que valida requisitos de PHP, prueba la conexión a MariaDB/MySQL, crea la base de datos e importa `database/schema.sql`, genera `config/db.local.php`, crea el primer Administrador y bloquea automáticamente el instalador con `config/installed.lock`.
- **Autenticación, Roles y Permisos:** Protección CSRF en formularios POST, contraseñas con `password_hash()`, verificación en tiempo real de cuentas activas, matriz centralizada de permisos (`admin` y `usuario`), módulo de Gestión de Usuarios y **Mi Perfil**.
- **Catálogos Maestros:** Gestión de **Países / Emisores** y **Ubicaciones Físicas** (álbumes, cajas, tubos, sobres) con buscador en tiempo real y protección contra borrado si existen monedas asociadas.
- **Inventario de Monedas y Movimientos:** Filtros combinables, paginación, asistente de código único, subida segura de fotografías (anverso y reverso con validación MIME real `finfo_file()`), visor Lightbox e historial transaccional de movimientos (`entrada`, `salida`, `canje`, `ajuste`).
- **Planillas y Reportes:** Planilla Maestra Detallada, Variedades Agrupadas, Repetidas/Canje y Movimientos, con impresión horizontal profesional (`@media print`) y exportación nativa a CSV con BOM UTF-8 (`;`) lista para Excel y LibreOffice Calc.

## Stack Tecnológico

- **Backend:** PHP 8.0+ con arquitectura **MVC pura** (autoloader PSR-4 nativo, PDO, sin frameworks ni dependencias externas pesadas)
- **Base de datos:** MariaDB / MySQL (`utf8mb4_unicode_ci`, `InnoDB`)
- **Frontend:** Bootstrap 5.3, Bootstrap Icons y JavaScript moderno (ES6+)

## Arquitectura MVC

```text
/
├── index.php                  # Front Controller único
├── .htaccess                  # Reescritura de URLs limpias (con fallback ?route=...)
├── routes/web.php             # Declaración centralizada de rutas GET y POST
├── app/
│   ├── Core/                  # Autoloader, Database, Router, Controller, Auth, Url
│   ├── Models/                # Usuario, Pais, Ubicacion, Moneda, Movimiento (100% PDO)
│   ├── Controllers/           # Auth, Dashboard, Pais, Ubicacion, Moneda, Planilla, Usuario
│   └── Views/                 # Layouts (main, auth) y vistas puras por módulo
├── config/                    # db.example.php, db.local.php (ignorado), installed.lock (ignorado)
├── database/schema.sql        # Esquema completo de MariaDB
├── install/                   # Asistente web de instalación paso a paso
├── assets/                    # CSS (incluyendo @media print) y JavaScript
└── uploads/monedas/           # Fotografías de monedas (excluidas de Git)
```

## Requisitos del servidor

- Servidor web Apache o Nginx (compatible con Debian/Ubuntu, XAMPP, Laragon, WAMP, etc.)
- PHP `>= 8.0` con extensiones: `pdo`, `pdo_mysql`, `fileinfo`, `mbstring`
- MariaDB `10.4+` o MySQL `8.0+`
- Permisos de escritura en `/config/` (para generación automática de `db.local.php`) y `/uploads/monedas/` (para fotografías)

## Instalación en una nueva computadora

1. **Clonar el repositorio** dentro del directorio público de tu servidor web (por ejemplo `/var/www/html/monedas_pais`, `C:\xampp\htdocs\monedas_pais` o `C:\laragon\www\monedas_pais`):
   ```bash
   git clone <URL_DE_TU_REPOSITORIO> monedas_pais
   cd monedas_pais
   ```

2. **En Linux (Debian/Ubuntu), otorgar permisos de escritura** para el servidor web:
   ```bash
   sudo chown -R www-data:www-data config uploads
   sudo chmod -R 775 config uploads
   ```
   *(En Windows con XAMPP/Laragon no se requiere este paso).*

3. **Abrir en el navegador:**
   Accede a `http://localhost/monedas_pais/` (o la ruta donde hayas clonado el proyecto). Al no existir `config/db.local.php` ni `config/installed.lock`, serás redirigido automáticamente a `/install/index.php`.

4. **Seguir los 5 pasos del instalador web:**
   - **Paso 1:** Verificación de requisitos de PHP y extensiones.
   - **Paso 2:** Datos de conexión a MariaDB/MySQL y botón **Probar conexión**.
   - **Paso 3:** Creación automática de la base de datos, importación de tablas y generación de `config/db.local.php`.
   - **Paso 4:** Creación del primer Administrador (o salto automático si conectas una BD existente).
   - **Paso 5:** Bloqueo del instalador (`config/installed.lock`) y acceso al inicio de sesión.

> **Nota sobre seguridad y Git:** Los archivos `config/db.local.php`, `config/installed.lock` y las fotos dentro de `uploads/monedas/` están excluidos en `.gitignore` para no exponer credenciales ni datos locales en el repositorio.
