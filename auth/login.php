<?php
define('RH_SYSTEM', true);
require_once '../config/session_config.php';
session_start();
require_once '../config/database.php';
require_once '../config/security.php';
require_once '../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar token CSRF
    csrf_validate();
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if (empty($username) || empty($password)) {
        header('Location: ../index.php?error=invalid');
        exit;
    }
    
    try {
        $db = new Database();
        $pdo = $db->connect();
        
        $stmt = $pdo->prepare("
            SELECT u.*, e.nombre, e.puesto 
            FROM usuarios u 
            JOIN empleados e ON u.num_ficha = e.num_ficha 
            WHERE u.username = ? AND u.password = ?
        ");
        $stmt->execute([$username, $password]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            if ($user['activo'] == 0) {
                header('Location: ../index.php?error=inactive');
                exit;
            }
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['num_ficha'] = $user['num_ficha'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nombre'] = $user['nombre'];
            $_SESSION['puesto'] = $user['puesto'];
            $_SESSION['tipo_usuario'] = $user['tipo_usuario'];
            $_SESSION['email'] = $user['email'];
            
            header('Location: ../dashboard.php');
            exit;
        } else {
            header('Location: ../index.php?error=invalid');
            exit;
        }
    } catch (Exception $e) {
        header('Location: ../index.php?error=system');
        exit;
    }
} else {
    header('Location: ../index.php');
    exit;
}
?>