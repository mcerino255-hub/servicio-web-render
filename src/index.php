```php
<?php
require __DIR__ . '/vendor/autoload.php';
// ============================================
// CONEXIÓN A MYSQL
// ============================================

$host = getenv('MYSQL_HOST') ?: 'db';
$user = getenv('MYSQL_USER') ?: 'usuario';
$password = getenv('MYSQL_PASSWORD') ?: '';
$database = getenv('MYSQL_DATABASE') ?: 'practica';
$port = (int)(getenv('MYSQL_PORT') ?: 3306);

$mensaje = '';
$tipoMensaje = '';

try {
    $conexion = mysqli_init();

$usarSSL = getenv('MYSQL_SSL') === 'true';

if ($usarSSL) {
    $conexion->ssl_set(null, null, null, null, null);
}

$opciones = $usarSSL ? MYSQLI_CLIENT_SSL : 0;

$conexion->real_connect(
    $host,
    $user,
    $password,
    $database,
    $port,
    null,
    $opciones
);

$conexion->set_charset("utf8mb4");
    // Crear tabla si no existe
    $conexion->query("
        CREATE TABLE IF NOT EXISTS registros_comunitarios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(150) NOT NULL,
            email VARCHAR(150) NOT NULL,
            telefono VARCHAR(30) NOT NULL,
            ocupacion VARCHAR(100) NOT NULL,
            creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // ============================================
    // REGISTRAR PERSONA
    // ============================================

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $accion = $_POST['accion'] ?? '';

        if ($accion === 'registrar') {
            $nombre = trim($_POST['nombre'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $ocupacion = trim($_POST['ocupacion'] ?? '');

            if ($nombre && filter_var($email, FILTER_VALIDATE_EMAIL) && $telefono && $ocupacion) {
                $stmt = $conexion->prepare("
                    INSERT INTO registros_comunitarios
                    (nombre, email, telefono, ocupacion)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->bind_param("ssss", $nombre, $email, $telefono, $ocupacion);
                $stmt->execute();

                $mensaje = "¡Registro agregado correctamente!";
                $tipoMensaje = "success";
                $stmt->close();
            } else {
                $mensaje = "Verifica que todos los campos estén completos y que el correo sea válido.";
                $tipoMensaje = "error";
            }
        }

        // ============================================
        // ACTUALIZAR REGISTRO
        // ============================================

        if ($accion === 'actualizar') {
            $id = (int)($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $ocupacion = trim($_POST['ocupacion'] ?? '');

            if ($id > 0 && $nombre && filter_var($email, FILTER_VALIDATE_EMAIL) && $telefono && $ocupacion) {
                $stmt = $conexion->prepare("
                    UPDATE registros_comunitarios
                    SET nombre=?, email=?, telefono=?, ocupacion=?
                    WHERE id=?
                ");

                $stmt->bind_param("ssssi", $nombre, $email, $telefono, $ocupacion, $id);
                $stmt->execute();
                $stmt->close();

                $mensaje = "Registro actualizado correctamente.";
                $tipoMensaje = "success";
            } else {
                $mensaje = "No se pudo actualizar. Revisa los datos.";
                $tipoMensaje = "error";
            }
        }

        // ============================================
        // ELIMINAR REGISTRO
        // ============================================

        if ($accion === 'eliminar') {
            $id = (int)($_POST['id'] ?? 0);

            if ($id > 0) {
                $stmt = $conexion->prepare("
                    DELETE FROM registros_comunitarios WHERE id=?
                ");

                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();

                $mensaje = "Registro eliminado correctamente.";
                $tipoMensaje = "success";
            }
        }
        // ============================================
        // ENVIAR CORREO
        // ============================================

        if ($accion === 'enviar_correo') {

            $id = (int)($_POST['id'] ?? 0);

            if ($id > 0) {

                $stmt = $conexion->prepare("
                    SELECT nombre, email
                    FROM registros_comunitarios
                    WHERE id = ?
                ");

                $stmt->bind_param("i", $id);
                $stmt->execute();

                $persona = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($persona) {

                    try {

                        $apiKey = getenv('BREVO_API_KEY');
                        $senderEmail = getenv('BREVO_SENDER_EMAIL');

                        if (!$apiKey || !$senderEmail) {
                            throw new Exception('Falta configurar la API de Brevo.');
                        }

                        $datosCorreo = [
                            'sender' => [
                                'name' => 'Portal de Registro Comunitario',
                                'email' => $senderEmail
                            ],
                            'to' => [
                                [
                                    'email' => $persona['email'],
                                    'name' => $persona['nombre']
                                ]
                            ],
                            'subject' => 'Mensaje del Portal de Registro Comunitario',
                            'htmlContent' => '
                                <h2>Hola, ' . htmlspecialchars($persona['nombre'], ENT_QUOTES, 'UTF-8') . '</h2>
                                <p>Te enviamos un saludo desde el Portal de Registro Comunitario.</p>
                                <p>Gracias por formar parte de nuestra comunidad.</p>
                            ',
                            'textContent' => 'Hola, ' . $persona['nombre'] . '. Te enviamos un saludo desde el Portal de Registro Comunitario.'
                        ];

                        $opciones = [
                            'http' => [
                                'header' => [
                                    'accept: application/json',
                                    'api-key: ' . $apiKey,
                                    'content-type: application/json'
                                ],
                                'method' => 'POST',
                                'content' => json_encode($datosCorreo),
                                'ignore_errors' => true,
                                'timeout' => 20
                            ]
                        ];

                        $contexto = stream_context_create($opciones);

                        $respuesta = file_get_contents(
                            'https://api.brevo.com/v3/smtp/email',
                            false,
                            $contexto
                        );

                        $codigoHTTP = 0;

                        foreach ($http_response_header as $encabezado) {
                            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $encabezado, $coincidencia)) {
                                $codigoHTTP = (int)$coincidencia[1];
                            }
                        }

                        if ($respuesta !== false && $codigoHTTP >= 200 && $codigoHTTP < 300) {
                            $mensaje = "Correo enviado correctamente a " . $persona['email'];
                            $tipoMensaje = "success";
                        } else {
                            error_log('Error Brevo HTTP: ' . $codigoHTTP . ' Respuesta: ' . $respuesta);
                            $mensaje = "No se pudo enviar el correo. Verifica la configuración de Brevo.";
                            $tipoMensaje = "error";
                        }

                    } catch (\Throwable $e) {
                        error_log('Error de envío: ' . $e->getMessage());
                        $mensaje = "Ocurrió un error al intentar enviar el correo.";
                        $tipoMensaje = "error";
                    }
                } else {
                    $mensaje = "No se encontró el registro seleccionado.";
                    $tipoMensaje = "error";
                }

            } else {
                $mensaje = "Identificador de registro no válido.";
                $tipoMensaje = "error";
            }
        }
    }

    // ============================================
    // CONSULTAR REGISTROS
    // ============================================

    $resultado = $conexion->query("
        SELECT * FROM registros_comunitarios ORDER BY id DESC
    ");

} catch (Throwable $e) {
    error_log($e->getMessage());
    $mensaje = "No se pudo conectar con la base de datos. Verifica la configuración de Docker.";
    $tipoMensaje = "error";
    $resultado = false;
}

function escapar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal de Registro Comunitario</title>

    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css" rel="stylesheet">

    <style>
        body {
            background: #f1f5f9;
            font-family: Arial, sans-serif;
        }

        header {
            background: linear-gradient(135deg, #1565c0, #283593);
            color: white;
            padding: 35px 20px;
            text-align: center;
            margin-bottom: 35px;
        }

        header h4 {
            font-weight: bold;
            margin-top: 0;
        }

        .contenedor {
            max-width: 1100px;
            margin: auto;
            padding: 0 15px 40px;
        }

        .panel {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,.07);
        }

        .panel h5 {
            color: #1565c0;
            font-weight: bold;
            margin-top: 0;
        }

        .btn-registrar {
            background: #1565c0;
            border-radius: 7px;
            width: 100%;
            margin-top: 10px;
        }

        .btn-registrar:hover {
            background: #0d47a1;
        }

        .tabla-contenedor {
            overflow-x: auto;
        }

        table th {
            background: #e3f2fd;
            color: #0d47a1;
        }

        .acciones {
            display: flex;
            gap: 5px;
        }

        .mensaje {
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .success {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .error {
            background: #ffebee;
            color: #c62828;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #64748b;
        }
    </style>
</head>

<body>

<header>
    <h4>Portal de Registro Comunitario</h4>
    <p>Administración y control de registros de la comunidad</p>
</header>

<div class="contenedor">

    <?php if ($mensaje): ?>
        <div class="mensaje <?= escapar($tipoMensaje) ?>">
            <?= escapar($mensaje) ?>
        </div>
    <?php endif; ?>

    <!-- FORMULARIO -->

    <div class="panel">

        <h5><i class="material-icons left">person_add</i>Registrar persona</h5>

        <form method="POST">

            <input type="hidden" name="accion" value="registrar">

            <div class="row">

                <div class="input-field col s12 m6">
                    <input type="text" id="nombre" name="nombre" maxlength="150" required>
                    <label for="nombre">Nombre completo</label>
                </div>

                <div class="input-field col s12 m6">
                    <input type="email" id="email" name="email" maxlength="150" required>
                    <label for="email">Correo electrónico</label>
                </div>

                <div class="input-field col s12 m6">
                    <input type="tel" id="telefono" name="telefono" maxlength="30" required>
                    <label for="telefono">Número de teléfono</label>
                </div>

                <div class="input-field col s12 m6">
                    <input type="text" id="ocupacion" name="ocupacion" maxlength="100" required>
                    <label for="ocupacion">Ocupación</label>
                </div>

            </div>

            <button type="submit" class="btn btn-registrar">
                <i class="material-icons left">save</i>
                Registrar persona
            </button>

        </form>

    </div>

    <!-- TABLA DE REGISTROS -->

    <div class="panel">

        <h5><i class="material-icons left">groups</i>Personas registradas</h5>

        <div class="tabla-contenedor">

            <table class="highlight responsive-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Teléfono</th>
                        <th>Ocupación</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($resultado && $resultado->num_rows > 0): ?>

                    <?php while ($persona = $resultado->fetch_assoc()): ?>

                        <tr>
                            <td><?= escapar($persona['id']) ?></td>
                            <td><?= escapar($persona['nombre']) ?></td>
                            <td><?= escapar($persona['email']) ?></td>
                            <td><?= escapar($persona['telefono']) ?></td>
                            <td><?= escapar($persona['ocupacion']) ?></td>

                            <td>
                                <div class="acciones">

                                    <button
                                        type="button"
                                        class="btn-small blue"
                                        onclick='editar(
                                            <?= json_encode($persona, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
                                        )'>
                                        <i class="material-icons">edit</i>
                                    </button>

                                    <form method="POST" onsubmit="return confirm('¿Deseas eliminar este registro?');">
                                        <input type="hidden" name="accion" value="eliminar">

                                        <input type="hidden" name="id" value="<?= escapar($persona['id']) ?>">

                                        <button type="submit" class="btn-small red">
                                            <i class="material-icons">delete</i>
                                        </button>
                                    </form>
<form method="POST" onsubmit="return confirm('¿Deseas enviar un correo a esta persona?');">
    <input type="hidden" name="accion" value="enviar_correo">
    <input type="hidden" name="id" value="<?= escapar($persona['id']) ?>">

    <button type="submit" class="btn-small green" title="Enviar correo">
        <i class="material-icons">email</i>
    </button>
</form>

                                </div>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="center-align">
                            No hay personas registradas todavía.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- FORMULARIO DE EDICIÓN -->

    <div class="panel" id="panelEditar" style="display:none;">

        <h5><i class="material-icons left">edit</i>Editar registro</h5>

        <form method="POST">

            <input type="hidden" name="accion" value="actualizar">
            <input type="hidden" name="id" id="editar_id">

            <div class="row">

                <div class="input-field col s12 m6">
                    <input type="text" name="nombre" id="editar_nombre" required>
                    <label class="active" for="editar_nombre">Nombre completo</label>
                </div>

                <div class="input-field col s12 m6">
                    <input type="email" name="email" id="editar_email" required>
                    <label class="active" for="editar_email">Correo electrónico</label>
                </div>

                <div class="input-field col s12 m6">
                    <input type="tel" name="telefono" id="editar_telefono" required>
                    <label class="active" for="editar_telefono">Teléfono</label>
                </div>

                <div class="input-field col s12 m6">
                    <input type="text" name="ocupacion" id="editar_ocupacion" required>
                    <label class="active" for="editar_ocupacion">Ocupación</label>
                </div>

            </div>

            <button type="submit" class="btn blue">
                <i class="material-icons left">save</i>
                Guardar cambios
            </button>

            <button type="button" class="btn grey" onclick="cancelarEdicion()">
                Cancelar
            </button>

        </form>

    </div>

</div>

<footer>
    Portal de Registro Comunitario | Sistema desarrollado con PHP, MySQL y Docker
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

<script>

function editar(persona) {

    document.getElementById('editar_id').value = persona.id;
    document.getElementById('editar_nombre').value = persona.nombre;
    document.getElementById('editar_email').value = persona.email;
    document.getElementById('editar_telefono').value = persona.telefono;
    document.getElementById('editar_ocupacion').value = persona.ocupacion;

    document.getElementById('panelEditar').style.display = 'block';

    document.getElementById('panelEditar').scrollIntoView({
        behavior: 'smooth'
    });
}

function cancelarEdicion() {
    document.getElementById('panelEditar').style.display = 'none';
}

</script>

</body>
</html>
```
