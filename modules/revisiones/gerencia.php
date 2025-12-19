<?php
require_once __DIR__ . '/../../config/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'revisor') {
    header('Location: ../../index.php');
    exit;
}

// --- INICIO: Lógica de descarga forzada ---
if (isset($_GET['download']) && isset($_GET['type'])) {
    $file = $_GET['download'];
    $type = $_GET['type'];
    
    // Tipos de archivo permitidos y sus directorios
    $allowed_types = [
        'bajas' => '../../uploads/bajas/',
        'ausentismo' => '../../uploads/ausentismo/',
        'tiempo_extra' => '../../uploads/tiempo_extra/',
        'tiempo_por_tiempo' => '../../uploads/tiempo_por_tiempo/'
    ];
    
    // Verificar que el tipo sea válido
    if (array_key_exists($type, $allowed_types)) {
        $file_path = $allowed_types[$type] . basename($file);
        
        // Verificar que el archivo existe
        if (file_exists($file_path)) {
            // Verificar que es un archivo seguro
            $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
            $file_extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
            
            if (in_array($file_extension, $allowed_extensions)) {
                // Limpiar cualquier output previo
                if (ob_get_level()) {
                    ob_end_clean();
                }
                
                // Configurar headers para forzar descarga
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . basename($file) . '"');
                header('Content-Length: ' . filesize($file_path));
                header('Cache-Control: no-cache, must-revalidate');
                header('Pragma: no-cache');
                header('Expires: 0');
                
                // Leer y enviar el archivo
                readfile($file_path);
                exit;
            }
        }
    }
    
    // Si llegamos aquí, hubo un error
    http_response_code(404);
    die('Archivo no encontrado o no permitido');
}
// --- FIN: Lógica de descarga forzada ---

// --- INICIO: Lógica de procesamiento de acciones (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    csrf_validate();
    $action = $_POST['action'];
    $solicitud_id = $_POST['solicitud_id'];
    $motivo_rechazo = isset($_POST['motivo_rechazo']) ? trim($_POST['motivo_rechazo']) : null;
    $coahuilaTime = getCoahuilaTime();
    $timestamp = formatDateTimeForDB($coahuilaTime);
    $aprobado_por = $_SESSION['num_ficha'];

    try {
        $db = new Database();
        $pdo = $db->connect();
        $success_message = '';

        switch ($action) {
            // Préstamos
            case 'aprobar_prestamo':
                $stmt = $pdo->prepare("UPDATE prestamos SET estado_gerencia = 'aprobado', estado_final = 'aprobado', aprobado_gerencia_por = ?, fecha_aprobacion_gerencia = ? WHERE id = ?");
                $stmt->execute([$aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Préstamo aprobado por Gerencia.";
                break;
            case 'rechazar_prestamo':
                $stmt = $pdo->prepare("UPDATE prestamos SET estado_gerencia = 'rechazado', estado_final = 'rechazado', motivo_rechazo_gerencia = ?, aprobado_gerencia_por = ?, fecha_aprobacion_gerencia = ? WHERE id = ?");
                $stmt->execute([$motivo_rechazo, $aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Préstamo rechazado por Gerencia.";
                break;

            // Bajas
            case 'aprobar_baja':
                $stmt = $pdo->prepare("UPDATE bajas SET estado_gerencia = 'aprobado', estado_rh = 'pendiente', aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                $stmt->execute([$aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Baja aprobada. Se ha notificado a RH.";
                break;
            case 'rechazar_baja':
                $stmt = $pdo->prepare("UPDATE bajas SET estado_gerencia = 'rechazado', motivo_rechazo = ?, aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                $stmt->execute([$motivo_rechazo, $aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Baja rechazada.";
                break;

            // Altas
            case 'aprobar_alta':
                $stmt = $pdo->prepare("UPDATE altas SET estado_gerencia = 'aprobado', estado_rh = 'pendiente', aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                $stmt->execute([$aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Alta aprobada. Se ha notificado a RH.";
                break;
            case 'rechazar_alta':
                $stmt = $pdo->prepare("UPDATE altas SET estado_gerencia = 'rechazado', motivo_rechazo = ?, aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                $stmt->execute([$motivo_rechazo, $aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Alta rechazada.";
                break;

            // Tiempo Extra
            case 'aprobar_tiempo_extra':
                $stmt = $pdo->prepare("UPDATE tiempo_extra SET estado_gerencia = 'aprobado', estado_rh = 'pendiente', aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                $stmt->execute([$aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Tiempo extra aprobado. Se ha notificado a RH.";
                break;
            case 'rechazar_tiempo_extra':
                $stmt = $pdo->prepare("UPDATE tiempo_extra SET estado_gerencia = 'rechazado', motivo_rechazo = ?, aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                $stmt->execute([$motivo_rechazo, $aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Tiempo extra rechazado.";
                break;
        }
        
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=success&message=' . urlencode($success_message));
        exit;

    } catch (Exception $e) {
        $error_message = "Error al procesar la acción: " . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=error&message=' . urlencode($error_message));
        exit;
    }
}
// --- FIN: Lógica de procesamiento de acciones (POST) ---


// --- INICIO: Lógica para obtener solicitudes pendientes para Gerencia ---
try {
    $db = new Database();
    $pdo = $db->connect();
    
    $queries = [
        'prestamos' => "SELECT p.*, 'prestamos' as tipo, g.nombre as generador_nombre, rh.nombre as rh_approver_name FROM prestamos p JOIN empleados g ON p.generado_por = g.num_ficha LEFT JOIN empleados rh ON p.aprobado_rh_por = rh.num_ficha WHERE p.estado_rh = 'aprobado' AND p.estado_gerencia = 'pendiente' ORDER BY p.fecha_solicitud DESC",
        'bajas' => "SELECT b.*, 'bajas' as tipo, g.nombre as generador_nombre FROM bajas b JOIN empleados g ON b.generado_por = g.num_ficha WHERE b.estado_gerencia = 'pendiente' ORDER BY b.fecha_solicitud DESC",
        'altas' => "SELECT a.*, 'altas' as tipo, g.nombre as generador_nombre FROM altas a JOIN empleados g ON a.generado_por = g.num_ficha WHERE a.estado_gerencia = 'pendiente' ORDER BY a.fecha_solicitud DESC",
        'tiempo_extra' => "SELECT te.*, 'tiempo_extra' as tipo, g.nombre as generador_nombre FROM tiempo_extra te JOIN empleados g ON te.generado_por = g.num_ficha WHERE te.estado_gerencia = 'pendiente' ORDER BY te.fecha_solicitud DESC",
    ];
    
    $solicitudes = [];
    foreach ($queries as $key => $query) {
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $solicitudes[$key] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if (!empty($solicitudes['tiempo_extra'])) {
        $stmt_partidas = $pdo->prepare("SELECT * FROM tiempo_extra_partidas WHERE tiempo_extra_id = ?");
        foreach ($solicitudes['tiempo_extra'] as &$te_solicitud) {
            $stmt_partidas->execute([$te_solicitud['id']]);
            $te_solicitud['partidas'] = $stmt_partidas->fetchAll(PDO::FETCH_ASSOC);
        }
    }

} catch (Exception $e) {
    $solicitudes = array_fill_keys(array_keys($queries), []);
    $error = "Error al cargar las solicitudes: " . $e->getMessage();
}
// --- FIN: Lógica para obtener solicitudes ---


// Variables para el layout
$page_title = "Revisión de Solicitudes (Gerencia)";
$base_url = '/web/RH/';

ob_start();
?>

<div class="p-6 space-y-8 animate-fade-in">
    
    <?php
    $total_solicitudes = array_reduce($solicitudes, fn($carry, $item) => $carry + count($item), 0);
    ?>

    <!-- Barra de filtros -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 mb-8 overflow-hidden">
        <div class="flex overflow-x-auto justify-between lg:justify-center">
            <?php 
            $filter_config = [
                'todas' => ['label' => 'Todas', 'icon' => 'list', 'count' => $total_solicitudes, 'color' => 'gray'],
                'prestamos' => ['label' => 'Préstamos', 'icon' => 'dollar-sign', 'count' => count($solicitudes['prestamos']), 'color' => 'yellow'],
                'bajas' => ['label' => 'Bajas', 'icon' => 'user-minus', 'count' => count($solicitudes['bajas']), 'color' => 'red'],
                'altas' => ['label' => 'Altas', 'icon' => 'user-plus', 'count' => count($solicitudes['altas']), 'color' => 'green'],
                'tiempo_extra' => ['label' => 'Tiempo Extra', 'icon' => 'clock', 'count' => count($solicitudes['tiempo_extra']), 'color' => 'blue']
            ];
            ?>
            
            <?php foreach ($filter_config as $tipo => $config): ?>
            <button 
                onclick="filterSolicitudes('<?php echo $tipo; ?>')" 
                class="filter-btn flex-1 lg:flex-shrink-0 px-4 py-4 flex flex-col items-center justify-center border-b-3 border-transparent hover:bg-gray-50 dark:hover:bg-gray-700 transition-all duration-200 relative <?php echo $tipo === 'todas' ? 'active' : ''; ?>"
                data-filter="<?php echo $tipo; ?>"
                data-color="<?php echo $config['color']; ?>">
                
                <div class="flex flex-col items-center space-y-2">
                    <i data-feather="<?php echo $config['icon']; ?>" class="w-6 h-6 text-gray-600 dark:text-gray-300"></i>
                    <div class="text-center">
                        <div class="font-semibold text-gray-900 dark:text-white text-sm leading-tight"><?php echo $config['label']; ?></div>
                        <div class="text-sm text-gray-500 dark:text-gray-400 font-medium"><?php echo $config['count']; ?> pendientes</div>
                    </div>
                </div>
                
                <!-- Indicador de color (inicialmente oculto) -->
                <div class="absolute bottom-0 left-0 right-0 h-1 bg-rh-red transform scale-x-0 transition-transform duration-200 filter-indicator"></div>
            </button>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($total_solicitudes === 0): ?>
        <div class="text-center py-16">
            <div class="inline-block bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 p-6 rounded-full">
                <i data-feather="check-circle" class="w-16 h-16"></i>
            </div>
            <h3 class="mt-6 text-2xl font-bold text-gray-800 dark:text-white">Todo en Orden</h3>
            <p class="mt-2 text-gray-500 dark:text-gray-400">No hay solicitudes pendientes de aprobación.</p>
        </div>
    <?php else: ?>
        
 

        <!-- SECCIÓN DE PRÉSTAMOS -->
        <?php if (!empty($solicitudes['prestamos'])): ?>
        <section class="solicitud-section" data-section="prestamos">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white border-l-4 border-yellow-500 pl-4">
                    <i data-feather="dollar-sign" class="w-6 h-6 inline mr-2"></i>
                    Préstamos - Aprobación Final
                </h2>
                <div class="bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-300 px-3 py-1 rounded-full text-sm font-semibold">
                    <?php echo count($solicitudes['prestamos']); ?> pendiente<?php echo count($solicitudes['prestamos']) != 1 ? 's' : ''; ?>
                </div>
            </div>
            
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                <?php foreach ($solicitudes['prestamos'] as $s): ?>
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border-l-4 border-yellow-500 transition-all hover:shadow-xl hover:scale-[1.02] duration-300">
                    <!-- Header mejorado -->
                    <div class="bg-gradient-to-r from-yellow-50 to-yellow-100 dark:from-yellow-900/30 dark:to-yellow-800/30 border-b border-yellow-200 dark:border-yellow-600 p-6 rounded-t-2xl">
                        <div class="flex items-start justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="bg-yellow-500 text-white p-4 rounded-xl shadow-lg">
                                    <i data-feather="dollar-sign" class="w-8 h-8"></i>
                                </div>
                                <div>
                                    <h3 class="text-xl font-bold text-gray-800 dark:text-white mb-1">Préstamo Personal</h3>
                                    <div class="space-y-1">
                                        <p class="text-lg font-semibold text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($s['nombre_empleado']); ?></p>
                                        <p class="text-sm text-gray-600 dark:text-gray-300">
                                            <span class="inline-flex items-center">
                                                <i data-feather="credit-card" class="w-4 h-4 mr-1"></i>
                                                Ficha: <span class="font-mono font-bold ml-1"><?php echo htmlspecialchars($s['num_ficha']); ?></span>
                                            </span>
                                        </p>
                                        <p class="text-sm text-gray-600 dark:text-gray-300">
                                            <span class="inline-flex items-center">
                                                <i data-feather="briefcase" class="w-4 h-4 mr-1"></i>
                                                <?php echo htmlspecialchars($s['puesto']); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="bg-white dark:bg-gray-700 px-3 py-2 rounded-lg shadow-sm border dark:border-gray-600">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Solicitado</p>
                                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200"><?php echo date('d/m/Y', strtotime($s['fecha_solicitud'])); ?></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('H:i', strtotime($s['fecha_solicitud'])); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contenido principal -->
                    <div class="p-6 space-y-6">
                        <!-- Información crítica -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-600 rounded-xl p-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <i data-feather="dollar-sign" class="w-5 h-5 text-green-600 dark:text-green-400"></i>
                                    <span class="text-sm font-semibold text-green-800 dark:text-green-200">Cantidad Solicitada</span>
                                </div>
                                <p class="text-2xl font-bold text-green-900 dark:text-green-100">$<?php echo number_format($s['cantidad_solicitada'], 2); ?></p>
                                <p class="text-xs text-green-600 dark:text-green-400 mt-1">Monto a aprobar</p>
                            </div>

                            <div class="bg-blue-50 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-600 rounded-xl p-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <i data-feather="check-circle" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
                                    <span class="text-sm font-semibold text-blue-800 dark:text-blue-200">Pre-aprobado por RH</span>
                                </div>
                                <p class="text-sm font-bold text-blue-900 dark:text-blue-100"><?php echo htmlspecialchars($s['rh_approver_name']); ?></p>
                                <p class="text-xs text-blue-600 dark:text-blue-400 mt-1">
                                    <?php echo date('d/m/Y H:i', strtotime($s['fecha_aprobacion_rh'])); ?>
                                </p>
                            </div>
                        </div>

                        <!-- Información del solicitante -->
                        <div class="bg-purple-50 dark:bg-purple-900/30 border border-purple-200 dark:border-purple-600 rounded-xl p-4">
                            <div class="flex items-center space-x-2 mb-2">
                                <i data-feather="user" class="w-5 h-5 text-purple-600 dark:text-purple-400"></i>
                                <span class="text-sm font-semibold text-purple-800 dark:text-purple-200">Generado por</span>
                            </div>
                            <p class="text-sm font-bold text-purple-900 dark:text-purple-100"><?php echo htmlspecialchars($s['generador_nombre']); ?></p>
                            <p class="text-xs text-purple-600 dark:text-purple-400 mt-1">
                                <?php echo ($s['generado_por'] == $s['num_ficha']) ? 'Solicitud personal' : 'Solicitud a nombre del empleado'; ?>
                            </p>
                        </div>

                        <!-- Motivo del préstamo -->
                        <div class="bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl p-5">
                            <div class="flex items-center space-x-2 mb-3">
                                <i data-feather="file-text" class="w-5 h-5 text-gray-600 dark:text-gray-400"></i>
                                <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">Justificación del Préstamo</span>
                            </div>
                            <div class="bg-white dark:bg-gray-600 p-4 rounded-lg border-l-4 border-gray-400 dark:border-gray-500">
                                <p class="text-gray-800 dark:text-gray-100 leading-relaxed whitespace-pre-wrap"><?php echo htmlspecialchars($s['motivo']); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Footer con acciones -->
                    <div class="bg-gray-50 dark:bg-gray-700 border-t border-gray-200 dark:border-gray-600 p-6 rounded-b-2xl">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-3 sm:space-y-0 sm:space-x-4">
                            <div class="text-sm text-gray-600 dark:text-gray-300">
                                <p class="font-semibold">💰 Aprobación Final Requerida</p>
                                <p class="text-xs">RH ya pre-aprobó, falta decisión de Gerencia</p>
                            </div>
                            <div class="flex space-x-3">
                                <button onclick="mostrarRechazo('rechazar_prestamo', <?php echo $s['id']; ?>)" 
                                        class="bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-6 rounded-xl flex items-center transition-all duration-200 shadow-lg hover:shadow-xl">
                                    <i data-feather="x-circle" class="w-5 h-5 mr-2"></i>
                                    Rechazar
                                </button>
                                <form method="POST" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="aprobar_prestamo">
                                    <input type="hidden" name="solicitud_id" value="<?php echo $s['id']; ?>">
                                    <button type="submit" 
                                            class="bg-green-600 hover:bg-green-700 dark:bg-green-700 dark:hover:bg-green-800 text-white font-bold py-3 px-6 rounded-xl flex items-center transition-all duration-200 shadow-lg hover:shadow-xl">
                                        <i data-feather="check-circle" class="w-5 h-5 mr-2"></i>
                                        Aprobar Préstamo
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
        
        <!-- SECCIÓN DE BAJAS -->
        <?php if (!empty($solicitudes['bajas'])): ?>
        <section class="solicitud-section" data-section="bajas">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white border-l-4 border-red-500 pl-4">
                    <i data-feather="user-minus" class="w-6 h-6 inline mr-2"></i>
                    Solicitudes de Baja de Personal
                </h2>
                <div class="bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 px-3 py-1 rounded-full text-sm font-semibold">
                    <?php echo count($solicitudes['bajas']); ?> pendiente<?php echo count($solicitudes['bajas']) != 1 ? 's' : ''; ?>
                </div>
            </div>
            
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                <?php foreach ($solicitudes['bajas'] as $s): ?>
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border-l-4 border-red-500 transition-all hover:shadow-xl hover:scale-[1.02] duration-300">
                    <!-- Header mejorado -->
                    <div class="bg-gradient-to-r from-red-50 to-red-100 dark:from-red-900/30 dark:to-red-800/30 border-b border-red-200 dark:border-red-600 p-6 rounded-t-2xl">
                        <div class="flex items-start justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="bg-red-500 text-white p-4 rounded-xl shadow-lg">
                                    <i data-feather="user-minus" class="w-8 h-8"></i>
                                </div>
                                <div>
                                    <h3 class="text-xl font-bold text-gray-800 dark:text-white mb-1">Baja de Personal</h3>
                                    <div class="space-y-1">
                                        <p class="text-lg font-semibold text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($s['nombre_empleado']); ?></p>
                                        <p class="text-sm text-gray-600 dark:text-gray-300">
                                            <span class="inline-flex items-center">
                                                <i data-feather="credit-card" class="w-4 h-4 mr-1"></i>
                                                Ficha: <span class="font-mono font-bold ml-1"><?php echo htmlspecialchars($s['num_ficha']); ?></span>
                                            </span>
                                        </p>
                                        <p class="text-sm text-gray-600 dark:text-gray-300">
                                            <span class="inline-flex items-center">
                                                <i data-feather="briefcase" class="w-4 h-4 mr-1"></i>
                                                <?php echo htmlspecialchars($s['puesto']); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="bg-white dark:bg-gray-700 px-3 py-2 rounded-lg shadow-sm border dark:border-gray-600">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Solicitado</p>
                                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200"><?php echo date('d/m/Y', strtotime($s['fecha_solicitud'])); ?></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('H:i', strtotime($s['fecha_solicitud'])); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contenido principal -->
                    <div class="p-6 space-y-6">
                        <!-- Información crítica -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-orange-50 dark:bg-orange-900/30 border border-orange-200 dark:border-orange-600 rounded-xl p-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <i data-feather="calendar" class="w-5 h-5 text-orange-600 dark:text-orange-400"></i>
                                    <span class="text-sm font-semibold text-orange-800 dark:text-orange-200">Fecha Efectiva</span>
                                </div>
                                <p class="text-lg font-bold text-orange-900 dark:text-orange-100"><?php echo date('d/m/Y', strtotime($s['fecha_efectiva'])); ?></p>
                                <?php 
                                $dias_restantes = ceil((strtotime($s['fecha_efectiva']) - time()) / (60 * 60 * 24));
                                if ($dias_restantes > 0): ?>
                                    <p class="text-xs text-orange-600 dark:text-orange-400 mt-1">En <?php echo $dias_restantes; ?> día<?php echo $dias_restantes != 1 ? 's' : ''; ?></p>
                                <?php elseif ($dias_restantes == 0): ?>
                                    <p class="text-xs text-red-600 dark:text-red-400 font-semibold mt-1">¡HOY!</p>
                                <?php else: ?>
                                    <p class="text-xs text-red-600 dark:text-red-400 font-semibold mt-1">¡VENCIDA! (hace <?php echo abs($dias_restantes); ?> día<?php echo abs($dias_restantes) != 1 ? 's' : ''; ?>)</p>
                                <?php endif; ?>
                            </div>

                            <div class="bg-blue-50 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-600 rounded-xl p-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <i data-feather="user" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
                                    <span class="text-sm font-semibold text-blue-800">Solicitado por</span>
                                </div>
                                <p class="text-sm font-bold text-blue-900"><?php echo htmlspecialchars($s['generador_nombre']); ?></p>
                                <p class="text-xs text-blue-600 dark:text-blue-400 mt-1">Supervisor/Responsable</p>
                            </div>
                        </div>

                        <!-- Motivo de la baja -->
                        <div class="bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl p-5">
                            <div class="flex items-center space-x-2 mb-3">
                                <i data-feather="file-text" class="w-5 h-5 text-gray-600 dark:text-gray-400"></i>
                                <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">Motivo de la Baja</span>
                            </div>
                            <div class="bg-white dark:bg-gray-600 p-4 rounded-lg border-l-4 border-gray-400 dark:border-gray-500">
                                <p class="text-gray-800 dark:text-gray-100 leading-relaxed whitespace-pre-wrap"><?php echo htmlspecialchars($s['motivo_baja']); ?></p>
                            </div>
                        </div>

                        <!-- Evidencia si existe -->
                        <?php if ($s['evidencia']): ?>
                        <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-600 rounded-xl p-5">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="flex items-center space-x-2 mb-2">
                                        <i data-feather="paperclip" class="w-5 h-5 text-green-600 dark:text-green-400"></i>
                                        <span class="text-sm font-semibold text-green-800 dark:text-green-200">Documentación Adjunta</span>
                                    </div>
                                    <p class="text-xs text-green-600 dark:text-green-400">Archivo de evidencia disponible para revisión</p>
                                </div>
                                <a href="?download=<?php echo urlencode($s['evidencia']); ?>&type=bajas" 
                                   class="inline-flex items-center bg-green-600 hover:bg-green-700 dark:bg-green-700 dark:hover:bg-green-800 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors duration-200">
                                    <i data-feather="download" class="w-4 h-4 mr-2"></i>
                                    Ver Evidencia
                                </a>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="bg-yellow-50 dark:bg-yellow-900/30 border border-yellow-200 dark:border-yellow-600 rounded-xl p-4">
                            <div class="flex items-center space-x-2">
                                <i data-feather="alert-triangle" class="w-5 h-5 text-yellow-600 dark:text-yellow-400"></i>
                                <span class="text-sm text-yellow-800 dark:text-yellow-200">Sin documentación adjunta</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Footer con acciones -->
                    <div class="bg-gray-50 dark:bg-gray-700 border-t border-gray-200 dark:border-gray-600 p-6 rounded-b-2xl">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-3 sm:space-y-0 sm:space-x-4">
                            <div class="text-sm text-gray-600 dark:text-gray-300">
                                <p class="font-semibold">⚠️ Decisión Requerida</p>
                                <p class="text-xs">La baja será procesada por RH tras aprobación</p>
                            </div>
                            <div class="flex space-x-3">
                                <button onclick="mostrarRechazo('rechazar_baja', <?php echo $s['id']; ?>)" 
                                        class="bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-6 rounded-xl flex items-center transition-all duration-200 shadow-lg hover:shadow-xl">
                                    <i data-feather="x-circle" class="w-5 h-5 mr-2"></i>
                                    Rechazar
                                </button>
                                <form method="POST" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="aprobar_baja">
                                    <input type="hidden" name="solicitud_id" value="<?php echo $s['id']; ?>">
                                    <button type="submit" 
                                            class="bg-green-600 hover:bg-green-700 dark:bg-green-700 dark:hover:bg-green-800 text-white font-bold py-3 px-6 rounded-xl flex items-center transition-all duration-200 shadow-lg hover:shadow-xl">
                                        <i data-feather="check-circle" class="w-5 h-5 mr-2"></i>
                                        Aprobar Baja
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECCIÓN DE ALTAS -->
        <?php if (!empty($solicitudes['altas'])): ?>
        <section class="solicitud-section" data-section="altas">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white border-l-4 border-green-500 pl-4">
                    <i data-feather="user-plus" class="w-6 h-6 inline mr-2"></i>
                    Solicitudes de Alta de Personal
                </h2>
                <div class="bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300 px-3 py-1 rounded-full text-sm font-semibold">
                    <?php echo count($solicitudes['altas']); ?> pendiente<?php echo count($solicitudes['altas']) != 1 ? 's' : ''; ?>
                </div>
            </div>
            
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                <?php foreach ($solicitudes['altas'] as $s): ?>
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border-l-4 border-green-500 transition-all hover:shadow-xl hover:scale-[1.02] duration-300">
                    <!-- Header mejorado -->
                    <div class="bg-gradient-to-r from-green-50 to-green-100 dark:from-green-900/30 dark:to-green-800/30 border-b border-green-200 dark:border-green-600 p-6 rounded-t-2xl">
                        <div class="flex items-start justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="bg-green-500 text-white p-4 rounded-xl shadow-lg">
                                    <i data-feather="user-plus" class="w-8 h-8"></i>
                                </div>
                                <div>
                                    <h3 class="text-xl font-bold text-gray-800 dark:text-white mb-1">Alta de Personal</h3>
                                    <div class="space-y-1">
                                        <p class="text-lg font-semibold text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($s['puesto_requerido']); ?></p>
                                        <p class="text-sm text-gray-600 dark:text-gray-300">
                                            <span class="inline-flex items-center">
                                                <i data-feather="users" class="w-4 h-4 mr-1"></i>
                                                <?php echo $s['cantidad_personas']; ?> persona<?php echo $s['cantidad_personas'] != 1 ? 's' : ''; ?> requerida<?php echo $s['cantidad_personas'] != 1 ? 's' : ''; ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="bg-white dark:bg-gray-700 px-3 py-2 rounded-lg shadow-sm border dark:border-gray-600">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Solicitado</p>
                                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200"><?php echo date('d/m/Y', strtotime($s['fecha_solicitud'])); ?></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('H:i', strtotime($s['fecha_solicitud'])); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contenido principal -->
                    <div class="p-6 space-y-6">
                        <!-- Información crítica -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="bg-blue-50 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-600 rounded-xl p-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <i data-feather="briefcase" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
                                    <span class="text-sm font-semibold text-blue-800">Puesto Solicitado</span>
                                </div>
                                <p class="text-lg font-bold text-blue-900"><?php echo htmlspecialchars($s['puesto_requerido']); ?></p>
                                <p class="text-xs text-blue-600 dark:text-blue-400 mt-1">
                                    <?php
                                    $texto_cantidad = $s['cantidad_personas'] == 1 ? '1 posición' : $s['cantidad_personas'] . ' posiciones';
                                    echo $texto_cantidad;
                                    ?>
                                </p>
                            </div>

                            <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-600 rounded-xl p-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <i data-feather="dollar-sign" class="w-5 h-5 text-green-600 dark:text-green-400"></i>
                                    <span class="text-sm font-semibold text-green-800 dark:text-green-200">Salario Mensual</span>
                                </div>
                                <p class="text-lg font-bold text-green-900 dark:text-green-100">$<?php echo number_format($s['salario_mensual'], 2); ?></p>
                                <p class="text-xs text-green-600 dark:text-green-400 mt-1">Salario propuesto</p>
                            </div>

                            <div class="bg-purple-50 dark:bg-purple-900/30 border border-purple-200 dark:border-purple-600 rounded-xl p-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <i data-feather="user" class="w-5 h-5 text-purple-600 dark:text-purple-400"></i>
                                    <span class="text-sm font-semibold text-purple-800 dark:text-purple-200">Solicitado por</span>
                                </div>
                                <p class="text-sm font-bold text-purple-900 dark:text-purple-100"><?php echo htmlspecialchars($s['generador_nombre']); ?></p>
                                <p class="text-xs text-purple-600 dark:text-purple-400 mt-1">Área/Departamento solicitante</p>
                            </div>
                        </div>

                        <!-- Características y perfil requerido -->
                        <div class="bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-600 rounded-xl p-5">
                            <div class="flex items-center space-x-2 mb-3">
                                <i data-feather="search" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
                                <span class="text-sm font-semibold text-amber-800 dark:text-amber-200">Perfil y Características Requeridas</span>
                            </div>
                            <div class="bg-white dark:bg-gray-600 p-4 rounded-lg border-l-4 border-amber-400 dark:border-amber-500">
                                <p class="text-gray-800 dark:text-gray-100 leading-relaxed whitespace-pre-wrap"><?php echo htmlspecialchars($s['caracteristicas']); ?></p>
                            </div>
                        </div>

                        <!-- Información del proceso -->
                        <div class="bg-cyan-50 dark:bg-cyan-900/30 border border-cyan-200 dark:border-cyan-600 rounded-xl p-4">
                            <div class="flex items-center space-x-2 mb-2">
                                <i data-feather="info" class="w-5 h-5 text-cyan-600 dark:text-cyan-400"></i>
                                <span class="text-sm font-semibold text-cyan-800 dark:text-cyan-200">Información del Proceso</span>
                            </div>
                            <div class="text-xs text-cyan-700 dark:text-cyan-300 space-y-1">
                                <p>• Al aprobar, RH iniciará el proceso de reclutamiento</p>
                                <p>• Se publicarán las vacantes según el perfil especificado</p>
                                <p>• El departamento solicitante participará en las entrevistas</p>
                            </div>
                        </div>
                    </div>

                    <!-- Footer con acciones -->
                    <div class="bg-gray-50 dark:bg-gray-700 border-t border-gray-200 dark:border-gray-600 p-6 rounded-b-2xl">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-3 sm:space-y-0 sm:space-x-4">
                            <div class="text-sm text-gray-600 dark:text-gray-300">
                                <p class="font-semibold">👥 Autorización de Contratación</p>
                                <p class="text-xs">RH procesará la requisición tras aprobación</p>
                            </div>
                            <div class="flex space-x-3">
                                <button onclick="mostrarRechazo('rechazar_alta', <?php echo $s['id']; ?>)" 
                                        class="bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-6 rounded-xl flex items-center transition-all duration-200 shadow-lg hover:shadow-xl">
                                    <i data-feather="x-circle" class="w-5 h-5 mr-2"></i>
                                    Rechazar
                                </button>
                                <form method="POST" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="aprobar_alta">
                                    <input type="hidden" name="solicitud_id" value="<?php echo $s['id']; ?>">
                                    <button type="submit" 
                                            class="bg-green-600 hover:bg-green-700 dark:bg-green-700 dark:hover:bg-green-800 text-white font-bold py-3 px-6 rounded-xl flex items-center transition-all duration-200 shadow-lg hover:shadow-xl">
                                        <i data-feather="check-circle" class="w-5 h-5 mr-2"></i>
                                        Aprobar Alta
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECCIÓN DE TIEMPO EXTRA -->
        <?php if (!empty($solicitudes['tiempo_extra'])): ?>
        <section class="solicitud-section" data-section="tiempo_extra">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white border-l-4 border-blue-500 pl-4">
                    <i data-feather="clock" class="w-6 h-6 inline mr-2"></i>
                    Solicitudes de Tiempo Extra
                </h2>
                <div class="bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 px-3 py-1 rounded-full text-sm font-semibold">
                    <?php echo count($solicitudes['tiempo_extra']); ?> pendiente<?php echo count($solicitudes['tiempo_extra']) != 1 ? 's' : ''; ?>
                </div>
            </div>
            
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                <?php foreach ($solicitudes['tiempo_extra'] as $s): ?>
                <?php 
                $total_horas = array_sum(array_column($s['partidas'], 'horas'));
                $total_empleados = count($s['partidas']);
                ?>
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border-l-4 border-blue-500 transition-all hover:shadow-xl hover:scale-[1.02] duration-300">
                    <!-- Header mejorado -->
                    <div class="bg-gradient-to-r from-blue-50 to-blue-100 dark:from-blue-900/30 dark:to-blue-800/30 border-b border-blue-200 dark:border-blue-600 p-6 rounded-t-2xl">
                        <div class="flex items-start justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="bg-blue-500 text-white p-4 rounded-xl shadow-lg">
                                    <i data-feather="clock" class="w-8 h-8"></i>
                                </div>
                                <div>
                                    <h3 class="text-xl font-bold text-gray-800 dark:text-white mb-1">Tiempo Extra</h3>
                                    <div class="space-y-1">
                                        <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
                                            <?php echo date('d/m/Y', strtotime($s['dia_inicio'])); ?>
                                        </p>
                                        <p class="text-sm text-gray-600 dark:text-gray-300">
                                            <span class="inline-flex items-center">
                                                <i data-feather="users" class="w-4 h-4 mr-1"></i>
                                                <?php echo $total_empleados; ?> empleado<?php echo $total_empleados != 1 ? 's' : ''; ?>
                                            </span>
                                        </p>
                                        <p class="text-sm text-gray-600 dark:text-gray-300">
                                            <span class="inline-flex items-center">
                                                <i data-feather="activity" class="w-4 h-4 mr-1"></i>
                                                <?php echo number_format($total_horas, 2); ?> horas totales
                                            </span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="bg-white dark:bg-gray-700 px-3 py-2 rounded-lg shadow-sm border dark:border-gray-600">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Solicitado</p>
                                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200"><?php echo date('d/m/Y', strtotime($s['fecha_solicitud'])); ?></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('H:i', strtotime($s['fecha_solicitud'])); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contenido principal -->
                    <div class="p-6 space-y-6">
                        <!-- Información crítica -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-200 dark:border-indigo-600 rounded-xl p-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <i data-feather="calendar" class="w-5 h-5 text-indigo-600 dark:text-indigo-400"></i>
                                    <span class="text-sm font-semibold text-indigo-800 dark:text-indigo-200">Fecha</span>
                                </div>
                                <p class="text-lg font-bold text-indigo-900 dark:text-indigo-100"><?php echo date('d/m/Y', strtotime($s['dia_inicio'])); ?></p>
                                <p class="text-xs text-indigo-600 dark:text-indigo-400 mt-1">
                                    <?php 
                                    $dia_semana = date('l', strtotime($s['dia_inicio']));
                                    $dias_es = ['Monday' => 'Lunes', 'Tuesday' => 'Martes', 'Wednesday' => 'Miércoles', 
                                               'Thursday' => 'Jueves', 'Friday' => 'Viernes', 'Saturday' => 'Sábado', 'Sunday' => 'Domingo'];
                                    echo $dias_es[$dia_semana];
                                    ?>
                                </p>
                            </div>

                            <div class="bg-orange-50 dark:bg-orange-900/30 border border-orange-200 dark:border-orange-600 rounded-xl p-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <i data-feather="clock" class="w-5 h-5 text-orange-600 dark:text-orange-400"></i>
                                    <span class="text-sm font-semibold text-orange-800 dark:text-orange-200">Total Horas</span>
                                </div>
                                <p class="text-lg font-bold text-orange-900"><?php echo number_format($total_horas, 2); ?></p>
                                <p class="text-xs text-orange-600 mt-1">Horas extras solicitadas</p>
                            </div>

                            <div class="bg-purple-50 dark:bg-purple-900/30 border border-purple-200 dark:border-purple-600 rounded-xl p-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <i data-feather="user" class="w-5 h-5 text-purple-600 dark:text-purple-400"></i>
                                    <span class="text-sm font-semibold text-purple-800 dark:text-purple-200">Solicitado por</span>
                                </div>
                                <p class="text-sm font-bold text-purple-900 dark:text-purple-100"><?php echo htmlspecialchars($s['generador_nombre']); ?></p>
                                <p class="text-xs text-purple-600 dark:text-purple-400 mt-1">Supervisor responsable</p>
                            </div>
                        </div>

                        <!-- Detalle de partidas -->
                        <div class="bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl p-5">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center space-x-2">
                                    <i data-feather="list" class="w-5 h-5 text-gray-600 dark:text-gray-400"></i>
                                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">Detalle de Empleados y Horas</span>
                                </div>
                                <span class="text-xs bg-gray-200 dark:bg-gray-600 text-gray-600 dark:text-gray-300 px-2 py-1 rounded-full">
                                    <?php echo count($s['partidas']); ?> partida<?php echo count($s['partidas']) != 1 ? 's' : ''; ?>
                                </span>
                            </div>
                            <div class="bg-white dark:bg-gray-600 rounded-lg max-h-48 overflow-y-auto">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-100 dark:bg-gray-700 sticky top-0">
                                        <tr>
                                            <th class="text-left p-3 font-semibold text-gray-700 dark:text-gray-200">Empleado</th>
                                            <th class="text-center p-3 font-semibold text-gray-700 dark:text-gray-200">Horas</th>
                                            <th class="text-left p-3 font-semibold text-gray-700 dark:text-gray-200">OT / Estación</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($s['partidas'] as $index => $p): ?>
                                        <tr class="border-b dark:border-gray-600 last:border-b-0 hover:bg-gray-50 dark:hover:bg-gray-700">
                                            <td class="p-3">
                                                <div>
                                                    <p class="font-semibold text-gray-800 dark:text-gray-100"><?php echo htmlspecialchars($p['nombre_empleado']); ?></p>
                                                    <p class="text-xs text-gray-500 dark:text-gray-400">Ficha: <?php echo htmlspecialchars($p['num_ficha']); ?></p>
                                                </div>
                                            </td>
                                            <td class="p-3 text-center">
                                                <span class="bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-200 px-2 py-1 rounded-full font-semibold">
                                                    <?php echo number_format($p['horas'], 2); ?> hrs
                                                </span>
                                            </td>
                                            <td class="p-3">
                                                <div class="text-xs text-gray-700 dark:text-gray-300">
                                                    <p><span class="font-semibold">OT:</span> <?php echo htmlspecialchars($p['orden_trabajo']); ?></p>
                                                    <p><span class="font-semibold">Est:</span> <?php echo htmlspecialchars($p['estacion']); ?></p>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Archivo Excel si existe -->
                        <?php if ($s['archivo_excel']): ?>
                        <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-600 rounded-xl p-5">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="flex items-center space-x-2 mb-2">
                                        <i data-feather="file-text" class="w-5 h-5 text-green-600 dark:text-green-400"></i>
                                        <span class="text-sm font-semibold text-green-800 dark:text-green-200">Archivo de Respaldo</span>
                                    </div>
                                    <p class="text-xs text-green-600">Archivo Excel con información adicional</p>
                                </div>
                                <a href="?download=<?php echo urlencode($s['archivo_excel']); ?>&type=tiempo_extra" 
                                   class="inline-flex items-center bg-green-600 hover:bg-green-700 dark:bg-green-700 dark:hover:bg-green-800 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors duration-200">
                                    <i data-feather="download" class="w-4 h-4 mr-2"></i>
                                    Ver Excel
                                </a>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="bg-yellow-50 dark:bg-yellow-900/30 border border-yellow-200 dark:border-yellow-600 rounded-xl p-4">
                            <div class="flex items-center space-x-2">
                                <i data-feather="alert-triangle" class="w-5 h-5 text-yellow-600 dark:text-yellow-400"></i>
                                <span class="text-sm text-yellow-800 dark:text-yellow-200">Sin archivo Excel adjunto</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Footer con acciones -->
                    <div class="bg-gray-50 dark:bg-gray-700 border-t border-gray-200 dark:border-gray-600 p-6 rounded-b-2xl">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-3 sm:space-y-0 sm:space-x-4">
                            <div class="text-sm text-gray-600 dark:text-gray-300">
                                <p class="font-semibold">⏰ Autorización de Tiempo Extra</p>
                                <p class="text-xs">RH procesará los pagos tras aprobación</p>
                            </div>
                            <div class="flex space-x-3">
                                <button onclick="mostrarRechazo('rechazar_tiempo_extra', <?php echo $s['id']; ?>)" 
                                        class="bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-6 rounded-xl flex items-center transition-all duration-200 shadow-lg hover:shadow-xl">
                                    <i data-feather="x-circle" class="w-5 h-5 mr-2"></i>
                                    Rechazar
                                </button>
                                <form method="POST" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="aprobar_tiempo_extra">
                                    <input type="hidden" name="solicitud_id" value="<?php echo $s['id']; ?>">
                                    <button type="submit" 
                                            class="bg-green-600 hover:bg-green-700 dark:bg-green-700 dark:hover:bg-green-800 text-white font-bold py-3 px-6 rounded-xl flex items-center transition-all duration-200 shadow-lg hover:shadow-xl">
                                        <i data-feather="check-circle" class="w-5 h-5 mr-2"></i>
                                        Aprobar Tiempo Extra
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

    <?php endif; ?>
</div>

<style>
    .filter-btn.active .filter-indicator {
        transform: scaleX(1);
    }
    
    .filter-btn.active {
        background-color: #fee2e2;
        border-bottom-color: #dc2626;
    }
    
    .dark .filter-btn.active {
        background-color: rgba(127, 29, 29, 0.3);
        border-bottom-color: #ef4444;
    }
    
    .filter-btn.active i {
        color: #dc2626 !important;
    }
    
    .dark .filter-btn.active i {
        color: #ef4444 !important;
    }
    
    .filter-btn.active .font-semibold {
        color: #b91c1c !important;
    }
    
    .dark .filter-btn.active .font-semibold {
        color: #f87171 !important;
    }
    
    .solicitud-section {
        display: block;
        animation: fadeIn 0.3s ease-in-out;
    }
    
    .solicitud-section.hidden {
        display: none !important;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    #empty-filter-message {
        animation: fadeIn 0.3s ease-in-out;
    }
</style>

<!-- Modal para rechazar (reutilizable) -->
<div id="modalRechazo" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl p-8 w-full max-w-md">
        <h3 class="text-xl font-bold mb-4 text-gray-800 dark:text-white">Motivo del Rechazo</h3>
        <form id="formRechazo" method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" id="action_rechazo" name="action">
            <input type="hidden" id="solicitud_id_rechazo" name="solicitud_id">
            <textarea name="motivo_rechazo" required rows="4" 
                      class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all"
                      placeholder="Escribe una justificación clara para el rechazo..."></textarea>
            <div class="flex justify-end space-x-4 mt-6">
                <button type="button" onclick="cerrarModal()" class="bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold py-2 px-6 rounded-xl border-2 border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600">Cancelar</button>
                <button type="submit" class="bg-rh-red hover:bg-rh-red-dark dark:bg-red-600 dark:hover:bg-red-700 text-white font-semibold py-2 px-6 rounded-xl">Confirmar Rechazo</button>
            </div>
        </form>
    </div>
</div>

<script>
function mostrarRechazo(action, id) {
    document.getElementById('action_rechazo').value = action;
    document.getElementById('solicitud_id_rechazo').value = id;
    document.getElementById('modalRechazo').classList.remove('hidden');
}

function cerrarModal() {
    document.getElementById('modalRechazo').classList.add('hidden');
}

// Sistema de filtros
let currentFilter = 'todas';

function filterSolicitudes(tipo) {
    currentFilter = tipo;
    
    // Actualizar botones de filtro
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    document.querySelector(`[data-filter="${tipo}"]`).classList.add('active');
    
    // Filtrar secciones
    const secciones = document.querySelectorAll('.solicitud-section');
    let visibleCount = 0;
    
    secciones.forEach(section => {
        const sectionType = section.getAttribute('data-section');
        
        if (tipo === 'todas' || tipo === sectionType) {
            section.classList.remove('hidden');
            visibleCount++;
        } else {
            section.classList.add('hidden');
        }
    });
    
    // Mostrar mensaje si no hay solicitudes del tipo seleccionado
    const existingMessage = document.getElementById('empty-filter-message');
    if (existingMessage) {
        existingMessage.remove();
    }
    
    if (visibleCount === 0 && tipo !== 'todas') {
        const container = document.querySelector('.p-6.space-y-8.animate-fade-in');
        const messageDiv = document.createElement('div');
        messageDiv.id = 'empty-filter-message';
        messageDiv.className = 'text-center py-16';
        
        const filterConfig = {
            'prestamos': { icon: 'dollar-sign', name: 'Préstamos' },
            'bajas': { icon: 'user-minus', name: 'Bajas' },
            'altas': { icon: 'user-plus', name: 'Altas' },
            'tiempo_extra': { icon: 'clock', name: 'Tiempo Extra' }
        };
        
        const config = filterConfig[tipo] || { icon: 'filter', name: 'este tipo' };
        
        messageDiv.innerHTML = `
            <div class="inline-block bg-gray-100 dark:bg-gray-700 text-gray-400 dark:text-gray-500 p-8 rounded-full mb-6">
                <i data-feather="${config.icon}" class="w-16 h-16"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-600 dark:text-gray-300 mb-2">No hay solicitudes de ${config.name}</h3>
            <p class="text-gray-500 dark:text-gray-400">No hay solicitudes pendientes de ${config.name.toLowerCase()} para revisar.</p>
        `;
        
        container.appendChild(messageDiv);
        
        // Reemplazar iconos de Feather
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    }
}

// Inicializar filtros al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    filterSolicitudes('todas');
});
</script>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>
