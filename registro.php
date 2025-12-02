<?php
include('conexion.php');
echo '<link rel="stylesheet" href="assets/css/estilos.css">';

// Procesar registro si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // capturar y sanitizar datos del formulario
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $rol = 'user';

    // VERFICAR SI EL EMAIL YA ESTÁ REGISTRADO

    $verificar = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
    $verificar->bind_param("s", $email);
    $verificar->execute();
    $verificar->store_result();

    
    if ($verificar->num_rows > 0) { 
        echo "⚠️ El correo ya está registrado. <a href='index.php'>Iniciar sesión</a>";
    } else {
        // Insertar nuevo usuario
        $sql = "INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql); //prepare evita inyección SQL, acepta datos no codigo sql
        $stmt->bind_param("ssss", $nombre, $email, $password, $rol);

        if ($stmt->execute()) {
            echo "✅ Registro exitoso. <a href='index.php'>Iniciar sesión</a>";
        } else {
            echo "❌ Error: " . $stmt->error;
        }
    }
}
?>

<!-- Formulario HTML -->
<h2>Registro de Usuario</h2>
<form method="POST">
    <label>Nombre:</label><br>
    <input type="text" name="nombre" required><br><br>

    <label>Email:</label><br>
    <input type="email" name="email" required><br><br>

    <label>Contraseña:</label><br>
    <input type="password" name="password" required><br><br>

    <input type="submit" value="Registrarse">
</form>
