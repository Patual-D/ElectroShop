# ElectroShop

Plataforma de comercio electrónico (de una tienda ficticia) especializada en productos electrónicos y servicios técnicos. Permite a los usuarios navegar por catálogos de productos, realizar búsquedas, gestionar un carrito de compras, completar procesos de pago y contratar servicios técnicos.

## Tecnologías

- **Backend:** PHP
- **Base de datos:** MySQL
- **Frontend:** Bootstrap 5, CSS3, Font Awesome

## Estructura del proyecto

| Archivo                               | Descripción                                |
| ------------------------------------- | ------------------------------------------ |
| `db.php`                              | Conexión con la base de datos MySQL        |
| `index.php`                           | Página principal con catálogo de productos |
| `iniciar-sesion.php`                  | Autenticación de usuarios                  |
| `registrarse.php`                     | Registro de nuevos usuarios                |
| `producto.php`                        | Detalle de un producto específico          |
| `carrito.php`                         | Gestión del carrito de compras             |
| `checkout.php`                        | Proceso de pago y finalización de compra   |
| `confirmacion.php`                    | Confirmación de compra completada          |
| `servicios.php`                       | Catálogo de servicios técnicos disponibles |
| `contratar-servicio.php`              | Contratación de un servicio técnico        |
| `mi-perfil/index.php`                 | Área de usuario                            |
| `mi-perfil/editar.php`                | Editar información personal                |
| `mi-perfil/historial-compras.php`     | Historial de compras                       |
| `mi-perfil/detalle-compra.php`        | Detalle de una compra                      |
| `mi-perfil/facturar-compras.php`      | Facturación de compras                     |
| `mi-perfil/devolver-producto.php`     | Devolución de productos                    |
| `mi-perfil/servicios-contratados.php` | Servicios contratados                      |
| `mi-perfil/cerrar-sesion.php`         | Cerrar sesión                              |

## Funcionalidades

- Catálogo de productos con filtros por categoría y búsqueda
- Registro e inicio de sesión de clientes
- Carrito de compras (agregar, eliminar, modificar cantidades)
- Proceso de checkout con datos de envío y pago
- Confirmación de compra
- Servicios técnicos (reparación, instalación, mantenimiento)
- Área de usuario con historial de compras y facturación
- Devolución de productos
- Perfil de usuario editable
