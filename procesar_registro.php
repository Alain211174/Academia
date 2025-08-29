<?php
// Incluir la clase Usuario
require_once 'usuario.php';

if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['registrar'])) {
    
    // Crear instancia de Usuario
    $usuario = new Usuario();
    
    // Asignar valores desde el formulario
    $usuario->nombre = $_POST['name'];
    $usuario->email = $_POST['email'];
    $usuario->password = $_POST['password'];
    
    // Validaciones básicas
    if(empty($usuario->nombre) || empty($usuario->email) || empty($usuario->password)) {
        echo "<script>alert('Todos los campos son obligatorios.'); window.history.back();</script>";
        exit;
    }
    
    // Verificar si el email ya existe
    if($usuario->emailExiste()) {
        echo "<script>alert('El correo electrónico ya está registrado.'); window.history.back();</script>";
        exit;
    }
    
    // Crear el usuario
    if($usuario->crear()) {
        echo "<script>alert('Registro exitoso.'); window.location.href='index.php';</script>";
    } else {
        echo "<script>alert('Error en el registro. Intenta nuevamente.'); window.history.back();</script>";
    }
} else {
    // Redireccionar si se accede directamente
    header("Location: registro.php");
    exit;
}
?>