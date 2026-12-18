# Sistema de reservación de eventos

Proyecto académico en PHP 8.0+ (PDO MySQL, mbstring), JavaScript, CSS y MySQL/MariaDB de XAMPP. No requiere Composer ni npm.

## Ejecutar desde Visual Studio Code (Windows)

1. Extrae el ZIP. En XAMPP Control Panel inicia **MySQL**. Apache no es necesario: PHP utiliza su servidor local.
2. En VS Code abre Archivo > Abrir carpeta y selecciona ReservacionEventos.
3. Presiona **Ctrl + Shift + B** y selecciona «Iniciar sistema de reservaciones» si aparece la opción.
4. Espera el mensaje [OK] y abre http://127.0.0.1:8080.
5. Mantén la terminal abierta. Para detener, Ctrl+C.

Alternativa desde Terminal > Nueva terminal:
```powershell
& "C:\xampp\php\php.exe" inicializar.php
& "C:\xampp\php\php.exe" -S 127.0.0.1:8080 -t public
```
Si tu XAMPP usa otra ruta, ajusta las rutas de PHP. Si MySQL usa otro puerto o contraseña, edita app/config.php. Si 8080 está ocupado, cambia el puerto del comando de servidor y del navegador.

No se debe importar un SQL manualmente. inicializar.php llama a app/database.php, que crea reservacion_eventos y las tres tablas si no existen. No elimina información al reiniciar. Si ya tienes otra base con el mismo nombre y esquema distinto, cambia database en config.php a un nombre nuevo. La cuenta MySQL debe tener permisos CREATE.

## Uso
- Registra un evento con nombre, descripción, fecha/hora y ubicación.
- Registra un cliente con nombre, apellido, correo único y teléfono.
- En Reservaciones selecciona evento y cliente, y guarda. Se permite una reservación por pareja evento-cliente; edita el estado para cancelar o confirmar.
- Consulta, filtra, edita o elimina los registros. Para borrar un evento/cliente, primero elimina sus reservaciones relacionadas. No hay datos precargados.
- En Resumen se muestran cantidades, próximos eventos y reservaciones recientes.

## Estructura MVC
- app/database.php: conexión y creación automática.
- app/config.php: parámetros MySQL.
- app/Modelo.php: CRUD con PDO y consultas preparadas.
- app/Controlador.php: procesamiento y validación del servidor.
- public/index.php: vista web y coordinación de solicitudes.
- public/assets/: CSS y JavaScript.

## Modelo relacional
Eventos (evento_id PK, nombre, descripcion, fecha, ubicacion)
Clientes (cliente_id PK, nombre, apellido, email UNIQUE, telefono)
Reservaciones (reservacion_id PK, evento_id FK, cliente_id FK, fecha_reserva, estado, UNIQUE(evento_id, cliente_id)).
Cada evento y cada cliente pueden relacionarse con varias reservaciones.

## Pruebas manuales
1. Crear evento con fecha futura.
2. Crear cliente con email válido.
3. Crear reserva y comprobar Resumen.
4. Intentar duplicar la reserva o correo: debe mostrar error.
5. Editar reserva a Cancelada, verificar contador.
6. Buscar registros, editar y eliminar. Intentar borrar un cliente reservado: debe bloquearse.
7. Reiniciar servidor: los registros deben permanecer.
8. Detener MySQL: comprobar mensaje de conexión; volver a iniciarlo.

Uso académico local; no incluye autenticación, roles, pagos ni despliegue público. No publiques en Internet con credenciales de XAMPP.
