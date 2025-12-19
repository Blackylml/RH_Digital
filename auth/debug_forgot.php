<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Debug Forgot Password</h1>";

echo "<h2>1. Include init.php</h2>";
try {
    require_once __DIR__ . '/../config/init.php';
    echo "✅ init.php incluido correctamente<br>";
    echo "RH_SYSTEM definido: " . (defined('RH_SYSTEM') ? 'SÍ' : 'NO') . "<br>";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<h2>2. Verificar funciones env()</h2>";
echo "env('SMTP_HOST'): " . (function_exists('env') ? env('SMTP_HOST') : 'función env no existe') . "<br>";
echo "env('SMTP_USERNAME'): " . (function_exists('env') ? env('SMTP_USERNAME') : 'función env no existe') . "<br>";
echo "env('SMTP_FROM_EMAIL'): " . (function_exists('env') ? env('SMTP_FROM_EMAIL') : 'función env no existe') . "<br>";

echo "<h2>3. Include mailer.php</h2>";
try {
    require_once __DIR__ . '/../includes/mailer.php';
    echo "✅ mailer.php incluido correctamente<br>";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "Stack trace:<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<h2>4. Crear instancia de Mailer</h2>";
try {
    $mailer = new Mailer();
    echo "✅ Mailer instanciado correctamente<br>";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "Stack trace:<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<h2>5. Verificar conexión DB</h2>";
try {
    $database = new Database();
    $db = $database->connect();
    echo "✅ Conexión DB exitosa<br>";

    $stmt = $db->query("SHOW TABLES LIKE 'password_resets'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Tabla password_resets existe<br>";

        $stmt = $db->query("DESCRIBE password_resets");
        echo "<pre>";
        print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
        echo "</pre>";
    } else {
        echo "❌ Tabla password_resets NO existe<br>";
    }
} catch (Exception $e) {
    echo "❌ Error DB: " . $e->getMessage() . "<br>";
}

echo "<h2>6. Verificar tabla empleados y correos</h2>";
try {
    $database = new Database();
    $db = $database->connect();
    $stmt = $db->query("SELECT COUNT(*) as total, COUNT(correo) as con_correo FROM empleados WHERE correo IS NOT NULL AND correo != ''");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total empleados: " . $result['total'] . "<br>";
    echo "Empleados con correo: " . $result['con_correo'] . "<br>";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<h2>Conclusión</h2>";
echo "Si todos los checks están en ✅, el sistema debería funcionar.";
?>