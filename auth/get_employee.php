<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (isset($_GET['num_ficha'])) {
    $num_ficha = trim($_GET['num_ficha']);
    
    try {
        $db = new Database();
        $pdo = $db->connect();
        
        $stmt = $pdo->prepare("SELECT nombre, puesto FROM empleados WHERE num_ficha = ?");
        $stmt->execute([$num_ficha]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($employee) {
            echo json_encode([
                'success' => true,
                'nombre' => $employee['nombre'],
                'puesto' => $employee['puesto']
            ]);
        } else {
            echo json_encode(['success' => false]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false]);
    }
} else {
    echo json_encode(['success' => false]);
}
?>