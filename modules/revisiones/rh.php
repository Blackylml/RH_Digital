<?php
require_once __DIR__ . '/../../config/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'rh') {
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
    $solicitud_id = $_POST['solicitud_id'] ?? null;
    $partida_id = $_POST['partida_id'] ?? null;
    $motivo_rechazo = isset($_POST['motivo_rechazo']) ? trim($_POST['motivo_rechazo']) : null;
    $coahuilaTime = getCoahuilaTime(); // Esta función debe existir en database.php
    $timestamp = formatDateTimeForDB($coahuilaTime); // Esta función debe existir en database.php
    $aprobado_por = $_SESSION['num_ficha'];

    try {
        $db = new Database();
        $pdo = $db->connect();
        
        $success_message = '';

        switch ($action) {
            // Vacaciones
            case 'aprobar_vacaciones':
                $stmt = $pdo->prepare("UPDATE vacaciones SET estado = 'aprobado', aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                $stmt->execute([$aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Solicitud de vacaciones aprobada.";
                break;
            case 'rechazar_vacaciones':
                $stmt = $pdo->prepare("UPDATE vacaciones SET estado = 'rechazado', motivo_rechazo = ?, aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                $stmt->execute([$motivo_rechazo, $aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Solicitud de vacaciones rechazada.";
                break;

            // Préstamos (Etapa RH)
            case 'aprobar_prestamo_rh':
                $stmt = $pdo->prepare("UPDATE prestamos SET estado_rh = 'aprobado', aprobado_rh_por = ?, fecha_aprobacion_rh = ? WHERE id = ?");
                $stmt->execute([$aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Préstamo aprobado por RH. Pasa a Gerencia.";
                break;
            case 'rechazar_prestamo_rh':
                $stmt = $pdo->prepare("UPDATE prestamos SET estado_rh = 'rechazado', estado_final = 'rechazado', motivo_rechazo_rh = ?, aprobado_rh_por = ?, fecha_aprobacion_rh = ? WHERE id = ?");
                $stmt->execute([$motivo_rechazo, $aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Préstamo rechazado por RH.";
                break;

            // Cambios de Turno
            case 'aprobar_cambio_turno':
                $stmt = $pdo->prepare("UPDATE cambios_turno SET estado = 'aprobado', aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                $stmt->execute([$aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Cambio de turno aprobado.";
                break;
            case 'rechazar_cambio_turno':
                $stmt = $pdo->prepare("UPDATE cambios_turno SET estado = 'rechazado', motivo_rechazo = ?, aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                $stmt->execute([$motivo_rechazo, $aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Cambio de turno rechazado.";
                break;
            
            // Permisos de Ausentismo
            case 'aprobar_permiso':
                $con_goce = $_POST['con_goce_sueldo'];
                $stmt = $pdo->prepare("UPDATE permisos_ausentismo SET estado = 'aprobado', con_goce_sueldo = ?, aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                $stmt->execute([$con_goce, $aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Permiso de ausentismo aprobado.";
                break;
            case 'rechazar_permiso':
                $stmt = $pdo->prepare("UPDATE permisos_ausentismo SET estado = 'rechazado', motivo_rechazo = ?, aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                $stmt->execute([$motivo_rechazo, $aprobado_por, $timestamp, $solicitud_id]);
                $success_message = "Permiso de ausentismo rechazado.";
                break;

            // Bajas (RH informa/procesa)
            case 'procesar_baja':
                 $stmt = $pdo->prepare("UPDATE bajas SET estado_rh = 'informado', aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                 $stmt->execute([$aprobado_por, $timestamp, $solicitud_id]);
                 $success_message = "Baja procesada e informada correctamente.";
                 break;

            // Altas (RH informa/inicia proceso)
            case 'procesar_alta':
                 $stmt = $pdo->prepare("UPDATE altas SET estado_rh = 'informado', aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                 $stmt->execute([$aprobado_por, $timestamp, $solicitud_id]);
                 $success_message = "Alta procesada. Se puede iniciar el reclutamiento.";
                 break;
            
            // Tiempo Extra (RH revisa)
            case 'revisar_te':
                 $stmt = $pdo->prepare("UPDATE tiempo_extra SET estado_rh = 'revisado', aprobado_por = ?, fecha_aprobacion = ? WHERE id = ?");
                 $stmt->execute([$aprobado_por, $timestamp, $solicitud_id]);
                 $success_message = "Tiempo extra revisado y procesado.";
                 break;
            
            // Cambios de Categoría (RH decide)
            case 'aprobar_categoria':
                 $comentarios_revision = $_POST['comentarios_revision'] ?? '';
                 $stmt = $pdo->prepare("UPDATE cambios_categoria SET estado_lean = 'aprobado', estado_rh = 'revisado', aprobado_por = ?, fecha_aprobacion = ?, motivo_rechazo = ? WHERE id = ?");
                 $stmt->execute([$aprobado_por, $timestamp, $comentarios_revision, $solicitud_id]);
                 $success_message = "Cambio de categoría aprobado.";
                 break;
            case 'rechazar_categoria':
                 $motivo_rechazo = $_POST['motivo_rechazo'] ?? '';
                 $stmt = $pdo->prepare("UPDATE cambios_categoria SET estado_lean = 'rechazado', estado_rh = 'revisado', aprobado_por = ?, fecha_aprobacion = ?, motivo_rechazo = ? WHERE id = ?");
                 $stmt->execute([$aprobado_por, $timestamp, $motivo_rechazo, $solicitud_id]);
                 $success_message = "Cambio de categoría rechazado.";
                 break;

            // Tiempo por Tiempo (por partida)
            case 'aprobar_partida_tpt':
                $stmt = $pdo->prepare("UPDATE tiempo_por_tiempo_partidas SET estado = 'aprobado' WHERE id = ?");
                $stmt->execute([$partida_id]);
                $success_message = "Partida de Tiempo por Tiempo aprobada.";
                break;
            case 'rechazar_partida_tpt':
                $stmt = $pdo->prepare("UPDATE tiempo_por_tiempo_partidas SET estado = 'rechazado', motivo_rechazo = ? WHERE id = ?");
                $stmt->execute([$motivo_rechazo, $partida_id]);
                $success_message = "Partida de Tiempo por Tiempo rechazada.";
                break;
        }
        
        // --- INICIO: LÓGICA ACTUALIZADA ---
        // Actualiza el estado de la solicitud principal de TPT cuando todas sus partidas han sido procesadas.
        if ($action === 'aprobar_partida_tpt' || $action === 'rechazar_partida_tpt') {
            $stmt_check = $pdo->prepare("SELECT tiempo_por_tiempo_id FROM tiempo_por_tiempo_partidas WHERE id = ?");
            $stmt_check->execute([$partida_id]);
            $tpt_id = $stmt_check->fetchColumn();

            if ($tpt_id) {
                // Contar cuántas partidas siguen pendientes
                $stmt_pending = $pdo->prepare("SELECT COUNT(*) FROM tiempo_por_tiempo_partidas WHERE tiempo_por_tiempo_id = ? AND estado = 'pendiente'");
                $stmt_pending->execute([$tpt_id]);
                $pending_count = $stmt_pending->fetchColumn();

                // Si no hay partidas pendientes, actualizar la solicitud principal
                if ($pending_count == 0) {
                    // Verificar si hay alguna partida aprobada para decidir el estado final
                    $stmt_approved = $pdo->prepare("SELECT COUNT(*) FROM tiempo_por_tiempo_partidas WHERE tiempo_por_tiempo_id = ? AND estado = 'aprobado'");
                    $stmt_approved->execute([$tpt_id]);
                    $approved_count = $stmt_approved->fetchColumn();

                    $final_state = ($approved_count > 0) ? 'aprobado' : 'rechazado';

                    $stmt_update_parent = $pdo->prepare("UPDATE tiempo_por_tiempo SET estado = ? WHERE id = ?");
                    $stmt_update_parent->execute([$final_state, $tpt_id]);
                }
            }
        }
        // --- FIN: LÓGICA ACTUALIZADA ---
        
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=success&message=' . urlencode($success_message));
        exit;

    } catch (Exception $e) {
        $error_message = "Error al procesar la acción: " . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=error&message=' . urlencode($error_message));
        exit;
    }
}
// --- FIN: Lógica de procesamiento de acciones (POST) ---


// --- INICIO: Obtener parámetros de filtro ---
$filtro_estado = $_GET['estado'] ?? 'pendientes'; // 'pendientes' o 'procesadas'
$fecha_inicio = $_GET['fecha_inicio'] ?? '';
$fecha_fin = $_GET['fecha_fin'] ?? '';

// --- INICIO: Lógica para obtener solicitudes con filtros ---
try {
    $db = new Database();
    $pdo = $db->connect();
    
    // Construir condiciones de filtro
    $fecha_condicion = '';
    $params = [];
    
    if (!empty($fecha_inicio) && !empty($fecha_fin)) {
        $fecha_condicion = " AND DATE(fecha_solicitud) BETWEEN ? AND ?";
        $params = [$fecha_inicio, $fecha_fin];
    }
    
    // Definir queries según el estado seleccionado
    if ($filtro_estado === 'pendientes') {
        $queries = [
            'vacaciones' => "SELECT v.*, 'vacaciones' as tipo, g.nombre as generador_nombre FROM vacaciones v JOIN empleados g ON v.generado_por = g.num_ficha WHERE v.estado = 'pendiente'" . $fecha_condicion . " ORDER BY v.fecha_solicitud DESC",
            'prestamos' => "SELECT p.*, 'prestamos' as tipo, g.nombre as generador_nombre FROM prestamos p JOIN empleados g ON p.generado_por = g.num_ficha WHERE p.estado_rh = 'pendiente'" . $fecha_condicion . " ORDER BY p.fecha_solicitud DESC",
            'cambios_turno' => "SELECT ct.*, 'cambios_turno' as tipo, g.nombre as generador_nombre FROM cambios_turno ct JOIN empleados g ON ct.generado_por = g.num_ficha WHERE ct.estado = 'pendiente'" . $fecha_condicion . " ORDER BY ct.fecha_solicitud DESC",
            'bajas' => "SELECT b.*, 'bajas' as tipo, g.nombre as generador_nombre FROM bajas b JOIN empleados g ON b.generado_por = g.num_ficha WHERE b.estado_rh = 'pendiente'" . $fecha_condicion . " ORDER BY b.fecha_solicitud DESC",
            'altas' => "SELECT a.*, 'altas' as tipo, g.nombre as generador_nombre FROM altas a JOIN empleados g ON a.generado_por = g.num_ficha WHERE a.estado_rh = 'pendiente'" . $fecha_condicion . " ORDER BY a.fecha_solicitud DESC",
            'tiempo_extra' => "SELECT te.*, 'tiempo_extra' as tipo, g.nombre as generador_nombre FROM tiempo_extra te JOIN empleados g ON te.generado_por = g.num_ficha WHERE te.estado_rh = 'pendiente'" . $fecha_condicion . " ORDER BY te.fecha_solicitud DESC",
            'cambios_categoria' => "SELECT cc.*, 'cambios_categoria' as tipo, g.nombre as generador_nombre FROM cambios_categoria cc JOIN empleados g ON cc.generado_por = g.num_ficha WHERE cc.estado_rh = 'pendiente'" . $fecha_condicion . " ORDER BY cc.fecha_solicitud DESC",
            'permisos_ausentismo' => "SELECT pa.*, 'permisos_ausentismo' as tipo, g.nombre as generador_nombre FROM permisos_ausentismo pa JOIN empleados g ON pa.generado_por = g.num_ficha WHERE pa.estado = 'pendiente'" . $fecha_condicion . " ORDER BY pa.fecha_solicitud DESC",
            'tiempo_por_tiempo' => "SELECT tpt.*, 'tiempo_por_tiempo' as tipo, g.nombre as generador_nombre FROM tiempo_por_tiempo tpt JOIN empleados g ON tpt.generado_por = g.num_ficha WHERE tpt.estado = 'pendiente'" . $fecha_condicion . " ORDER BY tpt.fecha_solicitud DESC",
        ];
    } else {
        // Solicitudes procesadas (aprobadas/rechazadas)
        $queries = [
            'vacaciones' => "SELECT v.*, 'vacaciones' as tipo, g.nombre as generador_nombre, a.nombre as aprobado_por_nombre FROM vacaciones v JOIN empleados g ON v.generado_por = g.num_ficha LEFT JOIN empleados a ON v.aprobado_por = a.num_ficha WHERE v.estado IN ('aprobado', 'rechazado')" . $fecha_condicion . " ORDER BY v.fecha_aprobacion DESC",
            'prestamos' => "SELECT p.*, 'prestamos' as tipo, g.nombre as generador_nombre, a.nombre as aprobado_por_nombre FROM prestamos p JOIN empleados g ON p.generado_por = g.num_ficha LEFT JOIN empleados a ON p.aprobado_rh_por = a.num_ficha WHERE p.estado_rh IN ('aprobado', 'rechazado')" . $fecha_condicion . " ORDER BY p.fecha_aprobacion_rh DESC",
            'cambios_turno' => "SELECT ct.*, 'cambios_turno' as tipo, g.nombre as generador_nombre, a.nombre as aprobado_por_nombre FROM cambios_turno ct JOIN empleados g ON ct.generado_por = g.num_ficha LEFT JOIN empleados a ON ct.aprobado_por = a.num_ficha WHERE ct.estado IN ('aprobado', 'rechazado')" . $fecha_condicion . " ORDER BY ct.fecha_aprobacion DESC",
            'bajas' => "SELECT b.*, 'bajas' as tipo, g.nombre as generador_nombre, a.nombre as aprobado_por_nombre FROM bajas b JOIN empleados g ON b.generado_por = g.num_ficha LEFT JOIN empleados a ON b.aprobado_por = a.num_ficha WHERE b.estado_rh = 'informado'" . $fecha_condicion . " ORDER BY b.fecha_aprobacion DESC",
            'altas' => "SELECT a.*, 'altas' as tipo, g.nombre as generador_nombre, ap.nombre as aprobado_por_nombre FROM altas a JOIN empleados g ON a.generado_por = g.num_ficha LEFT JOIN empleados ap ON a.aprobado_por = ap.num_ficha WHERE a.estado_rh = 'informado'" . $fecha_condicion . " ORDER BY a.fecha_aprobacion DESC",
            'tiempo_extra' => "SELECT te.*, 'tiempo_extra' as tipo, g.nombre as generador_nombre, a.nombre as aprobado_por_nombre FROM tiempo_extra te JOIN empleados g ON te.generado_por = g.num_ficha LEFT JOIN empleados a ON te.aprobado_por = a.num_ficha WHERE te.estado_rh = 'revisado'" . $fecha_condicion . " ORDER BY te.fecha_aprobacion DESC",
            'cambios_categoria' => "SELECT cc.*, 'cambios_categoria' as tipo, g.nombre as generador_nombre, a.nombre as aprobado_por_nombre FROM cambios_categoria cc JOIN empleados g ON cc.generado_por = g.num_ficha LEFT JOIN empleados a ON cc.aprobado_por = a.num_ficha WHERE cc.estado_lean IN ('aprobado', 'rechazado')" . $fecha_condicion . " ORDER BY cc.fecha_aprobacion DESC",
            'permisos_ausentismo' => "SELECT pa.*, 'permisos_ausentismo' as tipo, g.nombre as generador_nombre, a.nombre as aprobado_por_nombre FROM permisos_ausentismo pa JOIN empleados g ON pa.generado_por = g.num_ficha LEFT JOIN empleados a ON pa.aprobado_por = a.num_ficha WHERE pa.estado IN ('aprobado', 'rechazado')" . $fecha_condicion . " ORDER BY pa.fecha_aprobacion DESC",
            'tiempo_por_tiempo' => "SELECT tpt.*, 'tiempo_por_tiempo' as tipo, g.nombre as generador_nombre FROM tiempo_por_tiempo tpt JOIN empleados g ON tpt.generado_por = g.num_ficha WHERE tpt.estado IN ('aprobado', 'rechazado')" . $fecha_condicion . " ORDER BY tpt.fecha_solicitud DESC",
        ];
    }
    
    $solicitudes = [];
    foreach ($queries as $key => $query) {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $solicitudes[$key] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if (!empty($solicitudes['tiempo_extra'])) {
        $stmt_partidas = $pdo->prepare("SELECT tep.*, e.num_ficha FROM tiempo_extra_partidas tep LEFT JOIN empleados e ON tep.nombre_empleado = e.nombre WHERE tep.tiempo_extra_id = ?");
        foreach ($solicitudes['tiempo_extra'] as &$te_solicitud) {
            $stmt_partidas->execute([$te_solicitud['id']]);
            $te_solicitud['partidas'] = $stmt_partidas->fetchAll(PDO::FETCH_ASSOC);
        }
    }
    
    if (!empty($solicitudes['tiempo_por_tiempo'])) {
        $stmt_partidas = $pdo->prepare("SELECT tptp.*, e.num_ficha FROM tiempo_por_tiempo_partidas tptp LEFT JOIN empleados e ON tptp.nombre_empleado = e.nombre WHERE tptp.tiempo_por_tiempo_id = ?");
        foreach ($solicitudes['tiempo_por_tiempo'] as &$tpt_solicitud) {
            $stmt_partidas->execute([$tpt_solicitud['id']]);
            $tpt_solicitud['partidas'] = $stmt_partidas->fetchAll(PDO::FETCH_ASSOC);
        }
    }

} catch (Exception $e) {
    $solicitudes = array_fill_keys(array_keys($queries), []);
    $error = "Error al cargar las solicitudes: " . $e->getMessage();
}
// --- FIN: Lógica para obtener solicitudes ---


// Variables para el layout
$page_title = "Revisión de Solicitudes (RH)";
$base_url = '/web/RH/';

ob_start();
?>

<div class="p-6 space-y-6 animate-fade-in">
    
    <?php
    $total_solicitudes = array_reduce($solicitudes, fn($carry, $item) => $carry + count($item), 0);
    ?>

    <!-- Header -->
    <div class="bg-gradient-to-r from-rh-red to-rh-red-dark rounded-2xl shadow-xl p-6 text-white mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Revisión de Solicitudes</h1>
                <p class="text-rh-red-light">Panel de revisión y aprobación RH</p>
            </div>
            <div class="text-right">
                <div class="text-4xl font-bold" id="total-count"><?php echo $total_solicitudes; ?></div>
                <div class="text-sm text-rh-red-light"><?php echo $filtro_estado === 'pendientes' ? 'Solicitudes pendientes' : 'Solicitudes procesadas'; ?></div>
            </div>
        </div>
    </div>

    <!-- Filtros Avanzados -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 mb-6 p-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-end">
            
            <!-- Switch Estado -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Estado de Solicitudes</label>
                <div class="relative">
                    <div class="flex bg-gray-100 dark:bg-gray-700 rounded-xl p-1">
                        <button 
                            onclick="cambiarEstado('pendientes')" 
                            class="estado-btn flex-1 px-4 py-2 text-sm font-semibold rounded-lg transition-all duration-200 <?php echo $filtro_estado === 'pendientes' ? 'bg-rh-red text-white shadow-md' : 'text-gray-600 dark:text-gray-300 hover:text-gray-800 dark:hover:text-white'; ?>"
                            data-estado="pendientes">
                            <i data-feather="clock" class="w-4 h-4 inline mr-2"></i>
                            Pendientes
                        </button>
                        <button 
                            onclick="cambiarEstado('procesadas')" 
                            class="estado-btn flex-1 px-4 py-2 text-sm font-semibold rounded-lg transition-all duration-200 <?php echo $filtro_estado === 'procesadas' ? 'bg-rh-red text-white shadow-md' : 'text-gray-600 dark:text-gray-300 hover:text-gray-800 dark:hover:text-white'; ?>"
                            data-estado="procesadas">
                            <i data-feather="check-circle" class="w-4 h-4 inline mr-2"></i>
                            Procesadas
                        </button>
                    </div>
                </div>
            </div>

            <!-- Filtro de Fechas -->
            <div class="lg:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Filtrar por Fecha</label>
                <form method="GET" id="fecha-form" class="flex gap-3 items-center">
                    <input type="hidden" name="estado" value="<?php echo htmlspecialchars($filtro_estado); ?>">
                    
                    <div class="flex-1">
                        <input 
                            type="date" 
                            name="fecha_inicio" 
                            value="<?php echo htmlspecialchars($fecha_inicio); ?>" 
                            class="w-full px-3 py-2 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all text-sm"
                            placeholder="Fecha inicio">
                    </div>
                    
                    <span class="text-gray-500 dark:text-gray-400 font-medium">hasta</span>
                    
                    <div class="flex-1">
                        <input 
                            type="date" 
                            name="fecha_fin" 
                            value="<?php echo htmlspecialchars($fecha_fin); ?>" 
                            class="w-full px-3 py-2 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all text-sm"
                            placeholder="Fecha fin">
                    </div>
                    
                    <button 
                        type="submit" 
                        class="px-4 py-2 bg-rh-red hover:bg-rh-red-dark text-white font-semibold rounded-xl transition-all duration-200 flex items-center text-sm">
                        <i data-feather="filter" class="w-4 h-4 mr-2"></i>
                        Filtrar
                    </button>
                    
                    <?php if (!empty($fecha_inicio) || !empty($fecha_fin)): ?>
                        <a 
                            href="?estado=<?php echo urlencode($filtro_estado); ?>" 
                            class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white font-semibold rounded-xl transition-all duration-200 flex items-center text-sm">
                            <i data-feather="x" class="w-4 h-4 mr-2"></i>
                            Limpiar
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <?php if (!empty($fecha_inicio) && !empty($fecha_fin)): ?>
            <div class="mt-4 p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700 rounded-xl">
                <div class="flex items-center text-blue-700 dark:text-blue-300">
                    <i data-feather="info" class="w-4 h-4 mr-2"></i>
                    <span class="text-sm font-medium">
                        Mostrando solicitudes desde <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> hasta <?php echo date('d/m/Y', strtotime($fecha_fin)); ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Barra de filtros -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 mb-6 overflow-hidden">
        <div class="flex overflow-x-auto justify-between lg:justify-center">
            <?php 
            $filter_config = [
                'todas' => ['label' => 'Todas', 'icon' => 'list', 'count' => $total_solicitudes],
                'bajas' => ['label' => 'Bajas', 'icon' => 'user-minus', 'count' => count($solicitudes['bajas'])],
                'altas' => ['label' => 'Altas', 'icon' => 'user-plus', 'count' => count($solicitudes['altas'])],
                'tiempo_extra' => ['label' => 'Tiempo Extra', 'icon' => 'clock', 'count' => count($solicitudes['tiempo_extra'])],
                'vacaciones' => ['label' => 'Vacaciones', 'icon' => 'calendar', 'count' => count($solicitudes['vacaciones'])],
                'prestamos' => ['label' => 'Préstamos', 'icon' => 'dollar-sign', 'count' => count($solicitudes['prestamos'])],
                'cambios_turno' => ['label' => 'Cambios Turno', 'icon' => 'rotate-cw', 'count' => count($solicitudes['cambios_turno'])],
                'cambios_categoria' => ['label' => 'Categorías', 'icon' => 'trending-up', 'count' => count($solicitudes['cambios_categoria'])],
                'permisos_ausentismo' => ['label' => 'Ausentismo', 'icon' => 'user-x', 'count' => count($solicitudes['permisos_ausentismo'])],
                'tiempo_por_tiempo' => ['label' => 'Tiempo x Tiempo', 'icon' => 'clock', 'count' => count($solicitudes['tiempo_por_tiempo'])]
            ];
            ?>
            
            <?php foreach ($filter_config as $tipo => $config): ?>
            <button 
                onclick="filterSolicitudes('<?php echo $tipo; ?>')" 
                class="filter-btn flex-1 lg:flex-shrink-0 px-3 py-3 flex flex-col items-center justify-center border-b-3 border-transparent hover:bg-gray-50 dark:hover:bg-gray-700 transition-all duration-200 relative <?php echo $tipo === 'todas' ? 'active' : ''; ?>"
                data-filter="<?php echo $tipo; ?>">
                
                <div class="flex flex-col items-center space-y-1">
                    <i data-feather="<?php echo $config['icon']; ?>" class="w-5 h-5 text-gray-600 dark:text-gray-300"></i>
                    <div class="text-center">
                        <div class="font-semibold text-gray-900 dark:text-white text-xs leading-tight"><?php echo $config['label']; ?></div>
                        <div class="text-xs text-gray-500 dark:text-gray-400"><?php echo $config['count']; ?></div>
                    </div>
                </div>
                
                <!-- Indicador rojo (inicialmente oculto) -->
                <div class="absolute bottom-0 left-0 right-0 h-1 bg-rh-red transform scale-x-0 transition-transform duration-200 filter-indicator"></div>
            </button>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($total_solicitudes === 0): ?>
        <div class="text-center py-16">
            <div class="inline-block bg-green-100 text-green-600 p-6 rounded-full">
                <i data-feather="check-circle" class="w-16 h-16"></i>
            </div>
            <h3 class="mt-6 text-2xl font-bold text-gray-800 dark:text-white">Todo en Orden</h3>
            <p class="mt-2 text-gray-500 dark:text-gray-400">No hay solicitudes pendientes para revisar en este momento.</p>
        </div>
    <?php else: ?>
        
        <?php
        function render_card_header($icon, $title, $employee_name, $employee_info, $solicitud_date, $generador_nombre) {
            echo <<<HTML
            <div class="bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600 p-4 rounded-t-xl">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center">
                        <div class="bg-rh-red-light dark:bg-red-900/30 text-rh-red dark:text-red-400 p-3 rounded-lg mr-4">
                            <i data-feather="$icon" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-lg text-gray-800 dark:text-white">$title</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-300">$employee_name <span class="text-gray-400 dark:text-gray-500 font-light">| $employee_info</span></p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Solicitado el <span class="font-semibold text-gray-700 dark:text-gray-300">$solicitud_date</span></p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">por <span class="font-medium text-gray-600 dark:text-gray-300">$generador_nombre</span></p>
                    </div>
                </div>
            </div>
HTML;
        }
        ?>

        <!-- SECCIÓN DE BAJAS -->
        <?php if (!empty($solicitudes['bajas'])): ?>
        <section class="solicitud-section" data-tipo="bajas">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4 border-l-4 border-rh-red pl-4">Solicitudes de Baja</h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <?php foreach ($solicitudes['bajas'] as $s): ?>
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 transition-all hover:shadow-xl">
                    <?php render_card_header('user-minus', 'Solicitud de Baja', $s['nombre_empleado'], 'Ficha: '.$s['num_ficha'], date('d/m/Y H:i', strtotime($s['fecha_solicitud'])), $s['generador_nombre']); ?>
                    <div class="p-6 space-y-4">
                        <dl class="grid grid-cols-3 gap-4 text-sm">
                            <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha Efectiva</dt>
                            <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y', strtotime($s['fecha_efectiva'])); ?></dd>
                        </dl>
                        <div class="text-sm">
                            <p class="text-gray-500 dark:text-gray-400 mb-1">Motivo de la Baja:</p>
                            <p class="bg-gray-50 dark:bg-gray-600 p-3 rounded-lg whitespace-pre-wrap text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($s['motivo_baja']); ?></p>
                        </div>
                        <?php if ($s['evidencia']): ?>
                        <div class="text-sm">
                            <p class="text-gray-500 dark:text-gray-400 mb-1">Evidencia Adjunta:</p>
                            <a href="?download=<?php echo urlencode($s['evidencia']); ?>&type=bajas" class="flex items-center text-blue-600 dark:text-blue-400 hover:underline">
                                <i data-feather="file-text" class="w-4 h-4 mr-2"></i>
                                Ver/Descargar Archivo
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($filtro_estado === 'procesadas'): ?>
                            <div class="border-t pt-4">
                                <dl class="grid grid-cols-3 gap-4 text-sm">
                                    <dt class="col-span-1 text-gray-500 dark:text-gray-400">Estado</dt>
                                    <dd class="col-span-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">
                                            <i data-feather="check" class="w-3 h-3 mr-1"></i>
                                            Procesada
                                        </span>
                                    </dd>
                                    <?php if (!empty($s['procesado_por_nombre'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Procesado por</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($s['procesado_por_nombre']); ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['fecha_procesamiento'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha procesamiento</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y H:i', strtotime($s['fecha_procesamiento'])); ?></dd>
                                    <?php elseif (!empty($s['fecha_aprobacion'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha procesamiento</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y H:i', strtotime($s['fecha_aprobacion'])); ?></dd>
                                    <?php elseif (!empty($s['updated_at'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha procesamiento</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y H:i', strtotime($s['updated_at'])); ?></dd>
                                    <?php endif; ?>
                                </dl>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($filtro_estado === 'pendientes'): ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600 flex justify-end">
                            <form method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="procesar_baja">
                                <input type="hidden" name="solicitud_id" value="<?php echo $s['id']; ?>">
                                <button type="submit" class="bg-rh-red hover:bg-rh-red-dark text-white font-bold py-2 px-4 rounded-lg flex items-center"><i data-feather="check" class="w-4 h-4 mr-2"></i>Procesar Baja</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600">
                            <div class="text-center text-gray-500 dark:text-gray-400 text-sm">
                                <i data-feather="lock" class="w-4 h-4 inline mr-1"></i>
                                Solicitud ya procesada
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECCIÓN DE ALTAS -->
        <?php if (!empty($solicitudes['altas'])): ?>
        <section class="solicitud-section" data-tipo="altas">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4 border-l-4 border-green-500 pl-4">Solicitudes de Alta</h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <?php foreach ($solicitudes['altas'] as $s): ?>
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 transition-all hover:shadow-xl">
                     <?php render_card_header('user-plus', 'Solicitud de Alta', $s['puesto_requerido'], 'Cantidad: '.$s['cantidad_personas'].' | Salario: $'.number_format($s['salario_mensual'], 2), date('d/m/Y H:i', strtotime($s['fecha_solicitud'])), $s['generador_nombre']); ?>
                    <div class="p-6 space-y-4">
                        <div class="text-sm">
                            <p class="text-gray-500 dark:text-gray-400 mb-1">Salario Mensual:</p>
                            <p class="bg-green-50 dark:bg-green-900/30 p-3 rounded-lg text-green-800 dark:text-green-200 font-bold text-lg">
                                <i data-feather="dollar-sign" class="w-4 h-4 inline mr-1"></i>
                                $<?php echo number_format($s['salario_mensual'], 2); ?>
                            </p>
                        </div>
                        <div class="text-sm">
                            <p class="text-gray-500 dark:text-gray-400 mb-1">Perfil Requerido:</p>
                            <p class="bg-gray-50 dark:bg-gray-600 p-3 rounded-lg whitespace-pre-wrap text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($s['caracteristicas']); ?></p>
                        </div>
                        
                        <?php if ($filtro_estado === 'procesadas'): ?>
                            <div class="border-t pt-4">
                                <dl class="grid grid-cols-3 gap-4 text-sm">
                                    <dt class="col-span-1 text-gray-500 dark:text-gray-400">Estado</dt>
                                    <dd class="col-span-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">
                                            <i data-feather="check" class="w-3 h-3 mr-1"></i>
                                            Procesada
                                        </span>
                                    </dd>
                                    <?php if (!empty($s['procesado_por_nombre'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Procesado por</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($s['procesado_por_nombre']); ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['fecha_procesamiento'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha procesamiento</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y H:i', strtotime($s['fecha_procesamiento'])); ?></dd>
                                    <?php elseif (!empty($s['fecha_aprobacion'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha procesamiento</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y H:i', strtotime($s['fecha_aprobacion'])); ?></dd>
                                    <?php elseif (!empty($s['updated_at'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha procesamiento</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y H:i', strtotime($s['updated_at'])); ?></dd>
                                    <?php endif; ?>
                                </dl>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($filtro_estado === 'pendientes'): ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600 flex justify-end">
                            <form method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="procesar_alta">
                                <input type="hidden" name="solicitud_id" value="<?php echo $s['id']; ?>">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg flex items-center"><i data-feather="check" class="w-4 h-4 mr-2"></i>Iniciar Reclutamiento</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600">
                            <div class="text-center text-gray-500 dark:text-gray-400 text-sm">
                                <i data-feather="lock" class="w-4 h-4 inline mr-1"></i>
                                Solicitud ya procesada
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECCIÓN DE TIEMPO EXTRA -->
        <?php if (!empty($solicitudes['tiempo_extra'])): ?>
        <section class="solicitud-section" data-tipo="tiempo_extra">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4 border-l-4 border-blue-500 pl-4">Solicitudes de Tiempo Extra</h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                 <?php foreach ($solicitudes['tiempo_extra'] as $s): ?>
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 transition-all hover:shadow-xl">
                    <?php render_card_header('clock', 'Tiempo Extra', 'Para el día '.date('d/m/Y', strtotime($s['dia_inicio'])), count($s['partidas']).' partida(s)', date('d/m/Y H:i', strtotime($s['fecha_solicitud'])), $s['generador_nombre']); ?>
                    <div class="p-6 space-y-4">
                        <div class="text-sm">
                            <p class="text-gray-500 dark:text-gray-400 mb-1">Partidas:</p>
                            <ul class="bg-gray-50 dark:bg-gray-600 p-3 rounded-lg space-y-2 max-h-40 overflow-y-auto">
                                <?php foreach($s['partidas'] as $p): ?>
                                    <li class="border-b last:border-b-0 pb-2">
                                        <p class="font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($p['nombre_empleado']); ?> (<?php echo htmlspecialchars($p['horas']); ?> hrs)</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Ficha: <?php echo htmlspecialchars($p['num_ficha'] ?? 'N/A'); ?> | OT: <?php echo htmlspecialchars($p['orden_trabajo']); ?> | Estación: <?php echo htmlspecialchars($p['estacion']); ?></p>
                                        <?php if (!empty($p['comentarios'])): ?>
                                            <p class="text-xs text-gray-600 dark:text-gray-300 mt-1 bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded italic">
                                                <i data-feather="message-circle" class="w-3 h-3 inline mr-1"></i>
                                                <?php echo htmlspecialchars($p['comentarios']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php if ($s['archivo_excel']): ?>
                        <div class="text-sm">
                             <a href="?download=<?php echo urlencode($s['archivo_excel']); ?>&type=tiempo_extra" class="flex items-center text-blue-600 dark:text-blue-400 hover:underline">
                                <i data-feather="file-text" class="w-4 h-4 mr-2"></i>
                                Ver/Descargar Excel
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($filtro_estado === 'procesadas'): ?>
                            <div class="border-t pt-4">
                                <dl class="grid grid-cols-3 gap-4 text-sm">
                                    <dt class="col-span-1 text-gray-500 dark:text-gray-400">Estado</dt>
                                    <dd class="col-span-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">
                                            <i data-feather="check" class="w-3 h-3 mr-1"></i>
                                            Revisada
                                        </span>
                                    </dd>
                                    <?php if (!empty($s['revisado_por_nombre'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Revisado por</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($s['revisado_por_nombre']); ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['fecha_revision'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha revisión</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y H:i', strtotime($s['fecha_revision'])); ?></dd>
                                    <?php endif; ?>
                                </dl>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($filtro_estado === 'pendientes'): ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600 flex justify-end">
                            <form method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="revisar_te">
                                <input type="hidden" name="solicitud_id" value="<?php echo $s['id']; ?>">
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg flex items-center"><i data-feather="check" class="w-4 h-4 mr-2"></i>Marcar como Revisado</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600">
                            <div class="text-center text-gray-500 dark:text-gray-400 text-sm">
                                <i data-feather="lock" class="w-4 h-4 inline mr-1"></i>
                                Solicitud ya procesada
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECCIÓN DE VACACIONES -->
        <?php if (!empty($solicitudes['vacaciones'])): ?>
        <section class="solicitud-section" data-tipo="vacaciones">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4 border-l-4 border-purple-500 pl-4">Solicitudes de Vacaciones</h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <?php foreach ($solicitudes['vacaciones'] as $s): ?>
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 transition-all hover:shadow-xl">
                    <?php render_card_header('calendar', 'Solicitud de Vacaciones', $s['nombre_empleado'], 'Ficha: '.$s['num_ficha'], date('d/m/Y H:i', strtotime($s['fecha_solicitud'])), $s['generador_nombre']); ?>
                    <div class="p-6 space-y-4">
                        <dl class="grid grid-cols-3 gap-4 text-sm">
                            <dt class="col-span-1 text-gray-500 dark:text-gray-400">Desde</dt>
                            <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y', strtotime($s['fecha_inicio'])); ?></dd>
                             <dt class="col-span-1 text-gray-500 dark:text-gray-400">Hasta</dt>
                            <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y', strtotime($s['fecha_fin'])); ?></dd>
                        </dl>
                        
                        <?php if (!empty($s['comentarios'])): ?>
                        <div class="text-sm">
                            <p class="text-gray-500 dark:text-gray-400 mb-1">Motivo de la solicitud:</p>
                            <p class="bg-gray-50 dark:bg-gray-600 p-3 rounded-lg whitespace-pre-wrap text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($s['comentarios']); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($filtro_estado === 'procesadas'): ?>
                            <div class="border-t pt-4">
                                <dl class="grid grid-cols-3 gap-4 text-sm">
                                    <dt class="col-span-1 text-gray-500 dark:text-gray-400">Estado</dt>
                                    <dd class="col-span-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $s['estado'] === 'aprobado' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300'; ?>">
                                            <i data-feather="<?php echo $s['estado'] === 'aprobado' ? 'check' : 'x'; ?>" class="w-3 h-3 mr-1"></i>
                                            <?php echo ucfirst($s['estado']); ?>
                                        </span>
                                    </dd>
                                    <?php if (!empty($s['aprobado_por_nombre'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Procesado por</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($s['aprobado_por_nombre']); ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['fecha_aprobacion'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha procesamiento</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y H:i', strtotime($s['fecha_aprobacion'])); ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['motivo_rechazo'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Motivo rechazo</dt>
                                        <dd class="col-span-2 text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-900/20 p-2 rounded-lg text-sm"><?php echo htmlspecialchars($s['motivo_rechazo']); ?></dd>
                                    <?php endif; ?>
                                </dl>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($filtro_estado === 'pendientes'): ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600 flex justify-end space-x-3">
                            <button onclick="mostrarRechazo('rechazar_vacaciones', <?php echo $s['id']; ?>)" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg flex items-center"><i data-feather="x" class="w-4 h-4 mr-2"></i>Rechazar</button>
                            <form method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="aprobar_vacaciones">
                                <input type="hidden" name="solicitud_id" value="<?php echo $s['id']; ?>">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg flex items-center"><i data-feather="check" class="w-4 h-4 mr-2"></i>Aprobar</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600">
                            <div class="text-center text-gray-500 dark:text-gray-400 text-sm">
                                <i data-feather="lock" class="w-4 h-4 inline mr-1"></i>
                                Solicitud ya procesada
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECCIÓN DE PRÉSTAMOS -->
        <?php if (!empty($solicitudes['prestamos'])): ?>
        <section class="solicitud-section" data-tipo="prestamos">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4 border-l-4 border-yellow-500 pl-4">Solicitudes de Préstamos</h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <?php foreach ($solicitudes['prestamos'] as $s): ?>
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 transition-all hover:shadow-xl">
                    <?php render_card_header('dollar-sign', 'Solicitud de Préstamo', $s['nombre_empleado'], 'Ficha: '.$s['num_ficha'], date('d/m/Y H:i', strtotime($s['fecha_solicitud'])), $s['generador_nombre']); ?>
                    <div class="p-6 space-y-4">
                        <dl class="grid grid-cols-3 gap-4 text-sm">
                            <dt class="col-span-1 text-gray-500 dark:text-gray-400">Cantidad</dt>
                            <dd class="col-span-2 font-semibold text-gray-800 dark:text-white">$<?php echo number_format($s['cantidad_solicitada'], 2); ?></dd>
                        </dl>
                        <div class="text-sm">
                            <p class="text-gray-500 dark:text-gray-400 mb-1">Motivo:</p>
                            <p class="bg-gray-50 dark:bg-gray-600 p-3 rounded-lg whitespace-pre-wrap text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($s['motivo']); ?></p>
                        </div>
                        
                        <?php if ($filtro_estado === 'procesadas'): ?>
                            <div class="border-t pt-4">
                                <dl class="grid grid-cols-3 gap-4 text-sm">
                                    <dt class="col-span-1 text-gray-500 dark:text-gray-400">Estado RH</dt>
                                    <dd class="col-span-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $s['estado_rh'] === 'aprobado' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300'; ?>">
                                            <i data-feather="<?php echo $s['estado_rh'] === 'aprobado' ? 'check' : 'x'; ?>" class="w-3 h-3 mr-1"></i>
                                            <?php echo ucfirst($s['estado_rh']); ?>
                                        </span>
                                    </dd>
                                    <?php if (!empty($s['aprobado_rh_por_nombre'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Procesado por</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($s['aprobado_rh_por_nombre']); ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['fecha_aprobacion_rh'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha procesamiento</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y H:i', strtotime($s['fecha_aprobacion_rh'])); ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['motivo_rechazo_rh'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Motivo rechazo</dt>
                                        <dd class="col-span-2 text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-900/20 p-2 rounded-lg text-sm"><?php echo htmlspecialchars($s['motivo_rechazo_rh']); ?></dd>
                                    <?php endif; ?>
                                </dl>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($filtro_estado === 'pendientes'): ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600 flex justify-end space-x-3">
                            <button onclick="mostrarRechazo('rechazar_prestamo_rh', <?php echo $s['id']; ?>)" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg flex items-center"><i data-feather="x" class="w-4 h-4 mr-2"></i>Rechazar</button>
                            <form method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="aprobar_prestamo_rh">
                                <input type="hidden" name="solicitud_id" value="<?php echo $s['id']; ?>">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg flex items-center"><i data-feather="check" class="w-4 h-4 mr-2"></i>Aprobar (RH)</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600">
                            <div class="text-center text-gray-500 dark:text-gray-400 text-sm">
                                <i data-feather="lock" class="w-4 h-4 inline mr-1"></i>
                                Solicitud ya procesada
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECCIÓN DE CAMBIOS DE TURNO -->
        <?php if (!empty($solicitudes['cambios_turno'])): ?>
        <section class="solicitud-section" data-tipo="cambios_turno">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4 border-l-4 border-indigo-500 pl-4">Solicitudes de Cambio de Turno</h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <?php foreach ($solicitudes['cambios_turno'] as $s): ?>
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 transition-all hover:shadow-xl">
                    <?php render_card_header('refresh-cw', 'Cambio de Turno', $s['nombre_empleado'], 'Ficha: '.$s['num_ficha'], date('d/m/Y H:i', strtotime($s['fecha_solicitud'])), $s['generador_nombre']); ?>
                    <div class="p-6">
                         <dl class="grid grid-cols-3 gap-4 text-sm">
                            <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha Efectiva</dt>
                            <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y', strtotime($s['fecha_cambio'])); ?></dd>
                            <dt class="col-span-1 text-gray-500 dark:text-gray-400">Turno Actual</dt>
                            <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($s['turno_actual']); ?></dd>
                             <dt class="col-span-1 text-gray-500 dark:text-gray-400">Turno Nuevo</dt>
                            <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($s['turno_nuevo']); ?></dd>
                            <?php if (!empty($s['comentarios'])): ?>
                                <dt class="col-span-1 text-gray-500 dark:text-gray-400">Motivo</dt>
                                <dd class="col-span-2 text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-700 p-2 rounded-lg text-sm"><?php echo htmlspecialchars($s['comentarios']); ?></dd>
                            <?php endif; ?>
                        </dl>
                        
                        <?php if ($filtro_estado === 'procesadas'): ?>
                            <div class="border-t pt-4">
                                <dl class="grid grid-cols-3 gap-4 text-sm">
                                    <dt class="col-span-1 text-gray-500 dark:text-gray-400">Estado</dt>
                                    <dd class="col-span-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $s['estado'] === 'aprobado' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300'; ?>">
                                            <i data-feather="<?php echo $s['estado'] === 'aprobado' ? 'check' : 'x'; ?>" class="w-3 h-3 mr-1"></i>
                                            <?php echo ucfirst($s['estado']); ?>
                                        </span>
                                    </dd>
                                    <?php if (!empty($s['aprobado_por_nombre'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Procesado por</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($s['aprobado_por_nombre']); ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['fecha_aprobacion'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha procesamiento</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y H:i', strtotime($s['fecha_aprobacion'])); ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['motivo_rechazo'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Motivo rechazo</dt>
                                        <dd class="col-span-2 text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-900/20 p-2 rounded-lg text-sm"><?php echo htmlspecialchars($s['motivo_rechazo']); ?></dd>
                                    <?php endif; ?>
                                </dl>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($filtro_estado === 'pendientes'): ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600 flex justify-end space-x-3">
                            <button onclick="mostrarRechazo('rechazar_cambio_turno', <?php echo $s['id']; ?>)" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg flex items-center"><i data-feather="x" class="w-4 h-4 mr-2"></i>Rechazar</button>
                            <form method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="aprobar_cambio_turno">
                                <input type="hidden" name="solicitud_id" value="<?php echo $s['id']; ?>">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg flex items-center"><i data-feather="check" class="w-4 h-4 mr-2"></i>Aprobar</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600">
                            <div class="text-center text-gray-500 dark:text-gray-400 text-sm">
                                <i data-feather="lock" class="w-4 h-4 inline mr-1"></i>
                                Solicitud ya procesada
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECCIÓN DE CAMBIOS DE CATEGORÍA -->
        <?php if (!empty($solicitudes['cambios_categoria'])): ?>
        <section class="solicitud-section" data-tipo="cambios_categoria">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4 border-l-4 border-cyan-500 pl-4">Cambios de Categoría (Revisión)</h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <?php foreach ($solicitudes['cambios_categoria'] as $s): ?>
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 transition-all hover:shadow-xl">
                    <?php render_card_header('trending-up', 'Cambio de Categoría', $s['nombre_empleado'], 'Ficha: '.$s['num_ficha'], date('d/m/Y H:i', strtotime($s['fecha_solicitud'])), $s['generador_nombre']); ?>
                    <div class="p-6 space-y-4">
                        <dl class="grid grid-cols-3 gap-4 text-sm">
                            <dt class="col-span-1 text-gray-500 dark:text-gray-400">Categoría Actual</dt>
                            <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($s['categoria_actual']); ?></dd>
                            <dt class="col-span-1 text-gray-500 dark:text-gray-400">Categoría Nueva</dt>
                            <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($s['categoria_nueva']); ?></dd>
                        </dl>
                        <div class="text-sm">
                            <p class="text-gray-500 dark:text-gray-400 mb-1">Motivo del Cambio:</p>
                            <p class="bg-gray-50 dark:bg-gray-600 p-3 rounded-lg whitespace-pre-wrap text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($s['motivo_cambio']); ?></p>
                        </div>
                        
                        <?php if ($filtro_estado === 'procesadas'): ?>
                            <div class="border-t pt-4">
                                <dl class="grid grid-cols-3 gap-4 text-sm">
                                    <dt class="col-span-1 text-gray-500 dark:text-gray-400">Estado</dt>
                                    <dd class="col-span-2">
                                        <?php if ($s['estado_lean'] === 'rechazado'): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300">
                                                <i data-feather="x" class="w-3 h-3 mr-1"></i>
                                                Rechazada
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">
                                                <i data-feather="check" class="w-3 h-3 mr-1"></i>
                                                Aprobada
                                            </span>
                                        <?php endif; ?>
                                    </dd>
                                    <?php if (!empty($s['aprobado_por_nombre'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Revisado por</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($s['aprobado_por_nombre']); ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['fecha_aprobacion'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha revisión</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y H:i', strtotime($s['fecha_aprobacion'])); ?></dd>
                                    <?php endif; ?>
                                </dl>
                                
                                <?php if (!empty($s['motivo_rechazo'])): ?>
                                <div class="mt-4 text-sm">
                                    <p class="text-gray-500 dark:text-gray-400 mb-1">Comentarios de la decisión:</p>
                                    <div class="bg-blue-50 dark:bg-blue-900/20 p-3 rounded-lg border-l-4 border-blue-400">
                                        <p class="text-gray-700 dark:text-gray-300 whitespace-pre-wrap"><?php echo htmlspecialchars($s['motivo_rechazo']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($filtro_estado === 'pendientes'): ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600">
                            <div class="space-y-3">
                                <div>
                                    <label for="comentarios_categoria_<?php echo $s['id']; ?>" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Comentarios de la decisión (opcional)
                                    </label>
                                    <textarea 
                                        id="comentarios_categoria_<?php echo $s['id']; ?>" 
                                        rows="3" 
                                        placeholder="Ingresa comentarios sobre la decisión..."
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-cyan-500 focus:border-cyan-500 dark:bg-gray-800 dark:text-white text-sm"
                                    ></textarea>
                                </div>
                                <div class="flex justify-end space-x-3">
                                    <form method="POST" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="aprobar_categoria">
                                        <input type="hidden" name="solicitud_id" value="<?php echo $s['id']; ?>">
                                        <input type="hidden" name="comentarios_revision" value="">
                                        <button type="submit" onclick="this.parentElement.querySelector('input[name=comentarios_revision]').value = document.getElementById('comentarios_categoria_<?php echo $s['id']; ?>').value" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg flex items-center">
                                            <i data-feather="check" class="w-4 h-4 mr-2"></i>Aprobar
                                        </button>
                                    </form>
                                    <form method="POST" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="rechazar_categoria">
                                        <input type="hidden" name="solicitud_id" value="<?php echo $s['id']; ?>">
                                        <input type="hidden" name="motivo_rechazo" value="">
                                        <button type="submit" onclick="this.parentElement.querySelector('input[name=motivo_rechazo]').value = document.getElementById('comentarios_categoria_<?php echo $s['id']; ?>').value" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg flex items-center">
                                            <i data-feather="x" class="w-4 h-4 mr-2"></i>Rechazar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600">
                            <div class="text-center text-gray-500 dark:text-gray-400 text-sm">
                                <i data-feather="lock" class="w-4 h-4 inline mr-1"></i>
                                Solicitud ya procesada
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECCIÓN DE PERMISOS DE AUSENTISMO -->
        <?php if (!empty($solicitudes['permisos_ausentismo'])): ?>
        <section class="solicitud-section" data-tipo="permisos_ausentismo">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4 border-l-4 border-orange-500 pl-4">Permisos de Ausentismo</h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <?php foreach ($solicitudes['permisos_ausentismo'] as $s): ?>
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 transition-all hover:shadow-xl">
                    <?php render_card_header('user-x', 'Permiso de Ausentismo', $s['nombre_empleado'], 'Ficha: '.$s['num_ficha'], date('d/m/Y H:i', strtotime($s['fecha_solicitud'])), $s['generador_nombre']); ?>
                    <div class="p-6 space-y-4">
                        <dl class="grid grid-cols-3 gap-4 text-sm">
                            <dt class="col-span-1 text-gray-500 dark:text-gray-400">Desde</dt>
                            <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y', strtotime($s['fecha_inicio'])); ?></dd>
                             <dt class="col-span-1 text-gray-500 dark:text-gray-400">Hasta</dt>
                            <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y', strtotime($s['fecha_fin'])); ?></dd>
                        </dl>
                        <div class="text-sm">
                            <p class="text-gray-500 dark:text-gray-400 mb-1">Motivo:</p>
                            <p class="bg-gray-50 dark:bg-gray-600 p-3 rounded-lg whitespace-pre-wrap text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($s['motivo']); ?></p>
                        </div>
                        <div class="text-sm">
                            <a href="?download=<?php echo urlencode($s['evidencia']); ?>&type=ausentismo" class="flex items-center text-blue-600 dark:text-blue-400 hover:underline">
                                <i data-feather="file-text" class="w-4 h-4 mr-2"></i>
                                Ver/Descargar Evidencia
                            </a>
                        </div>
                        
                        <?php if ($filtro_estado === 'procesadas'): ?>
                            <div class="border-t pt-4">
                                <dl class="grid grid-cols-3 gap-4 text-sm">
                                    <dt class="col-span-1 text-gray-500 dark:text-gray-400">Estado</dt>
                                    <dd class="col-span-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $s['estado'] === 'aprobado' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300'; ?>">
                                            <i data-feather="<?php echo $s['estado'] === 'aprobado' ? 'check' : 'x'; ?>" class="w-3 h-3 mr-1"></i>
                                            <?php echo ucfirst($s['estado']); ?>
                                        </span>
                                    </dd>
                                    <?php if ($s['estado'] === 'aprobado' && isset($s['con_goce_sueldo'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Tipo</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo $s['con_goce_sueldo'] ? 'Con goce de sueldo' : 'Sin goce de sueldo'; ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['aprobado_por_nombre'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Procesado por</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($s['aprobado_por_nombre']); ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['fecha_aprobacion'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Fecha procesamiento</dt>
                                        <dd class="col-span-2 font-semibold text-gray-800 dark:text-white"><?php echo date('d/m/Y H:i', strtotime($s['fecha_aprobacion'])); ?></dd>
                                    <?php endif; ?>
                                    <?php if (!empty($s['motivo_rechazo'])): ?>
                                        <dt class="col-span-1 text-gray-500 dark:text-gray-400">Motivo rechazo</dt>
                                        <dd class="col-span-2 text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-900/20 p-2 rounded-lg text-sm"><?php echo htmlspecialchars($s['motivo_rechazo']); ?></dd>
                                    <?php endif; ?>
                                </dl>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($filtro_estado === 'pendientes'): ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600 flex justify-end space-x-3">
                            <button onclick="mostrarRechazo('rechazar_permiso', <?php echo $s['id']; ?>)" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg flex items-center"><i data-feather="x" class="w-4 h-4 mr-2"></i>Rechazar</button>
                            <button onclick="mostrarAprobacionPermiso(<?php echo $s['id']; ?>)" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg flex items-center"><i data-feather="check" class="w-4 h-4 mr-2"></i>Aprobar</button>
                        </div>
                    <?php else: ?>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-b-xl border-t border-gray-200 dark:border-gray-600">
                            <div class="text-center text-gray-500 dark:text-gray-400 text-sm">
                                <i data-feather="lock" class="w-4 h-4 inline mr-1"></i>
                                Solicitud ya procesada
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECCIÓN DE TIEMPO POR TIEMPO -->
        <?php if (!empty($solicitudes['tiempo_por_tiempo'])): ?>
        <section class="solicitud-section" data-tipo="tiempo_por_tiempo">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4 border-l-4 border-teal-500 pl-4">Tiempo por Tiempo</h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <?php foreach ($solicitudes['tiempo_por_tiempo'] as $s): ?>
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 transition-all hover:shadow-xl">
                    <?php render_card_header('clock', 'Tiempo por Tiempo', 'Solicitud #'.$s['id'], count($s['partidas']).' partida(s)', date('d/m/Y H:i', strtotime($s['fecha_solicitud'])), $s['generador_nombre']); ?>
                    <div class="p-6 space-y-4">
                        <div class="text-sm">
                            <p class="text-gray-500 dark:text-gray-400 mb-1">Partidas a Revisar:</p>
                            <ul class="bg-gray-50 dark:bg-gray-600 p-3 rounded-lg space-y-3 max-h-60 overflow-y-auto">
                                <?php foreach($s['partidas'] as $p): ?>
                                    <li class="border-b last:border-b-0 pb-3">
                                        <div class="flex justify-between items-start">
                                            <div class="flex-1">
                                                <p class="font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($p['nombre_empleado']); ?></p>
                                                <p class="text-xs text-gray-500 dark:text-gray-400">Ficha: <?php echo htmlspecialchars($p['num_ficha'] ?? 'N/A'); ?> | OT: <?php echo htmlspecialchars($p['orden_trabajo']); ?> | Estación: <?php echo htmlspecialchars($p['estacion']); ?> | Horas: <?php echo htmlspecialchars($p['horas']); ?></p>
                                                <?php if (!empty($p['comentarios'])): ?>
                                                    <p class="text-xs text-gray-600 dark:text-gray-300 mt-1 bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded italic">
                                                        <i data-feather="message-circle" class="w-3 h-3 inline mr-1"></i>
                                                        <?php echo htmlspecialchars($p['comentarios']); ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($p['estado'] === 'pendiente' && $filtro_estado === 'pendientes'): ?>
                                                <div class="flex space-x-2 flex-shrink-0">
                                                    <form method="POST" class="inline-block">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="action" value="aprobar_partida_tpt">
                                                        <input type="hidden" name="partida_id" value="<?php echo $p['id']; ?>">
                                                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-1 px-3 rounded-lg text-xs flex items-center">
                                                            <i data-feather="check" class="w-3 h-3 mr-1"></i>Aprobar
                                                        </button>
                                                    </form>
                                                    <button onclick="mostrarRechazo('rechazar_partida_tpt', <?php echo $p['id']; ?>)" class="bg-red-600 hover:bg-red-700 text-white font-bold py-1 px-3 rounded-lg text-xs flex items-center">
                                                        <i data-feather="x" class="w-3 h-3 mr-1"></i>Rechazar
                                                    </button>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-xs font-bold px-2 py-1 rounded-full <?php echo $p['estado'] === 'aprobado' ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300' : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300'; ?>">
                                                    <?php echo ucfirst($p['estado']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php if ($s['evidencia']): ?>
                        <div class="text-sm border-t pt-4">
                             <a href="?download=<?php echo urlencode($s['evidencia']); ?>&type=tiempo_por_tiempo" class="flex items-center text-blue-600 dark:text-blue-400 hover:underline">
                                <i data-feather="file-text" class="w-4 h-4 mr-2"></i>
                                Ver Evidencia Adjunta
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($filtro_estado === 'procesadas'): ?>
                            <div class="border-t pt-4">
                                <div class="text-center text-gray-500 dark:text-gray-400 text-sm">
                                    <i data-feather="check-circle" class="w-4 h-4 inline mr-1"></i>
                                    Solicitud completamente procesada
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

    <?php endif; ?>
</div>

<!-- Modal para rechazar (reutilizable) -->
<div id="modalRechazo" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl p-8 w-full max-w-md">
        <h3 class="text-xl font-bold mb-4 text-gray-800 dark:text-white">Motivo del Rechazo</h3>
        <form id="formRechazo" method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" id="action_rechazo" name="action">
            <input type="hidden" id="item_id_rechazo" name="solicitud_id"> 
            <textarea id="motivo_rechazo" name="motivo_rechazo" required rows="4" 
                      class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light transition-all"
                      placeholder="Escribe una justificación clara para el rechazo..."></textarea>
            <div class="flex justify-end space-x-4 mt-6">
                <button type="button" onclick="cerrarModal('modalRechazo')" class="bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold py-2 px-6 rounded-xl border-2 border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600">Cancelar</button>
                <button type="submit" class="bg-rh-red hover:bg-rh-red-dark text-white font-semibold py-2 px-6 rounded-xl">Confirmar Rechazo</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para aprobar permiso (con/sin goce) -->
<div id="modalAprobarPermiso" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl p-8 w-full max-w-md">
        <h3 class="text-xl font-bold mb-4 text-gray-800 dark:text-white">Aprobar Permiso de Ausentismo</h3>
        <p class="text-gray-600 dark:text-gray-300 mb-6">Seleccione si el permiso será con o sin goce de sueldo.</p>
        <form id="formAprobarPermiso" method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="aprobar_permiso">
            <input type="hidden" id="solicitud_id_permiso" name="solicitud_id">
            <div class="space-y-4">
                <label class="flex items-center p-4 border-2 border-gray-200 dark:border-gray-600 rounded-xl cursor-pointer hover:bg-green-50 dark:hover:bg-green-900/20 hover:border-green-400 dark:hover:border-green-500">
                    <input type="radio" name="con_goce_sueldo" value="1" class="h-5 w-5 text-green-600 focus:ring-green-500" checked>
                    <span class="ml-3 text-gray-700 dark:text-gray-200">
                        <span class="block font-semibold">Con Goce de Sueldo</span>
                    </span>
                </label>
                 <label class="flex items-center p-4 border-2 border-gray-200 dark:border-gray-600 rounded-xl cursor-pointer hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:border-orange-400 dark:hover:border-orange-500">
                    <input type="radio" name="con_goce_sueldo" value="0" class="h-5 w-5 text-orange-600 focus:ring-orange-500">
                    <span class="ml-3 text-gray-700 dark:text-gray-200">
                        <span class="block font-semibold">Sin Goce de Sueldo</span>
                    </span>
                </label>
            </div>
            <div class="flex justify-end space-x-4 mt-6">
                <button type="button" onclick="cerrarModal('modalAprobarPermiso')" class="bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold py-2 px-6 rounded-xl border-2 border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600">Cancelar</button>
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-6 rounded-xl">Confirmar Aprobación</button>
            </div>
        </form>
    </div>
</div>


<script>
function mostrarRechazo(action, id) {
    const form = document.getElementById('formRechazo');
    form.querySelector('#action_rechazo').value = action;
    
    // Distinguir si es una partida o una solicitud principal
    const idInput = form.querySelector('#item_id_rechazo');
    if (action.includes('partida')) {
        idInput.name = 'partida_id';
    } else {
        idInput.name = 'solicitud_id';
    }
    idInput.value = id;
    
    document.getElementById('modalRechazo').classList.remove('hidden');
}


function mostrarAprobacionPermiso(id) {
    document.getElementById('solicitud_id_permiso').value = id;
    document.getElementById('modalAprobarPermiso').classList.remove('hidden');
}

function cerrarModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
}

// Función para cambiar estado
function cambiarEstado(nuevoEstado) {
    if (typeof showToast === 'function') {
        showToast(`Cambiando a solicitudes ${nuevoEstado}...`, 'info', 2000);
    }
    
    // Obtener parámetros actuales
    const urlParams = new URLSearchParams(window.location.search);
    const fechaInicio = urlParams.get('fecha_inicio') || '';
    const fechaFin = urlParams.get('fecha_fin') || '';
    
    // Construir nueva URL
    let nuevaUrl = `?estado=${nuevoEstado}`;
    if (fechaInicio) nuevaUrl += `&fecha_inicio=${fechaInicio}`;
    if (fechaFin) nuevaUrl += `&fecha_fin=${fechaFin}`;
    
    window.location.href = nuevaUrl;
}

// Funciones para filtros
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
    
    secciones.forEach(seccion => {
        const tipoSeccion = seccion.getAttribute('data-tipo');
        
        if (tipo === 'todas' || tipoSeccion === tipo) {
            seccion.classList.remove('hidden');
            // Contar solicitudes visibles en esta sección
            const cards = seccion.querySelectorAll('.bg-white.rounded-xl.shadow-lg');
            visibleCount += cards.length;
        } else {
            seccion.classList.add('hidden');
        }
    });
    
    // Actualizar contador
    document.getElementById('total-count').textContent = visibleCount;
    
    // Mostrar mensaje si no hay solicitudes del tipo seleccionado
    const emptyMessage = document.getElementById('empty-message-filter');
    const mainContent = document.querySelector('.space-y-6 > *:last-child');
    
    if (visibleCount === 0 && tipo !== 'todas') {
        if (!emptyMessage) {
            const messageDiv = document.createElement('div');
            messageDiv.id = 'empty-message-filter';
            messageDiv.className = 'text-center py-16';
            messageDiv.innerHTML = `
                <div class="inline-block bg-gray-100 text-gray-400 p-8 rounded-full mb-6">
                    <i data-feather="filter" class="w-16 h-16"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-600 mb-2">No hay solicitudes de este tipo</h3>
                <p class="text-gray-500 dark:text-gray-400">No hay solicitudes pendientes de este tipo en este momento.</p>
            `;
            mainContent.parentNode.appendChild(messageDiv);
            feather.replace();
        }
        emptyMessage.style.display = 'block';
    } else {
        if (emptyMessage) {
            emptyMessage.style.display = 'none';
        }
    }
}

// Inicializar el primer filtro como activo
document.addEventListener('DOMContentLoaded', function() {
    filterSolicitudes('todas');
    
    // Agregar toast notification para filtros de fecha
    const fechaForm = document.getElementById('fecha-form');
    if (fechaForm) {
        fechaForm.addEventListener('submit', function(e) {
            const fechaInicio = this.querySelector('input[name="fecha_inicio"]').value;
            const fechaFin = this.querySelector('input[name="fecha_fin"]').value;
            
            if (fechaInicio && fechaFin) {
                if (typeof showToast === 'function') {
                    showToast('Aplicando filtro de fechas...', 'info', 2000);
                }
            } else if (fechaInicio || fechaFin) {
                e.preventDefault();
                if (typeof showToast === 'function') {
                    showToast('Por favor seleccione tanto fecha de inicio como fecha de fin', 'warning', 4000);
                }
            }
        });
    }
    
    // Agregar toasts a los botones de acción para feedback inmediato
    document.querySelectorAll('form button[type="submit"]').forEach(button => {
        const form = button.closest('form');
        if (form) {
            form.addEventListener('submit', function(e) {
                const actionInput = this.querySelector('input[name="action"]');
                if (!actionInput) return;
                const action = actionInput.value;
                let message = '';
                
                // Definir mensajes por tipo de acción
                switch(action) {
                    case 'aprobar_vacaciones':
                        message = 'Procesando aprobación de vacaciones...';
                        break;
                    case 'aprobar_prestamo_rh':
                        message = 'Procesando aprobación de préstamo...';
                        break;
                    case 'aprobar_cambio_turno':
                        message = 'Procesando aprobación de cambio de turno...';
                        break;
                    case 'aprobar_permiso':
                        message = 'Procesando aprobación de permiso...';
                        break;
                    case 'procesar_baja':
                        message = 'Procesando solicitud de baja...';
                        break;
                    case 'procesar_alta':
                        message = 'Procesando solicitud de alta...';
                        break;
                    case 'revisar_te':
                        message = 'Marcando tiempo extra como revisado...';
                        break;
                    case 'aprobar_categoria':
                        message = 'Aprobando cambio de categoría...';
                        break;
                    case 'rechazar_categoria':
                        message = 'Rechazando cambio de categoría...';
                        break;
                    case 'aprobar_partida_tpt':
                        message = 'Aprobando partida de tiempo por tiempo...';
                        break;
                    default:
                        message = 'Procesando solicitud...';
                }
                
                if (message && typeof showToast === 'function') {
                    showToast(message, 'info', 2000);
                }
            });
        }
    });
    
});
</script>

<style>
    .filter-btn.active .filter-indicator {
        transform: scaleX(1);
    }
    
    .filter-btn.active {
        background-color: #fee2e2;
        border-bottom-color: #dc2626;
    }
    
    .filter-btn.active i {
        color: #dc2626 !important;
    }
    
    .filter-btn.active .font-semibold {
        color: #b91c1c !important;
    }
    
    .solicitud-section {
        display: block;
    }
    
    .solicitud-section.hidden {
        display: none !important;
    }
</style>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>