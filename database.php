<?php
require_once __DIR__ . '/env_loader.php';

class Database {
    private $host;
    private $dbname;
    private $username;
    private $password;
    private $pdo;
    
    public function __construct() {
        $this->host = env('DB_HOST', 'localhost');
        $this->dbname = env('DB_NAME', 'sistema_rh');
        $this->username = env('DB_USERNAME', 'root');
        $this->password = env('DB_PASSWORD', '');
    }
    
    public function connect() {
        try {
            $this->pdo = new PDO("mysql:host={$this->host};dbname={$this->dbname};charset=utf8", 
                                $this->username, $this->password, [
                                    PDO::ATTR_TIMEOUT => 10,
                                    PDO::ATTR_PERSISTENT => false
                                ]);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $this->pdo;
        } catch(PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            
            // En lugar de die(), mostrar página de error
            if (!headers_sent()) {
                http_response_code(503);
                include_once __DIR__ . '/../error_pages/503.html';
                exit;
            }
            throw $e;
        }
    }
    
    public function getConnection() {
        return $this->pdo;
    }
}

function getCoahuilaTime() {
    $timezone = new DateTimeZone('America/Monterrey'); // Coahuila, Mexico timezone
    $date = new DateTime('now', $timezone);
    return $date;
}

function formatDateTimeForDB($datetime) {
    return $datetime->format('Y-m-d H:i:s');
}

function formatDateForDB($datetime) {
    return $datetime->format('Y-m-d');
}
?>