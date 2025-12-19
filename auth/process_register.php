<?php
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $num_ficha = trim($_POST['num_ficha']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    if ($password !== $confirm_password) {
        header('Location: register.php?error=passwords_dont_match');
        exit;
    }
    
    try {
        $db = new Database();
        $pdo = $db->connect();
        
        // Verificar que el empleado existe
        $stmt = $pdo->prepare("SELECT num_ficha FROM empleados WHERE num_ficha = ?");
        $stmt->execute([$num_ficha]);
        if (!$stmt->fetch()) {
            header('Location: register.php?error=employee_not_found');
            exit;
        }
        
        // Verificar que el username no esté tomado
        $stmt = $pdo->prepare("SELECT username FROM usuarios WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            header('Location: register.php?error=username_taken');
            exit;
        }
        
        // Verificar que el email no esté tomado
        $stmt = $pdo->prepare("SELECT email FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            header('Location: register.php?error=email_taken');
            exit;
        }
        
        // Obtener el ID más grande y sumarle 1
        $stmt = $pdo->query("SELECT IFNULL(MAX(id), 0) + 1 AS next_id FROM usuarios");
        $next_id = $stmt->fetch(PDO::FETCH_ASSOC)['next_id'];

        // Insertar usuario con ID manual
        $stmt = $pdo->prepare("
            INSERT INTO usuarios (id, num_ficha, username, password, tipo_usuario, email)
            VALUES (?, ?, ?, ?, 'empleado', ?)
        ");
        $stmt->execute([$next_id, $num_ficha, $username, $password, $email]);
        
        header('Location: register.php?success=1');
        exit;
        
    } catch (Exception $e) {
        // DEBUG: Mostrar error real
        die('Error: ' . $e->getMessage() . '<br>Trace: ' . $e->getTraceAsString());
        header('Location: register.php?error=system');
        exit;
    }
} else {
    header('Location: register.php');
    exit;
}
?>