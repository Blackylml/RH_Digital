<?php
require_once __DIR__ . '/../../config/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'revisor_lectura') {
    header('Location: ../../index.php');
    exit;
}

// Obtener todas las vacaciones del sistema
try {
    $db = new Database();
    $pdo = $db->connect();

    // Obtener filtro si existe
    $filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'todos';
    $busqueda = isset($_GET['busqueda']) ? trim($_GET['busqueda']) : '';

    // Query para vacaciones
    $vacaciones_query = "
        SELECT v.*,
               e.nombre as nombre_empleado,
               e.puesto,
               g.nombre as generador_nombre
        FROM vacaciones v
        JOIN empleados e ON v.num_ficha = e.num_ficha
        LEFT JOIN empleados g ON v.generado_por = g.num_ficha
        WHERE 1=1
    ";

    if ($filtro === 'pendientes') {
        $vacaciones_query .= " AND v.estado = 'pendiente'";
    } elseif ($filtro === 'aprobados') {
        $vacaciones_query .= " AND v.estado = 'aprobado'";
    } elseif ($filtro === 'rechazados') {
        $vacaciones_query .= " AND v.estado = 'rechazado'";
    }

    if (!empty($busqueda)) {
        $vacaciones_query .= " AND (e.nombre LIKE :busqueda OR e.num_ficha LIKE :busqueda OR g.nombre LIKE :busqueda)";
    }

    $vacaciones_query .= " ORDER BY v.fecha_solicitud DESC";

    // Ejecutar query
    $stmt = $pdo->prepare($vacaciones_query);
    if (!empty($busqueda)) {
        $stmt->bindValue(':busqueda', "%$busqueda%", PDO::PARAM_STR);
    }
    $stmt->execute();
    $vacaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Estadísticas
    $stats = [];

    // Total vacaciones
    $stmt = $pdo->query("SELECT COUNT(*) FROM vacaciones");
    $stats['total_vacaciones'] = $stmt->fetchColumn();

    // Vacaciones pendientes
    $stmt = $pdo->query("SELECT COUNT(*) FROM vacaciones WHERE estado = 'pendiente'");
    $stats['vacaciones_pendientes'] = $stmt->fetchColumn();

    // Vacaciones aprobadas
    $stmt = $pdo->query("SELECT COUNT(*) FROM vacaciones WHERE estado = 'aprobado'");
    $stats['vacaciones_aprobadas'] = $stmt->fetchColumn();

    // Vacaciones rechazadas
    $stmt = $pdo->query("SELECT COUNT(*) FROM vacaciones WHERE estado = 'rechazado'");
    $stats['vacaciones_rechazadas'] = $stmt->fetchColumn();

} catch (Exception $e) {
    $vacaciones = [];
    $stats = [];
    $error = "Error al cargar los datos: " . $e->getMessage();
}

// Variables para el layout
$page_title = "Consulta de Vacaciones";
$base_url = '/web/RH/';

ob_start();
?>

<div class="p-6 space-y-8 animate-fade-in">

    <!-- Título principal -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white flex items-center">
                <i data-feather="calendar" class="w-8 h-8 mr-3 text-blue-600 dark:text-blue-400"></i>
                Consulta de Vacaciones
            </h1>
            <p class="text-gray-600 dark:text-gray-400 mt-2">Vista de solo lectura para consulta de vacaciones del sistema</p>
        </div>
        <div class="hidden md:block">
            <div class="bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-200 px-4 py-2 rounded-full text-sm font-semibold border border-blue-300 dark:border-blue-600">
                <i data-feather="shield" class="w-4 h-4 inline mr-2"></i>
                Solo Lectura
            </div>
        </div>
    </div>

    <!-- Header con estadísticas -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Total Vacaciones</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white mt-2"><?php echo number_format($stats['total_vacaciones'] ?? 0); ?></p>
                </div>
                <div class="bg-blue-100 dark:bg-blue-900/30 p-3 rounded-full">
                    <i data-feather="calendar" class="w-8 h-8 text-blue-600 dark:text-blue-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-yellow-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Pendientes</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white mt-2"><?php echo number_format($stats['vacaciones_pendientes'] ?? 0); ?></p>
                </div>
                <div class="bg-yellow-100 dark:bg-yellow-900/30 p-3 rounded-full">
                    <i data-feather="clock" class="w-8 h-8 text-yellow-600 dark:text-yellow-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Aprobadas</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white mt-2"><?php echo number_format($stats['vacaciones_aprobadas'] ?? 0); ?></p>
                </div>
                <div class="bg-green-100 dark:bg-green-900/30 p-3 rounded-full">
                    <i data-feather="check-circle" class="w-8 h-8 text-green-600 dark:text-green-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-red-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Rechazadas</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white mt-2"><?php echo number_format($stats['vacaciones_rechazadas'] ?? 0); ?></p>
                </div>
                <div class="bg-red-100 dark:bg-red-900/30 p-3 rounded-full">
                    <i data-feather="x-circle" class="w-8 h-8 text-red-600 dark:text-red-400"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Barra de búsqueda y filtros -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 p-6">
        <form method="GET" class="flex flex-col md:flex-row gap-4">
            <!-- Búsqueda -->
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Buscar Empleado</label>
                <input type="text"
                       name="busqueda"
                       value="<?php echo htmlspecialchars($busqueda); ?>"
                       placeholder="Nombre o número de ficha..."
                       class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-blue-500 dark:focus:border-blue-400 transition-all">
            </div>

            <!-- Filtro por estado -->
            <div class="md:w-64">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Filtrar por Estado</label>
                <select name="filtro"
                        class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-blue-500 dark:focus:border-blue-400 transition-all">
                    <option value="todos" <?php echo $filtro === 'todos' ? 'selected' : ''; ?>>Todos</option>
                    <option value="pendientes" <?php echo $filtro === 'pendientes' ? 'selected' : ''; ?>>Pendientes</option>
                    <option value="aprobados" <?php echo $filtro === 'aprobados' ? 'selected' : ''; ?>>Aprobados</option>
                    <option value="rechazados" <?php echo $filtro === 'rechazados' ? 'selected' : ''; ?>>Rechazados</option>
                </select>
            </div>

            <!-- Botones -->
            <div class="flex gap-2 items-end">
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 dark:bg-blue-700 dark:hover:bg-blue-800 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 flex items-center">
                    <i data-feather="search" class="w-5 h-5 mr-2"></i>
                    Buscar
                </button>
                <a href="consulta_vacaciones.php"
                   class="bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 font-semibold py-3 px-6 rounded-xl transition-all duration-200 flex items-center">
                    <i data-feather="x" class="w-5 h-5 mr-2"></i>
                    Limpiar
                </a>
            </div>
        </form>
    </div>

    <!-- Tabla de Vacaciones -->
    <?php if (!empty($vacaciones)): ?>
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gradient-to-r from-blue-50 to-blue-100 dark:from-blue-900/30 dark:to-blue-800/30">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Empleado</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Fecha Inicio</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Fecha Fin</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Días</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Generado Por</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Estado</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Fecha Solicitud</th>
                        <th class="px-6 py-4 text-center text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    <?php foreach ($vacaciones as $v): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white"><?php echo htmlspecialchars($v['nombre_empleado']); ?></p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Ficha: <?php echo htmlspecialchars($v['num_ficha']); ?></p>
                                <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($v['puesto']); ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900 dark:text-white font-medium">
                                <?php echo date('d/m/Y', strtotime($v['fecha_inicio'])); ?>
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                <?php
                                $dias_semana = ['Monday' => 'Lun', 'Tuesday' => 'Mar', 'Wednesday' => 'Mié',
                                               'Thursday' => 'Jue', 'Friday' => 'Vie', 'Saturday' => 'Sáb', 'Sunday' => 'Dom'];
                                echo $dias_semana[date('l', strtotime($v['fecha_inicio']))];
                                ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900 dark:text-white font-medium">
                                <?php echo date('d/m/Y', strtotime($v['fecha_fin'])); ?>
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                <?php echo $dias_semana[date('l', strtotime($v['fecha_fin']))]; ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php
                            $fecha_inicio = new DateTime($v['fecha_inicio']);
                            $fecha_fin = new DateTime($v['fecha_fin']);
                            $dias = $fecha_inicio->diff($fecha_fin)->days + 1;
                            ?>
                            <div class="flex items-center justify-center">
                                <span class="bg-gradient-to-r from-blue-500 to-blue-600 dark:from-blue-600 dark:to-blue-700 text-white px-4 py-2 rounded-full text-sm font-bold shadow-md">
                                    <i data-feather="calendar" class="w-4 h-4 inline mr-1"></i>
                                    <?php echo $dias; ?> día<?php echo $dias != 1 ? 's' : ''; ?>
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300">
                            <?php echo htmlspecialchars($v['generador_nombre']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 text-xs font-semibold rounded-full
                                <?php
                                echo $v['estado'] === 'pendiente' ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300' :
                                    ($v['estado'] === 'aprobado' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' :
                                    'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300');
                                ?>">
                                <?php echo strtoupper($v['estado']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300">
                            <?php echo date('d/m/Y H:i', strtotime($v['fecha_solicitud'])); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <button onclick="verDetalleVacaciones(<?php echo $v['id']; ?>)"
                                    class="bg-blue-600 hover:bg-blue-700 dark:bg-blue-700 dark:hover:bg-blue-800 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors inline-flex items-center">
                                <i data-feather="eye" class="w-4 h-4 mr-2"></i>
                                Ver Detalle
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php else: ?>
    <!-- Mensaje si no hay resultados -->
    <div class="text-center py-16">
        <div class="inline-block bg-gray-100 dark:bg-gray-700 text-gray-400 dark:text-gray-500 p-8 rounded-full mb-6">
            <i data-feather="inbox" class="w-16 h-16"></i>
        </div>
        <h3 class="text-2xl font-bold text-gray-600 dark:text-gray-300 mb-2">No se encontraron vacaciones</h3>
        <p class="text-gray-500 dark:text-gray-400">Intenta ajustar los filtros de búsqueda</p>
    </div>
    <?php endif; ?>
</div>

<!-- Modal para detalles de vacaciones -->
<div id="modalDetalleVacaciones" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4" onclick="cerrarModalClick(event, 'modalDetalleVacaciones')">
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col" onclick="event.stopPropagation()">
        <!-- Header fijo -->
        <div class="flex items-center justify-between p-6 border-b border-gray-200 dark:border-gray-700 flex-shrink-0">
            <div class="flex items-center space-x-3">
                <div class="bg-blue-100 dark:bg-blue-900/30 p-2 rounded-lg">
                    <i data-feather="calendar" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 dark:text-white">Detalle de Vacaciones</h3>
            </div>
            <button onclick="cerrarModal('modalDetalleVacaciones')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <i data-feather="x" class="w-6 h-6"></i>
            </button>
        </div>

        <!-- Contenido con scroll -->
        <div id="contenidoDetalleVacaciones" class="p-6 overflow-y-auto flex-1 custom-scrollbar">
            <!-- El contenido se cargará dinámicamente -->
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    feather.replace();
});

function cerrarModalClick(event, modalId) {
    if (event.target.id === modalId) {
        cerrarModal(modalId);
    }
}

function verDetalleVacaciones(id) {
    // Obtener datos de la vacación desde el DOM
    const vacaciones = <?php echo json_encode($vacaciones); ?>;
    const vacacion = vacaciones.find(v => v.id == id);

    if (!vacacion) return;

    const contenido = `
        <div class="space-y-6">
            <div class="bg-blue-50 dark:bg-blue-900/30 rounded-xl p-6 border-l-4 border-blue-500">
                <h4 class="font-bold text-gray-800 dark:text-white mb-4 text-lg">Información del Empleado</h4>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Nombre:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${vacacion.nombre_empleado}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Número de Ficha:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${vacacion.num_ficha}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Puesto:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${vacacion.puesto}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Generado por:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${vacacion.generador_nombre}</p>
                    </div>
                </div>
            </div>

            <div class="bg-gray-50 dark:bg-gray-700 rounded-xl p-6">
                <h4 class="font-bold text-gray-800 dark:text-white mb-4 text-lg">Detalles de la Solicitud</h4>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Fecha de Inicio:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${new Date(vacacion.fecha_inicio).toLocaleDateString('es-MX')}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Fecha de Fin:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${new Date(vacacion.fecha_fin).toLocaleDateString('es-MX')}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Días Solicitados:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${Math.ceil((new Date(vacacion.fecha_fin) - new Date(vacacion.fecha_inicio)) / (1000 * 60 * 60 * 24)) + 1} días</p>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Estado:</p>
                        <span class="px-3 py-1 text-xs font-semibold rounded-full ${
                            vacacion.estado === 'pendiente' ? 'bg-yellow-100 text-yellow-800' :
                            (vacacion.estado === 'aprobado' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800')
                        }">${vacacion.estado.toUpperCase()}</span>
                    </div>
                    <div class="col-span-2">
                        <p class="text-gray-600 dark:text-gray-400">Fecha de Solicitud:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${new Date(vacacion.fecha_solicitud).toLocaleString('es-MX')}</p>
                    </div>
                    ${vacacion.comentarios ? `
                    <div class="col-span-2">
                        <p class="text-gray-600 dark:text-gray-400">Comentarios:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${vacacion.comentarios}</p>
                    </div>
                    ` : ''}
                </div>
            </div>

            ${vacacion.motivo_rechazo ? `
            <div class="bg-red-50 dark:bg-red-900/30 rounded-xl p-6 border-l-4 border-red-500">
                <h4 class="font-bold text-red-800 dark:text-red-300 mb-2 text-lg">Motivo de Rechazo</h4>
                <p class="text-gray-800 dark:text-gray-200">${vacacion.motivo_rechazo}</p>
            </div>
            ` : ''}

            ${vacacion.aprobado_por ? `
            <div class="bg-green-50 dark:bg-green-900/30 rounded-xl p-6 border-l-4 border-green-500">
                <h4 class="font-bold text-green-800 dark:text-green-300 mb-2 text-lg">Información de Aprobación</h4>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Aprobado por:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${vacacion.aprobado_por}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Fecha de Aprobación:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${vacacion.fecha_aprobacion ? new Date(vacacion.fecha_aprobacion).toLocaleString('es-MX') : 'N/A'}</p>
                    </div>
                </div>
            </div>
            ` : ''}

            <div class="bg-gray-100 dark:bg-gray-700 rounded-xl p-4 text-center">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    <i data-feather="info" class="w-4 h-4 inline"></i>
                    Vista de solo lectura - No se pueden realizar modificaciones
                </p>
            </div>
        </div>
    `;

    document.getElementById('contenidoDetalleVacaciones').innerHTML = contenido;
    document.getElementById('modalDetalleVacaciones').classList.remove('hidden');
    feather.replace();
}

function cerrarModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
}
</script>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>
