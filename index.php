<?php
session_start();
include('conexion.php');

$error = ""; 

function redirigirPorRol($rol) {
    $destinos = [
        'admin'        => 'dashboard_admin.php',
        'tech'         => 'dashboard_tech.php',
        'default'      => 'dashboard_tech.php'
    ];
    $url = $destinos[$rol] ?? $destinos['default']; 
    header("Location: $url");
    exit;
}

// Procesar formulario de login (cuando se envía con POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = $_POST['email'];
    $password = $_POST['password'];

    // Validar formato de email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El formato de email no es válido.";
    } else {
        // Consulta segura a BD
        $stmt = $conn->prepare("SELECT id, email, password, rol 
                                FROM usuarios WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email); // "s" = string
        $stmt->execute(); //metodo execute
        $res = $stmt->get_result(); //metodod get_result 

        // Si se encontró el usuario
        if ($res && $res->num_rows === 1) {
            $usuario = $res->fetch_assoc(); 

            // Verificar contraseña
            if (password_verify($password, $usuario['password'])) {
                session_regenerate_id(true); // Previene fijación de sesión
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['rol']        = $usuario['rol'];
                redirigirPorRol($usuario['rol']);
            } else {
                $error = "Contraseña incorrecta.";
            }
        } else {
            $error = "Usuario no registrado.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Login HELP-DESK</title>
  <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body>
  <h2>Iniciar Sesión</h2>

  <?php if ($error): ?>
    <p style="color:red;"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <form method="POST">
    <label>Email:</label><br>
    <input type="email" name="email" required><br><br>

    <label>Contraseña:</label><br>
    <input type="password" name="password" required><br><br>

    <input type="submit" value="Ingresar">
  </form>
 
  <p>¿No tenés cuenta? <a href="registro.php">Registrate aquí</a></p>
</body>
</html>
