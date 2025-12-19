<?php
require_once __DIR__ . '/config/init.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Redireccionar usuarios de seguridad a su página específica
if ($_SESSION['tipo_usuario'] === 'seguridad') {
    header('Location: modules/seguridad/pases.php');
    exit;
}

// Variables para el layout
$page_title = "Dashboard";
$base_url = '';

try {
    $db = new Database();
    $pdo = $db->connect();
    $user_type = $_SESSION['tipo_usuario'];
    $num_ficha = $_SESSION['num_ficha'];
    
    $stats = [];
    $recent_activities = [];
    $quick_actions = [];
    
    // Configurar dashboard según tipo de usuario
    switch($user_type) {
        case 'supervisor':
            // Estadísticas para supervisor
            $stmt = $pdo->prepare("
                SELECT 
                    (SELECT COUNT(*) FROM pases WHERE generado_por = ?) +
                    (SELECT COUNT(*) FROM vacaciones WHERE generado_por = ?) +
                    (SELECT COUNT(*) FROM cambios_turno WHERE generado_por = ?) +
                    (SELECT COUNT(*) FROM bajas WHERE generado_por = ?) +
                    (SELECT COUNT(*) FROM altas WHERE generado_por = ?) +
                    (SELECT COUNT(*) FROM tiempo_extra WHERE generado_por = ?) as total
            ");
            $stmt->execute(array_fill(0, 6, $num_ficha));
            $stats['total_solicitudes'] = $stmt->fetchColumn();
            
            // Pendientes
            $stmt = $pdo->prepare("
                SELECT 
                    (SELECT COUNT(*) FROM pases WHERE generado_por = ? AND estado = 'pendiente') +
                    (SELECT COUNT(*) FROM vacaciones WHERE generado_por = ? AND estado = 'pendiente') +
                    (SELECT COUNT(*) FROM cambios_turno WHERE generado_por = ? AND estado = 'pendiente') +
                    (SELECT COUNT(*) FROM bajas WHERE generado_por = ? AND estado_gerencia = 'pendiente') +
                    (SELECT COUNT(*) FROM altas WHERE generado_por = ? AND estado_gerencia = 'pendiente') +
                    (SELECT COUNT(*) FROM tiempo_extra WHERE generado_por = ? AND estado_gerencia = 'pendiente') as pendientes
            ");
            $stmt->execute(array_fill(0, 6, $num_ficha));
            $stats['pendientes'] = $stmt->fetchColumn();
            
            // Actividades recientes
            $stmt = $pdo->prepare("
                (SELECT 'pase' as tipo, CONCAT('Pase para ', nombre_empleado) as descripcion, fecha_solicitud, estado FROM pases WHERE generado_por = ? ORDER BY fecha_solicitud DESC LIMIT 3)
                UNION ALL
                (SELECT 'vacaciones' as tipo, CONCAT('Vacaciones para ', nombre_empleado) as descripcion, fecha_solicitud, estado FROM vacaciones WHERE generado_por = ? ORDER BY fecha_solicitud DESC LIMIT 3)
                ORDER BY fecha_solicitud DESC LIMIT 5
            ");
            $stmt->execute([$num_ficha, $num_ficha]);
            $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $quick_actions = [
                ['icon' => 'key', 'title' => 'Crear Pase', 'url' => 'modules/pases/crear.php', 'color' => 'blue'],
                ['icon' => 'calendar', 'title' => 'Solicitar Vacaciones', 'url' => 'modules/vacaciones/crear.php', 'color' => 'green'],
                ['icon' => 'rotate-cw', 'title' => 'Cambio de Turno', 'url' => 'modules/turnos/crear.php', 'color' => 'orange'],
                ['icon' => 'clock', 'title' => 'Tiempo Extra', 'url' => 'modules/tiempo_extra/crear.php', 'color' => 'purple']
            ];
            break;
            
        case 'empleado':
            // Estadísticas para empleado
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM prestamos WHERE num_ficha = ?");
            $stmt->execute([$num_ficha]);
            $stats['total_prestamos'] = $stmt->fetchColumn();
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM permisos_ausentismo WHERE num_ficha = ?");
            $stmt->execute([$num_ficha]);
            $stats['total_permisos'] = $stmt->fetchColumn();
            
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM prestamos WHERE num_ficha = ? AND estado_final = 'pendiente'
            ");
            $stmt->execute([$num_ficha]);
            $stats['prestamos_pendientes'] = $stmt->fetchColumn();
            
            // Actividades recientes
            $stmt = $pdo->prepare("
                (SELECT 'prestamo' as tipo, CONCAT('Préstamo de $', FORMAT(cantidad_solicitada, 2)) as descripcion, fecha_solicitud, estado_final as estado FROM prestamos WHERE num_ficha = ? ORDER BY fecha_solicitud DESC LIMIT 3)
                UNION ALL
                (SELECT 'permiso' as tipo, CONCAT('Permiso de ausentismo') as descripcion, fecha_solicitud, estado FROM permisos_ausentismo WHERE num_ficha = ? ORDER BY fecha_solicitud DESC LIMIT 3)
                ORDER BY fecha_solicitud DESC LIMIT 5
            ");
            $stmt->execute([$num_ficha, $num_ficha]);
            $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $quick_actions = [
                ['icon' => 'dollar-sign', 'title' => 'Solicitar Préstamo', 'url' => 'modules/prestamos/crear.php', 'color' => 'green'],
                ['icon' => 'user-x', 'title' => 'Permiso Ausentismo', 'url' => 'modules/ausentismo/crear.php', 'color' => 'red']
            ];
            break;
            
        case 'rh':
            // Estadísticas para RH
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM empleados WHERE num_ficha != 'testing'");
            $stmt->execute();
            $stats['total_empleados'] = $stmt->fetchColumn();
            
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM prestamos WHERE estado_rh = 'pendiente' 
                UNION ALL 
                SELECT COUNT(*) FROM permisos_ausentismo WHERE estado = 'pendiente'
            ");
            $stmt->execute();
            $pending_counts = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $stats['pendientes_revision'] = array_sum($pending_counts);
            
            $quick_actions = [
                ['icon' => 'users', 'title' => 'Gestionar Empleados', 'url' => 'modules/empleados/index.php', 'color' => 'blue'],
                ['icon' => 'clipboard-check', 'title' => 'Revisar Solicitudes', 'url' => 'modules/revisiones/rh.php', 'color' => 'orange']
            ];
            break;
            
        case 'revisor':
            // Estadísticas para revisor/gerencia
            $stmt = $pdo->prepare("
                SELECT
                    (SELECT COUNT(*) FROM prestamos WHERE estado_rh = 'aprobado' AND estado_gerencia = 'pendiente') +
                    (SELECT COUNT(*) FROM bajas WHERE estado_gerencia = 'pendiente') +
                    (SELECT COUNT(*) FROM altas WHERE estado_gerencia = 'pendiente') +
                    (SELECT COUNT(*) FROM tiempo_extra WHERE estado_gerencia = 'pendiente') as total_pendientes
            ");
            $stmt->execute();
            $stats['pendientes_aprobacion'] = $stmt->fetchColumn();

            $quick_actions = [
                ['icon' => 'check-circle', 'title' => 'Revisar Solicitudes', 'url' => 'modules/revisiones/gerencia.php', 'color' => 'green']
            ];
            break;

        case 'revisor_lectura':
            // Estadísticas para revisor de lectura
            $stmt = $pdo->query("SELECT COUNT(*) FROM vacaciones");
            $stats['total_vacaciones'] = $stmt->fetchColumn();

            $stmt = $pdo->query("SELECT COUNT(*) FROM prestamos");
            $stats['total_prestamos'] = $stmt->fetchColumn();

            $stmt = $pdo->query("SELECT COUNT(*) FROM vacaciones WHERE estado = 'pendiente'");
            $stats['vacaciones_pendientes'] = $stmt->fetchColumn();

            $stmt = $pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado_final = 'pendiente'");
            $stats['prestamos_pendientes'] = $stmt->fetchColumn();

            $quick_actions = [
                ['icon' => 'calendar', 'title' => 'Ver Vacaciones', 'url' => 'modules/revisiones/consulta_vacaciones.php', 'color' => 'blue'],
                ['icon' => 'dollar-sign', 'title' => 'Ver Préstamos', 'url' => 'modules/revisiones/consulta_prestamos.php', 'color' => 'green']
            ];
            break;

        case 'admin':
            // Estadísticas para administrador
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM empleados WHERE num_ficha != 'testing'");
            $stmt->execute();
            $stats['total_empleados'] = $stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios");
            $stmt->execute();
            $stats['total_usuarios'] = $stmt->fetchColumn();

            // Contar solicitudes pendientes en todo el sistema
            $stmt = $pdo->prepare("
                SELECT
                    (SELECT COUNT(*) FROM prestamos WHERE estado_final = 'pendiente') +
                    (SELECT COUNT(*) FROM permisos_ausentismo WHERE estado = 'pendiente') +
                    (SELECT COUNT(*) FROM pases WHERE estado = 'pendiente') +
                    (SELECT COUNT(*) FROM vacaciones WHERE estado = 'pendiente') as total_pendientes
            ");
            $stmt->execute();
            $stats['total_pendientes'] = $stmt->fetchColumn();

            $quick_actions = [
                ['icon' => 'users', 'title' => 'Gestionar Empleados', 'url' => 'modules/empleados/index.php', 'color' => 'blue'],
                ['icon' => 'user-check', 'title' => 'Gestionar Usuarios', 'url' => 'modules/usuarios/index.php', 'color' => 'purple'],
                ['icon' => 'shield', 'title' => 'Dashboard Seguridad', 'url' => 'security/dashboard.php', 'color' => 'red'],
                ['icon' => 'settings', 'title' => 'Configuración', 'url' => 'modules/configuracion/index.php', 'color' => 'gray']
            ];
            break;
    }
    
} catch (Exception $e) {
    $stats = [];
    $recent_activities = [];
    $quick_actions = [];
    $error = "Error al cargar el dashboard: " . $e->getMessage();
}

ob_start();
?>

<div class="p-6 space-y-8 animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-800 dark:text-white">¡Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre']); ?>!</h1>
            <p class="text-gray-600 dark:text-gray-300 mt-1">Dashboard del Sistema de Recursos Humanos</p>
        </div>
        <div class="text-right">
            <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo date('l, d \d\e F \d\e Y'); ?></p>
            <p class="text-xs text-gray-400 dark:text-gray-500"><?php echo date('H:i:s'); ?></p>
        </div>
    </div>

    <!-- Estadísticas -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <?php foreach($stats as $key => $value): ?>
            <?php
            $config = [
                'total_solicitudes' => ['icon' => 'file-text', 'label' => 'Total Solicitudes', 'color' => 'blue'],
                'pendientes' => ['icon' => 'clock', 'label' => 'Pendientes', 'color' => 'yellow'],
                'total_prestamos' => ['icon' => 'dollar-sign', 'label' => 'Mis Préstamos', 'color' => 'green'],
                'total_permisos' => ['icon' => 'user-x', 'label' => 'Mis Permisos', 'color' => 'red'],
                'prestamos_pendientes' => ['icon' => 'clock', 'label' => 'Préstamos Pendientes', 'color' => 'yellow'],
                'total_empleados' => ['icon' => 'users', 'label' => 'Empleados Activos', 'color' => 'blue'],
                'pendientes_revision' => ['icon' => 'clipboard-check', 'label' => 'Por Revisar', 'color' => 'orange'],
                'pendientes_aprobacion' => ['icon' => 'check-circle', 'label' => 'Por Aprobar', 'color' => 'green'],
                'cambios_pendientes' => ['icon' => 'trending-up', 'label' => 'Cambios Pendientes', 'color' => 'purple'],
                'total_vacaciones' => ['icon' => 'calendar', 'label' => 'Total Vacaciones', 'color' => 'blue'],
                'vacaciones_pendientes' => ['icon' => 'clock', 'label' => 'Vacaciones Pendientes', 'color' => 'yellow']
            ];
            $stat_config = $config[$key] ?? ['icon' => 'help-circle', 'label' => ucfirst($key), 'color' => 'gray'];
            ?>
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-<?php echo $stat_config['color']; ?>-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-300"><?php echo $stat_config['label']; ?></p>
                        <p class="text-3xl font-bold text-gray-900 dark:text-white mt-2"><?php echo number_format($value); ?></p>
                    </div>
                    <div class="bg-<?php echo $stat_config['color']; ?>-100 p-3 rounded-full">
                        <i data-feather="<?php echo $stat_config['icon']; ?>" class="w-8 h-8 text-<?php echo $stat_config['color']; ?>-600"></i>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Acciones Rápidas -->
        <div class="lg:col-span-2">
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-6 flex items-center">
                    <i data-feather="zap" class="w-6 h-6 mr-2 text-rh-red"></i>
                    Acciones Rápidas
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <?php foreach($quick_actions as $action): ?>
                        <a href="<?php echo $action['url']; ?>"
                           class="action-card action-card-<?php echo $action['color']; ?> group flex items-center p-6 rounded-2xl transform transition-all duration-300">
                            <div class="action-<?php echo $action['color']; ?> p-4 rounded-xl group-hover:scale-110 transition-transform duration-300">
                                <i data-feather="<?php echo $action['icon']; ?>" class="w-8 h-8 text-white"></i>
                            </div>
                            <div class="ml-5">
                                <h3 class="action-text text-lg transition-colors duration-300"><?php echo $action['title']; ?></h3>
                                <p class="action-text-subtitle text-sm">Acceso rápido</p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Actividades Recientes -->
        <div>
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-6 flex items-center">
                    <i data-feather="activity" class="w-6 h-6 mr-2 text-rh-red"></i>
                    Actividades Recientes
                </h2>
                <div class="space-y-4">
                    <?php if (empty($recent_activities)): ?>
                        <p class="text-gray-500 dark:text-gray-400 text-center py-8">No hay actividades recientes</p>
                    <?php else: ?>
                        <?php foreach($recent_activities as $activity): ?>
                            <div class="flex items-center p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                <div class="bg-rh-red-light dark:bg-red-900/30 p-2 rounded-lg">
                                    <i data-feather="<?php echo $activity['tipo'] === 'pase' ? 'key' : ($activity['tipo'] === 'vacaciones' ? 'calendar' : ($activity['tipo'] === 'prestamo' ? 'dollar-sign' : 'user-x')); ?>" class="w-4 h-4 text-rh-red dark:text-red-400"></i>
                                </div>
                                <div class="ml-3 flex-1">
                                    <p class="text-sm font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($activity['descripcion']); ?></p>
                                    <div class="flex items-center justify-between mt-1">
                                        <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('d/m/Y H:i', strtotime($activity['fecha_solicitud'])); ?></p>
                                        <span class="px-2 py-1 text-xs rounded-full <?php echo $activity['estado'] === 'pendiente' ? 'bg-yellow-100 text-yellow-800' : ($activity['estado'] === 'aprobado' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'); ?>">
                                            <?php echo ucfirst($activity['estado']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="mt-6">
                    <a href="modules/mis_solicitudes.php" class="w-full bg-rh-red hover:bg-rh-red-dark dark:bg-red-600 dark:hover:bg-red-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors duration-200 block text-center">
                        Ver Todas las Solicitudes
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'includes/layout.php';
?>