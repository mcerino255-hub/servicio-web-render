
<?php
$host = getenv("MYSQL_HOST");
$usuario = getenv("MYSQL_USER");
$password = getenv("MYSQL_PASSWORD");
$base_datos = getenv("MYSQL_DATABASE");
$puerto = (int)(getenv("MYSQL_PORT") ?: 3306);

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $conexion = mysqli_init();
        $conexion->ssl_set(NULL, NULL, NULL, NULL, NULL);

        $conexion->real_connect(
            $host,
            $usuario,
            $password,
            $base_datos,
            $puerto,
            NULL,
            MYSQLI_CLIENT_SSL
        );

        $conexion->set_charset("utf8mb4");

        $nombre = trim($_POST["nombre"] ?? "");
        $correo = trim($_POST["correo"] ?? "");
        $clave = $_POST["password"] ?? "";

        if ($nombre === "" || !filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($clave) < 8) {
            throw new Exception("Revisa los datos. La contraseña debe tener al menos 8 caracteres.");
        }

        $hash = password_hash($clave, PASSWORD_DEFAULT);

        $consulta = $conexion->prepare(
            "INSERT INTO usuarios (nombre, correo, password) VALUES (?, ?, ?)"
        );

        $consulta->bind_param("sss", $nombre, $correo, $hash);
        $consulta->execute();

        $mensaje = "Usuario registrado correctamente.";

        $consulta->close();
        $conexion->close();

    } catch (Throwable $e) {
        $mensaje = "No se pudo completar el registro. Comprueba los datos o intenta nuevamente.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de usuarios</title>
</head>
<body>
    <h1>Registro de usuarios</h1>

    <?php if ($mensaje !== ""): ?>
        <p><?php echo htmlspecialchars($mensaje); ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Nombre:</label><br>
        <input type="text" name="nombre" required><br><br>

        <label>Correo electrónico:</label><br>
        <input type="email" name="correo" required><br><br>

        <label>Contraseña:</label><br>
        <input type="password" name="password" minlength="8" required><br><br>

        <button type="submit">Registrar usuario</button>
    </form>
</body>
</html>
