# Documentación del proyecto PAWS

## 1. Descripción

PAWS es una aplicación web para una peluquería canina. Permite presentar el
catálogo público, registrar clientes y mascotas, solicitar citas y gestionar
desde administración los servicios, las citas, los clientes, los empleados y
las mascotas.

Las citas solicitadas por clientes quedan pendientes de revisión. El sistema
comprueba los solapamientos con citas pendientes o confirmadas tanto al
reservar como al administrarlas.

## 2. Tecnologías

| Área | Tecnología |
|---|---|
| Servidor | PHP `>=8.4`, Symfony `8.1.*` |
| Persistencia | Doctrine ORM `3.7`, Doctrine Migrations `4`, PostgreSQL (Docker configura PostgreSQL 16) |
| Vistas | Twig, Symfony Form y Validator |
| Seguridad | Symfony Security Bundle, sesiones, password hasher y CSRF |
| Frontend | AssetMapper e ImportMap, Tailwind CSS `4.3.3` mediante SymfonyCasts Tailwind Bundle, Stimulus y Symfony UX Turbo |
| Imágenes | Extensión PHP GD con soporte WebP |
| Pruebas | PHPUnit `13`, Symfony BrowserKit |
| Desarrollo auxiliar | Symfony CLI, Composer, Docker Compose, Symfony Maker Bundle y Symfony Web Profiler |

El proyecto requiere además las extensiones PHP `ctype`, `iconv` y `gd`.
Composer administra las dependencias; no hay un `package.json` ni una cadena de
compilación Node propia en el proyecto. También están configurados Symfony
Mailer, Messenger, Lock y Monolog; no se encontraron handlers de mensajes
propios de la aplicación.

## 3. Arquitectura

La aplicación sigue MVC:

- **Modelo:** entidades Doctrine en `src/Entity/` y consultas específicas en
  `src/Repository/`.
- **Controladores:** reciben las peticiones, aplican la autorización y coordinan
  formularios, servicios y persistencia. Se organizan por área en
  `src/Controller/Publico/`, `Admin/` y `Cliente/`.
- **Vistas:** plantillas Twig en `templates/`, separadas por área y con
  componentes compartidos.
- **Formularios:** tipos Symfony en `src/Form/`.
- **Servicios de aplicación:** `src/Service/` contiene la disponibilidad de
  citas y el almacenamiento/conversión de imágenes de mascotas.

Las rutas de aplicación se declaran con atributos PHP. Doctrine usa atributos
ORM y Symfony autoconfigura los servicios definidos en `src/`.

## 4. Carpetas

| Carpeta | Uso |
|---|---|
| `src/Controller/` | Controladores públicos, del cliente y administrativos; también login y registro. |
| `src/Entity/` | Modelo persistente y relaciones Doctrine. |
| `src/Form/` | Formularios y restricciones de entrada. |
| `src/Repository/` | Consultas de entidades, incluidas citas por cliente y detección de solapamientos. |
| `src/Service/` | Lógica transversal de disponibilidad y fotografías. |
| `src/Security/` | Comprobación de cuentas activas y redirección después del login. |
| `src/DataFixtures/` | Datos de demostración para usuarios, mascotas, servicios, citas, pagos, productos y ventas. |
| `templates/` | Twig: áreas `publico/`, `cliente/`, `admin/`, autenticación y componentes reutilizables. |
| `assets/` | CSS, JavaScript y controladores Stimulus. |
| `config/` | Configuración de bundles, servicios, rutas, Doctrine, seguridad y otros componentes Symfony. |
| `migrations/` | Versiones de cambios del esquema de base de datos. |
| `tests/` | Pruebas funcionales y de servicios. |
| `public/` | Front controller y raíz de archivos públicos; `uploads/mascotas/` se crea al guardar imágenes. |
| `docs/` | Notas del proyecto y esta documentación. |
| `bin/` | Ejecutables `console` y `phpunit`; no se encontraron scripts de despliegue propios. |
| `translations/` | Directorio reservado para traducciones; no hay catálogos de traducción de la aplicación. |
| `var/` | Caché, logs y otros archivos generados por Symfony. |
| `vendor/` | Dependencias instaladas por Composer. |
| `.playwright-mcp/` | Capturas, snapshots y logs auxiliares de pruebas de navegador; no son datos funcionales de PAWS. |
| `.vscode/` | Configuración auxiliar del editor y herramientas de desarrollo. |

`vendor/`, `var/`, `.phpunit.cache/` y los assets compilados son generados y no
son código fuente de la aplicación.

## 5. Base de datos

La configuración ORM está en `config/packages/doctrine.yaml`. Las entidades
usan claves primarias enteras generadas; los importes `DECIMAL` se representan
en PHP como cadenas. Los campos `createdAt` y `updatedAt` aparecen en varias
entidades según su definición.

| Entidad | Datos principales |
|---|---|
| `User` | Email único, roles, contraseña hasheada, nombre, apellido, teléfono, dirección opcional, activo y fechas. |
| `Mascota` | Nombre, raza, sexo, fecha de nacimiento, peso, tamaño, ruta de foto opcional y nota. |
| `Servicio` | Nombre, descripción, duración en minutos y estado activo. |
| `ServicioTarifa` | Tamaño y precio asociados a un servicio. |
| `Cita` | Inicio, fin, estado, notas, trabajador opcional y mascota. |
| `CitaServicio` | Servicio aplicado a una cita, precio y duración aplicados, observaciones. Es la entidad de unión entre citas y servicios. |
| `Pago` | Importe, método, estado, observaciones y cita asociada. |
| `Producto` | Nombre, descripción, precio, stock, categoría, imagen opcional y estado activo. |
| `Venta` | Método de pago, estado, observaciones, cliente y trabajador. |
| `VentaDetalles` | Producto, venta, cantidad y precio unitario aplicado. |

Relaciones y cardinalidades:

- Un `User` con rol de cliente puede tener **0..N mascotas**; cada mascota
  pertenece a **un cliente**. Una mascota puede tener **0..N citas**, y cada
  cita requiere **una mascota**.
- Un usuario empleado puede tener **0..N citas asignadas**; una cita puede
  tener **0..1 trabajador** asignado.
- Una `Cita` puede tener **0..N pagos** y **0..N líneas `CitaServicio`**. Cada
  línea corresponde a una cita y un servicio; un servicio puede aparecer en
  **0..N líneas**. No hay relación muchos-a-muchos directa.
- Un `Servicio` puede tener **0..N tarifas**, habitualmente una por tamaño.
- Una `Venta` requiere **un cliente y un trabajador**, y puede contener
  **0..N `VentaDetalles`**. Cada detalle referencia una venta y un producto;
  un producto puede aparecer en **0..N detalles**.

Las ocho migraciones existentes se ejecutan con Doctrine Migrations. Las
entidades de pagos, productos y ventas están modeladas, pero no implican que
exista una interfaz operativa para gestionarlas.

## 6. Usuarios y permisos

No hay subclases de usuario: los tipos de cuenta se expresan mediante el array
`User.roles`.

| Rol | Uso actual |
|---|---|
| `ROLE_ADMIN` | Acceso al panel y a las rutas `/admin/*`; administra clientes, empleados, mascotas, citas y servicios. |
| `ROLE_CLIENTE` | Registro público y acceso al portal `/cliente/*` para consultar sus datos y solicitar citas. |
| `ROLE_EMPLEADO` | Se asigna a cuentas de empleado y existe una regla de acceso para `/empleado/*`, pero actualmente no hay rutas de portal de empleado. |

La creación de empleados está disponible únicamente para administración. El
registro público asigna `ROLE_CLIENTE`. El login redirige explícitamente al
panel a administradores; las demás cuentas siguen el comportamiento estándar
de Symfony. `ActiveUserChecker` impide autenticar cuentas inactivas.

## 7. Funcionalidades

- **Sitio público:** portada y catálogo de servicios activos, tarifas por tamaño
  y enlaces de navegación.
- **Cuentas:** registro de clientes, login y logout. El registro requiere
  aceptación de términos, pero no se encontró un flujo de verificación por
  correo.
- **Portal de cliente:** perfil de solo lectura, listado de sus citas y
  mascotas, y formulario para solicitar una cita. La petición queda
  `Pendiente` hasta que la gestione el equipo.
- **Disponibilidad:** consulta de intervalos ocupados y prevención de
  solapamientos. Las citas `Pendiente` y `Confirmada` bloquean el intervalo;
  las canceladas no.
- **Administración:** altas, edición y listados de servicios, clientes,
  empleados, mascotas y citas. Clientes y empleados se pueden activar o
  suspender; las citas permiten confirmar o cancelar desde la lista.
- **Tarifas:** la reserva busca una tarifa existente según tamaño de mascota y
  servicio. Los datos de demostración incluyen tarifas por tamaño.
- **Fotos de mascotas:** carga JPG/JPEG, PNG o WebP de hasta 5 MiB, validación
  en formulario y servidor, conversión con GD a WebP, vista previa en el
  formulario y reemplazo de la foto anterior.

## 8. Rutas y controladores

Rutas de aplicación registradas (se omiten las rutas internas del profiler):

| Método | Ruta | Nombre / finalidad |
|---|---|---|
| GET/ANY | `/` | `app_publico_home`: portada pública. |
| GET | `/servicios` | `app_publico_servicios`: catálogo público. |
| ANY | `/register` | `app_register`: alta de cuenta cliente. |
| ANY | `/login` | `app_login`: autenticación. |
| ANY | `/logout` | `app_logout`: cierre de sesión procesado por Security. |
| ANY | `/admin` | `admin_dashboard`: inicio administrativo. |
| GET, GET\|POST | `/admin/cita`, `/admin/cita/new` | `app_cita_index`, `app_cita_new`: lista y alta de citas. |
| GET\|POST, POST | `/admin/cita/{id}/edit`, `/admin/cita/{id}/estado` | `app_cita_edit`, `app_cita_estado`: edición y cambio rápido de estado. |
| GET, GET\|POST | `/admin/cliente`, `/admin/cliente/new` | `app_cliente_index`, `app_cliente_new`: clientes. |
| GET\|POST, GET, POST | `/admin/cliente/{id}/edit`, `/admin/cliente/{id}`, `/admin/cliente/{id}/estado` | Edición, ficha y activar/suspender cliente. |
| GET, GET\|POST | `/admin/empleado`, `/admin/empleado/new` | `app_empleado_index`, `app_empleado_new`: empleados. |
| GET\|POST, GET, POST | `/admin/empleado/{id}/edit`, `/admin/empleado/{id}`, `/admin/empleado/{id}/estado` | Edición, ficha y activar/suspender empleado. |
| GET, GET\|POST | `/admin/mascota`, `/admin/mascota/new` | `app_mascota_index`, `app_mascota_new`: mascotas. |
| GET, GET\|POST, POST | `/admin/mascota/{id}`, `/admin/mascota/{id}/edit`, `/admin/mascota/{id}` | Ficha, edición y eliminación de mascota. La ruta de eliminación solo acepta POST. |
| GET, GET\|POST | `/admin/servicio`, `/admin/servicio/new` | `app_servicio_index`, `app_servicio_new`: servicios. |
| GET\|POST, POST | `/admin/servicio/{id}/edit`, `/admin/servicio/{id}` | `app_servicio_edit`, `app_servicio_delete`: edición y eliminación. |
| GET | `/cliente/perfil` | `app_portal_cliente_perfil`: perfil del cliente autenticado. |
| GET | `/cliente/citas` | `app_portal_cliente_citas`: citas propias. |
| GET\|POST | `/cliente/citas/nueva` | `app_portal_cliente_reserva`: solicitud de cita. Admite `?servicio=<id>` para preseleccionar un servicio activo. |
| GET | `/cliente/citas/disponibilidad` | `app_portal_cliente_disponibilidad`: devuelve JSON de citas ocupadas para `?fecha=YYYY-MM-DD`. |
| GET | `/cliente/mascotas` | `app_portal_cliente_mascotas`: mascotas propias. |

Para obtener la lista actualizada directamente desde Symfony:

```bash
php bin/console debug:router --show-controllers
```

## 9. Interfaz

Las plantillas públicas están en `templates/publico/`, el portal en
`templates/cliente/`, el panel en `templates/admin/` y las pantallas de
autenticación en `templates/security/` y `templates/registration/`.

`templates/base.html.twig` carga el entrypoint `app` de ImportMap. La navegación
pública incluye Inicio, Servicios, Sobre nosotros y Contacto; los dos últimos
enlazan a secciones de la portada, no a páginas independientes. La cuenta
autenticada muestra nombre e iniciales y enlaces según rol; no hay campo de foto
de perfil en `User`. El layout administrativo comparte un menú lateral
adaptable a móvil. Los formularios de alta/edición se reutilizan en modales y
componentes Twig.

Hay JavaScript para el menú móvil, listados administrativos (búsqueda, filtros
y paginación en cliente), visibilidad de contraseña y algunos eventos Turbo.
El catálogo público tiene estilos propios; el resto comparte los tokens y
estilos de Tailwind del proyecto.

## 10. Validaciones y seguridad

- El proveedor de autenticación busca usuarios por email; Symfony aplica el
  hasher configurado automáticamente. Las contraseñas no se guardan en claro.
- Las reglas `access_control` protegen `/admin`, `/empleado` y `/cliente`; los
  controladores administrativos y el portal de cliente añaden `IsGranted`.
- Formularios Symfony aplican validaciones de email, campos obligatorios,
  longitudes, contraseñas repetidas y fecha futura en solicitudes de cita.
  Los formularios Symfony tienen protección CSRF; operaciones sensibles de
  cambio de estado y borrado verifican tokens explícitamente.
- El servicio de citas serializa la comprobación y escritura mediante Symfony
  Lock y consulta solapamientos de intervalos, excluyendo la cita editada.
- La subida de fotos valida tamaño, MIME/extensión y contenido decodificable;
  el servidor vuelve a validar el archivo y solo admite JPEG, PNG y WebP.
- No se encontró configuración de verificación de correo, recuperación de
  contraseña ni proveedor externo de identidad.

## 11. Archivos

Las imágenes de mascotas se guardan como
`public/uploads/mascotas/<nombre-aleatorio>.webp`; la base de datos conserva
solo esa ruta relativa. `MascotaImageStorage` usa GD, normaliza la salida a
WebP, escribe primero un temporal y sustituye la foto anterior al completar la
edición. Si no se selecciona una imagen al editar, conserva la actual.

El formulario limita el original a 5 MiB y acepta `.jpg`, `.jpeg`, `.png` y
`.webp`. `public/.user.ini` declara `upload_max_filesize=5M` y
`post_max_size=8M`. El servidor PHP usado en desarrollo/producción debe aplicar
un límite compatible: `.user.ini` no se aplica en todos los SAPI; verificar
`php.ini`/PHP-FPM o la configuración del servidor antes de depender de cargas
entre 2 y 5 MiB.

`Producto.imagen` existe como campo de datos, pero no hay flujo de subida ni
gestión de imágenes de productos implementado.

## 12. Instalación

### Requisitos

- PHP 8.4 o superior con `ctype`, `iconv` y `gd` habilitados (GD debe incluir
  WebP).
- Composer, PostgreSQL 16 compatible y, opcionalmente, Symfony CLI.
- Docker y Docker Compose si se desea levantar la base de datos o Mailpit en
  contenedores.

### Configuración local con Docker para servicios

Docker Compose define una base de datos PostgreSQL y, mediante
`compose.override.yaml`, Mailpit. **No define un contenedor para ejecutar PHP o
la aplicación web**; esos procesos se ejecutan en el host.

```bash
docker compose up -d
docker compose ps
docker compose port database 5432
```

El puerto del host puede ser asignado dinámicamente por Compose. Ajusta
`DATABASE_URL` en `.env.local` al puerto publicado, base de datos y credenciales
configuradas, por ejemplo:

```dotenv
DATABASE_URL="postgresql://<usuario>:<contraseña>@127.0.0.1:<puerto-host>/<base>?serverVersion=16&charset=utf8"
```

No guardes credenciales reales en `.env` ni en el repositorio. Usa `.env.local`
o variables de entorno; los valores de Compose son solo valores de desarrollo.
El `MAILER_DSN` predeterminado es `null://null`, por lo que el correo no se
envía. Para probarlo, configura el DSN SMTP hacia el puerto de Mailpit publicado.
En el entorno de pruebas Doctrine añade el sufijo `_test` al nombre de la base
de datos; configura un `DATABASE_URL` válido para ese entorno.

Variables principales:

| Variable | Finalidad |
|---|---|
| `APP_ENV`, `APP_SECRET` | Entorno de Symfony y secreto de la aplicación. |
| `DATABASE_URL` | Conexión Doctrine/PostgreSQL. |
| `MAILER_DSN` | Transporte de correo; el valor predeterminado desactiva el envío. |
| `MESSENGER_TRANSPORT_DSN` | Transporte async; por defecto usa Doctrine. |
| `LOCK_DSN` | Almacén para bloqueos Symfony; el valor predeterminado es `flock`, adecuado para desarrollo local. |
| `DEFAULT_URI`, `APP_SHARE_DIR` | URL base para generación de enlaces y directorio compartido configurado. |
| `POSTGRES_VERSION`, `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` | Imagen y credenciales del servicio PostgreSQL en Compose. |

Después:

```bash
composer install
php bin/console doctrine:migrations:migrate
symfony serve -d
```

Si Symfony CLI no está instalado, puede utilizarse el servidor de desarrollo
disponible en el entorno o PHP local, teniendo en cuenta sus límites de subida.
Para cargar datos demo:

```bash
php bin/console doctrine:fixtures:load --no-interaction
```

Fixtures son para desarrollo y el comando normalmente vacía las tablas antes
de cargar; no lo ejecutes sobre datos que quieras conservar. Usa
`--append` cuando corresponda y comprueba el entorno antes de cargar. Las
cuentas que crea usan una contraseña común de demostración definida en el
código de fixtures; cámbiala y no utilices esas cuentas en producción.

## 13. Comandos útiles

```bash
# Servidor de desarrollo y consola
symfony serve -d
php bin/console about
php bin/console debug:router --show-controllers

# Base de datos y migraciones
docker compose up -d
docker compose ps
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load --no-interaction
php bin/console messenger:consume async -vv

# Frontend y pruebas
php bin/console tailwind:build
php bin/console asset-map:compile
php bin/phpunit
```

Composer también define `composer install` y ejecuta tareas Flex de caché,
instalación de assets e ImportMap durante instalación/actualización.

## 14. Estado del proyecto

### Implementado

- Sitio público PAWS y catálogo público de servicios con precios por tamaño.
- Registro, login/logout y navegación de cliente autenticado.
- Portal de cliente con perfil de consulta, mascotas y citas propias.
- Solicitudes de cita con disponibilidad, bloqueo de intervalos solapados y
  estado inicial pendiente.
- Gestión administrativa de clientes, empleados, mascotas, servicios y citas;
  activación/suspensión de usuarios y acciones rápidas para citas.
- Subida de fotografías de mascotas y conversión a WebP.
- Entidades y migraciones para tarifas, pagos, productos y ventas.
- Pruebas funcionales/de servicio para portal, páginas públicas, seguridad,
  disponibilidad y almacenamiento de imágenes.

### Pendiente o no implementado

- No hay portal ni operaciones para empleados, aunque existe `ROLE_EMPLEADO` y
  la regla de acceso `/empleado/*`.
- No hay CRUD, inventario, checkout o reportes para productos, ventas y pagos;
  sus entidades y algunos datos demo no constituyen esos módulos.
- El panel muestra enlaces `#` para Productos, Reportes y Configuración; no
  corresponden a páginas funcionales. El dashboard actual es básico.
- El CRUD de servicios no administra `ServicioTarifa`; la reserva necesita que
  exista una tarifa para el tamaño de la mascota.
- El perfil de cliente es de consulta; no incluye edición de datos ni foto
  personal. Tampoco se encontró un sistema de pagos en línea.
- La nota existente en `docs/CORRECCIONES PAWS.txt` señala como pendiente
  impedir la eliminación de mascotas enlazadas a citas; el controlador actual
  intenta borrar directamente y la restricción de base de datos puede impedirlo.
- Confirmar en cada despliegue el límite efectivo de subida PHP de 5 MiB y
  configurar credenciales, correo, transporte Messenger y almacén de locks
  apropiados para producción.
