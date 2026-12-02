# Lumen Ventas

Módulo de registro y consulta de ventas para **Distribuidora Lumen S.R.L.**
Implementado con arquitectura MVC en PHP 8 y MySQL, sin frameworks ni dependencias de Composer.

- Demo: `https://demo-lumen.example.com` (pendiente de publicación)
- Repositorio: <https://github.com/Apsael/act1-prograIV>
- Informe académico: `informe/informe.tex` (APA 7, Overleaf)

## Funcionalidades

- Listado de ventas con búsqueda por cliente, documento o número de venta.
- Filtro por estado: pagada, pendiente y anulada.
- Indicadores de ventas registradas, ingresos cobrados, ticket promedio y pagos pendientes.
- Paginación de resultados.
- Formulario de registro con múltiples líneas de producto, cálculo automático de subtotales, descuento, IVA incluido y total.
- Validación en cliente y servidor, control de stock y transacciones.
- Detalle de venta con datos del cliente, productos, totales y observaciones.
- Anulación de venta con confirmación y restauración de stock.
- Diseño adaptable a celular y computadora, iconos Lucide y tipografías Sora/Inter vía CDN.
- Impresión del comprobante desde el detalle.

## Requisitos

- PHP 8.0 o superior con `pdo_mysql` y `mbstring`.
- MySQL 8 o MariaDB (XAMPP).
- Apache con `mod_rewrite` para las URLs amigables.

## Instalación local con XAMPP

1. Copia la carpeta del proyecto dentro de `C:\xampp\htdocs`. Por ejemplo:
   `C:\xampp\htdocs\act1-prograIV`.
2. Inicia **Apache** y **MySQL** desde el panel de XAMPP.
3. Abre <http://localhost/phpmyadmin>, entra en **Importar** y selecciona
   `sql/script.sql`. El script crea la base `ventas_db`, las tablas y los datos de demostración.
4. Revisa las credenciales en `app/config/config.php`. Los valores por defecto son:
   - Host: `127.0.0.1`
   - Base de datos: `ventas_db`
   - Usuario: `root`
   - Contraseña: vacía
5. Si tu MySQL tiene contraseña, crea `app/config/config.local.php`:

   ```php
   <?php
   return [
       'db' => [
           'usuario' => 'root',
           'clave' => 'tu_contraseña',
       ],
   ];
   ```

6. Abre <http://localhost/act1-prograIV/>.

Si Apache no tiene `mod_rewrite` o `AllowOverride All`, cambia en
`app/config/config.php` la clave `'urls_amigables'` a `false`. La aplicación
seguirá funcionando con URLs del tipo `index.php?ruta=ventas`.

## Estructura

```text
act1-prograIV/
├── index.php                  Front controller y mapa de rutas
├── .htaccess                  Reescritura de URLs
├── app/
│   ├── bootstrap.php          Arranque, sesión, autoload y constantes
│   ├── config/config.php      Configuración general y de base de datos
│   ├── Core/                  Núcleo del patrón MVC
│   │   ├── Controller.php
│   │   ├── Database.php
│   │   ├── Model.php
│   │   ├── Router.php
│   │   └── helpers.php
│   ├── Controllers/
│   │   └── VentaController.php
│   ├── Models/
│   │   ├── Cliente.php
│   │   ├── Producto.php
│   │   └── Venta.php
│   └── views/
│       ├── layouts/header.php
│       ├── layouts/footer.php
│       ├── ventas/listado.php
│       ├── ventas/formulario.php
│       ├── ventas/detalle.php
│       └── errores/error.php
├── assets/
│   ├── css/app.css
│   └── js/app.js
├── sql/script.sql
└── informe/informe.tex
```

## Rutas

| Método | Ruta | Acción |
| --- | --- | --- |
| GET | `/` | Redirige al listado |
| GET | `/ventas` | Listado, búsqueda, filtro y paginación |
| GET | `/ventas/crear` | Formulario de registro |
| POST | `/ventas` | Guarda la venta y sus líneas |
| GET | `/ventas/{id}` | Detalle de la venta |
| POST | `/ventas/{id}/anular` | Anula la venta y restaura stock |

## Convenciones

- Tablas y columnas: `snake_case` en plural (`ventas`, `venta_detalles`).
- Clases: `PascalCase` (`VentaController`, `Venta`).
- Métodos y variables: `camelCase` en español (`paginar`, `$totalPaginas`).
- Vistas: minúsculas, agrupadas por módulo (`ventas/listado.php`).
- CSS: clases descriptivas en español con variantes `--modificador`.
- Rutas: sustantivos en plural (`/ventas`) y acciones explícitas (`/crear`).

## Capturas para el informe

### Listado de productos

![Listado de productos](informe/listado.png)

### Formulario de registro/edición

![Formulario](informe/formulario.png)

### Detalle del producto

![Detalle](informe/detalle.png)


## Estado

Proyecto listo para pruebas locales. La URL de la demo y el repositorio se
actualizarán al publicar la versión final.
