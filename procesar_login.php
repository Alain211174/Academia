<?php
// Mostrar todos los errores
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Iniciar sesión ANTES de cualquier output
session_start();
// Limpiar error anterior
unset($_SESSION['error']);
// Variable para debug
$debug_info = [];
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
   try {
       // Obtener datos del formulario
       $email = trim($_POST['email']);
       $password = trim($_POST['password']);
       // Guardar info para debug
       $debug_info['email'] = $email;
       $debug_info['password'] = $password;
       // Validaciones básicas
       if(empty($email) || empty($password)) {
           throw new Exception('Todos los campos son obligatorios.');
       }
       // Validar formato de email
       if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
           throw new Exception('El formato del correo electrónico no es válido.');
       }
       // Conectar a la base de datos
       require_once 'conexion.php';
       $database = new Conexion();
       $conn = $database->getConnection();
       if($conn === null) {
           throw new Exception('Error de conexión con la base de datos. Contacta al administrador.');
       }
       // Buscar usuario por email
       $query = "SELECT id, nombre, email, password FROM usuarios WHERE email = :email LIMIT 1";
       $stmt = $conn->prepare($query);
       $stmt->bindParam(':email', $email);
       if(!$stmt->execute()) {
           throw new Exception('Error en la consulta de la base de datos.');
       }
       if($stmt->rowCount() == 1) {
           $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
           // Guardar info para debug
           $debug_info['usuario_db'] = $usuario;
           $debug_info['password_verify'] = password_verify($password, $usuario['password']);
           $debug_info['hash_length'] = strlen($usuario['password']);
           // Verificar contraseña
           if($debug_info['password_verify']) {
               // Login exitoso - crear sesión
               $_SESSION['user_id'] = $usuario['id'];
               $_SESSION['user_name'] = $usuario['nombre'];
               $_SESSION['user_email'] = $usuario['email'];
               $_SESSION['logged_in'] = true;
               // Redirigir a votacion.php
               header("Location: votacion.php");
               exit;
           } else {
               // Mostrar página de debug en caso de error
               mostrarPaginaDebug($debug_info, 'Contraseña incorrecta.');
           }
       } else {
           throw new Exception('Usuario no encontrado. Verifica tu email o regístrate.');
       }
   } catch (Exception $e) {
       mostrarPaginaDebug($debug_info, $e->getMessage());
   }
} else {
   // Si acceden directamente al archivo sin enviar formulario
   $_SESSION['error'] = 'Acceso no permitido.';
   header("Location: index.php");
   exit;
}
// Función para mostrar página de debug
function mostrarPaginaDebug($debug_info, $error_message) {
   ?>
<!DOCTYPE html>
<html>
<head>
<title>Debug - Error de Login</title>
<style>
           body { font-family: Arial, sans-serif; margin: 20px; }
           .debug { background: #f4f4f4; padding: 15px; border-radius: 5px; margin: 10px 0; }
           .error { color: red; font-weight: bold; }
</style>
</head>
<body>
<h1>Error en el Login</h1>
<div class="error"><?php echo htmlspecialchars($error_message); ?></div>
<h2>Información de Debug:</h2>
<div class="debug">
<pre><?php print_r($debug_info); ?></pre>
</div>
<h2>Análisis:</h2>
<div class="debug">
<?php
           if(isset($debug_info['usuario_db'])) {
               echo "<p><strong>Hash en BD:</strong> " . $debug_info['usuario_db']['password'] . "</p>";
               echo "<p><strong>Longitud del hash:</strong> " . $debug_info['hash_length'] . " caracteres</p>";
               echo "<p><strong>Resultado de password_verify:</strong> " . ($debug_info['password_verify'] ? 'TRUE' : 'FALSE') . "</p>";
               if($debug_info['hash_length'] < 50) {
                   echo "<p class='error'>⚠️ El hash parece ser demasiado corto. ¿Estás seguro de que se usó password_hash()?</p>";
               }
           }
           ?>
</div>
<a href="index.php">Volver al login</a>
</body>
</html>
<?php
   exit;
}
?>