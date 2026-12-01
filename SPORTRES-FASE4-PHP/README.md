# SportRes · Fase 4 — Sistema web con PHP y MySQL

Reserva de canchas deportivas con tres roles: **Cliente**, **Personal operativo** y **Administrador**.
Proyecto semestral · Ingeniería Web (1SF133) · UTP · Grupo 2.

## Cuentas de demostración

| Rol | Correo | Contraseña |
|---|---|---|
| Cliente | cliente@sportres.com | Cliente123 |
| Personal operativo | operativo@sportres.com | Operativo123 |
| Administrador | admin@sportres.com | Admin123 |

## Qué incluye

| Caso de uso | Dónde está |
|---|---|
| CU-01 Iniciar sesión | `login.php`, `registro.php`, `salir.php` |
| CU-02 Consultar disponibilidad | `cliente/buscar.php`, `cliente/disponibilidad.php`, `operativo/disponibilidad.php` |
| CU-03 Reservar cancha | `cliente/confirmar.php` |
| CU-04 Cancelar o modificar reserva | `cliente/mis_reservas.php`, `cancelar.php`, `modificar.php` |
| CU-05 Gestionar instalaciones y horarios | `admin/instalaciones.php`, `horarios.php`, `bloqueos.php` |
| CU-06 Generar reportes | `admin/reportes.php` |
| CU-07 Gestionar roles y permisos | `admin/usuarios.php` |
| CU-08 Confirmar check-in | `operativo/dia.php` |
| CU-09 Registrar reserva presencial | `operativo/presencial.php` |

## Estructura

```
includes/   configuración, conexión, sesión y clases (Usuario, Instalacion, Horario, Bloqueo, Reserva, Sesion)
sql/        schema.sql (tablas), datos.sql (datos de demostración), sportres_completo.sql (ambos)
assets/     estilos.css (tema claro/oscuro) y app.js (accesibilidad)
cliente/ operativo/ admin/   pantallas de cada rol
docs/       contraste.py y contraste.txt (54 pares de color, 0 fallas)
```

## Correrlo en tu computador (XAMPP)

1. Copia la carpeta a `C:\xampp\htdocs\sportres`. Inicia **Apache** y **MySQL** en XAMPP.
2. En `http://localhost/phpmyadmin` crea la base de datos `sportres` (cotejamiento `utf8mb4_unicode_ci`) e importa `sql/sportres_completo.sql`.
3. Copia `includes/config.example.php` como `includes/config.php`. En XAMPP el usuario es `root` y la contraseña vacía.
4. Abre `http://localhost/sportres/`.

Para subirlo a un hosting, ver **GUIA_HOSTING.md**.

## Seguridad aplicada (RNF-02)

- Contraseñas con `password_hash` / `password_verify` (nunca se guardan en texto).
- Consultas preparadas con `mysqli` (no hay SQL armado con texto del usuario).
- Todo lo que se muestra pasa por `htmlspecialchars` (evita XSS).
- Token CSRF en cada formulario que cambia datos; cierre de sesión por POST.
- `session_regenerate_id` al iniciar sesión; cookie `HttpOnly` y `SameSite`.
- Cada página exige el rol correcto en el servidor (`Sesion::requerir`).
- La base de datos impide dos reservas activas en el mismo horario (llave única + `slot_activo`).
- Límite de 5 intentos fallidos de inicio de sesión por minuto.

## Reglas de negocio configurables (`includes/config.php`)

`horas_limite` (cancelar/modificar hasta 2 h antes), `dias_adelanto` (se reserva hasta 60 días antes), `zona` (America/Panama).
