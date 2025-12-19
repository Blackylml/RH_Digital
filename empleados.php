<?php
require_once __DIR__ . '/config/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'rh') {
    header('Location: index.php');
    exit;
}

// --- INICIO: Lógica de exportación CSV ---
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    try {
        $db = new Database();
        $pdo = $db->connect();
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="empleados_' . date('Y-m-d') . '.csv"');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        
        $output = fopen('php://output', 'w');
        
        // Add BOM for UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // CSV headers - usar coma como delimitador estándar
        fputcsv($output, ['Numero de Ficha', 'Nombre', 'Puesto', 'Fecha de Registro'], ',');
        
        // Get all employees
        $stmt = $pdo->prepare("SELECT num_ficha, nombre, puesto, fecha_registro FROM empleados ORDER BY num_ficha");
        $stmt->execute();
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            // Formatear la fecha para mejor legibilidad
            $fecha_formateada = '';
            if ($row['fecha_registro']) {
                $fecha = new DateTime($row['fecha_registro']);
                $fecha_formateada = $fecha->format('d/m/Y H:i:s');
            }
            
            fputcsv($output, [
                $row['num_ficha'],
                $row['nombre'],
                $row['puesto'],
                $fecha_formateada
            ], ',');
        }
        
        fclose($output);
        exit;
        
    } catch (Exception $e) {
        error_log("Error en exportación CSV: " . $e->getMessage());
        header('Location: empleados.php?status=error&message=' . urlencode('Error al exportar datos'));
        exit;
    }
}
// --- FIN: Lógica de exportación CSV ---

// Variables para el layout
$page_title = "Lista de Empleados";
$base_url = '';

// --- INICIO: Lógica para obtener datos ---
try {
    $db = new Database();
    $pdo = $db->connect();
    
    // Obtener todos los empleados
    $stmt = $pdo->prepare("SELECT num_ficha, nombre, puesto, fecha_registro FROM empleados ORDER BY num_ficha");
    $stmt->execute();
    $empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $empleados = [];
    $error = "Error al cargar datos: " . $e->getMessage();
    error_log($error);
}
// --- FIN: Lógica para obtener datos ---

ob_start();
?>

<div class="p-6 space-y-6 animate-fade-in">
    
    <!-- Mensajes de Alerta -->
    <?php if (isset($_GET['status']) && isset($_GET['message'])): ?>
        <?php if ($_GET['status'] === 'success'): ?>
            <div class="bg-green-50 dark:bg-green-900/20 border-l-4 border-green-500 rounded-xl p-6 shadow-lg">
                <p class="text-sm text-green-700 dark:text-green-300"><?php echo htmlspecialchars(urldecode($_GET['message'])); ?></p>
            </div>
        <?php elseif ($_GET['status'] === 'error'): ?>
            <div class="bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 rounded-xl p-6 shadow-lg">
                <p class="text-sm text-red-700 dark:text-red-300"><?php echo htmlspecialchars(urldecode($_GET['message'])); ?></p>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Header -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex flex-col md:flex-row justify-between items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-800 dark:text-white">Lista de Empleados</h1>
                <p class="text-gray-600 dark:text-gray-300 mt-1">Vista completa de todos los empleados registrados en el sistema</p>
            </div>
            <div class="flex items-center gap-4">
                <a href="dashboard.php" class="bg-gray-500 hover:bg-gray-600 text-white font-semibold py-2 px-4 rounded-xl flex items-center gap-2 transition-colors">
                    <i data-feather="arrow-left" class="w-5 h-5"></i>
                    Regresar
                </a>
                <a href="modules/empleados/index.php" class="bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded-xl flex items-center gap-2 transition-colors">
                    <i data-feather="settings" class="w-5 h-5"></i>
                    Gestionar
                </a>
                <a href="?export=csv" class="bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded-xl flex items-center gap-2 transition-colors">
                    <i data-feather="download" class="w-5 h-5"></i>
                    Exportar CSV
                </a>
            </div>
        </div>
    </div>

    <!-- Tabla de empleados -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <?php if (isset($error)): ?>
            <div class="p-6">
                <div class="bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 rounded-xl p-6">
                    <p class="text-sm text-red-700 dark:text-red-300"><?php echo htmlspecialchars($error); ?></p>
                </div>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Número de Ficha</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nombre</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Puesto</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Fecha de Registro</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-600">
                        <?php if (empty($empleados)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-12 text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center">
                                        <i data-feather="inbox" class="w-12 h-12 mb-2"></i>
                                        <p class="text-lg font-medium">No se encontraron empleados</p>
                                        <p class="text-sm">No hay empleados registrados en el sistema</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($empleados as $empleado): ?>
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="bg-rh-red-light dark:bg-red-900/30 p-2 rounded-lg mr-3">
                                            <i data-feather="user" class="w-4 h-4 text-rh-red dark:text-red-400"></i>
                                        </div>
                                        <div class="text-sm font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($empleado['num_ficha']); ?></div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($empleado['nombre']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900 dark:text-white"><?php echo htmlspecialchars($empleado['puesto']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900 dark:text-white">
                                        <?php 
                                        $fecha = new DateTime($empleado['fecha_registro']);
                                        echo $fecha->format('d/m/Y H:i');
                                        ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Footer con estadísticas -->
            <div class="bg-gray-50 dark:bg-gray-700 px-6 py-4 border-t border-gray-200 dark:border-gray-600">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-6">
                        <div class="text-sm text-gray-600 dark:text-gray-300">
                            <span class="font-semibold text-rh-red dark:text-red-400"><?php echo count($empleados); ?></span>
                            empleados registrados
                        </div>
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">
                        Última actualización: <?php echo date('d/m/Y H:i:s'); ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Agregar toast para exportación CSV
        const exportBtn = document.querySelector('a[href*="export=csv"]');
        if (exportBtn) {
            exportBtn.addEventListener('click', function(e) {
                if (typeof showToast === 'function') {
                    showToast('Generando archivo CSV...', 'info', 2000);
                }
            });
        }
        
        // Agregar funcionalidad de copy a clipboard para números de ficha
        const fichaElements = document.querySelectorAll('td:first-child .text-sm');
        fichaElements.forEach(element => {
            element.style.cursor = 'pointer';
            element.title = 'Click para copiar número de ficha';
            
            element.addEventListener('click', function() {
                const text = this.textContent.trim();
                navigator.clipboard.writeText(text).then(function() {
                    if (typeof showToast === 'function') {
                        showToast(`Número de ficha ${text} copiado al portapapeles`, 'success', 2000);
                    }
                }).catch(function() {
                    if (typeof showToast === 'function') {
                        showToast('Error al copiar al portapapeles', 'error', 2000);
                    }
                });
            });
        });
    });
</script>

<?php
$content = ob_get_clean();
include 'includes/layout.php';
?>