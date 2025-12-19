<?php
require_once __DIR__ . '/../../config/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'revisor_lectura') {
    header('Location: ../../index.php');
    exit;
}

// Obtener todos los préstamos del sistema
try {
    $db = new Database();
    $pdo = $db->connect();

    // Obtener filtro si existe
    $filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'todos';
    $busqueda = isset($_GET['busqueda']) ? trim($_GET['busqueda']) : '';

    // Query para préstamos
    $prestamos_query = "
        SELECT p.*,
               e.nombre as nombre_empleado,
               e.puesto,
               g.nombre as generador_nombre,
               rh.nombre as rh_approver_name,
               ger.nombre as gerencia_approver_name
        FROM prestamos p
        JOIN empleados e ON p.num_ficha = e.num_ficha
        LEFT JOIN empleados g ON p.generado_por = g.num_ficha
        LEFT JOIN empleados rh ON p.aprobado_rh_por = rh.num_ficha
        LEFT JOIN empleados ger ON p.aprobado_gerencia_por = ger.num_ficha
        WHERE 1=1
    ";

    if ($filtro === 'pendientes') {
        $prestamos_query .= " AND p.estado_final = 'pendiente'";
    } elseif ($filtro === 'aprobados') {
        $prestamos_query .= " AND p.estado_final = 'aprobado'";
    } elseif ($filtro === 'rechazados') {
        $prestamos_query .= " AND p.estado_final = 'rechazado'";
    }

    if (!empty($busqueda)) {
        $prestamos_query .= " AND (e.nombre LIKE :busqueda OR e.num_ficha LIKE :busqueda OR g.nombre LIKE :busqueda)";
    }

    $prestamos_query .= " ORDER BY p.fecha_solicitud DESC";

    // Ejecutar query
    $stmt = $pdo->prepare($prestamos_query);
    if (!empty($busqueda)) {
        $stmt->bindValue(':busqueda', "%$busqueda%", PDO::PARAM_STR);
    }
    $stmt->execute();
    $prestamos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Estadísticas
    $stats = [];

    // Total préstamos
    $stmt = $pdo->query("SELECT COUNT(*) FROM prestamos");
    $stats['total_prestamos'] = $stmt->fetchColumn();

    // Préstamos pendientes
    $stmt = $pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado_final = 'pendiente'");
    $stats['prestamos_pendientes'] = $stmt->fetchColumn();

    // Préstamos aprobados
    $stmt = $pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado_final = 'aprobado'");
    $stats['prestamos_aprobados'] = $stmt->fetchColumn();

    // Préstamos rechazados
    $stmt = $pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado_final = 'rechazado'");
    $stats['prestamos_rechazados'] = $stmt->fetchColumn();

    // Suma total de préstamos aprobados
    $stmt = $pdo->query("SELECT COALESCE(SUM(cantidad_solicitada), 0) FROM prestamos WHERE estado_final = 'aprobado'");
    $stats['monto_total_aprobado'] = $stmt->fetchColumn();

} catch (Exception $e) {
    $prestamos = [];
    $stats = [];
    $error = "Error al cargar los datos: " . $e->getMessage();
}

// Variables para el layout
$page_title = "Consulta de Préstamos";
$base_url = '/web/RH/';

ob_start();
?>

<div class="p-6 space-y-8 animate-fade-in">

    <!-- Título principal -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white flex items-center">
                <i data-feather="dollar-sign" class="w-8 h-8 mr-3 text-green-600 dark:text-green-400"></i>
                Consulta de Préstamos
            </h1>
            <p class="text-gray-600 dark:text-gray-400 mt-2">Vista de solo lectura para consulta de préstamos del sistema</p>
        </div>
        <div class="hidden md:block">
            <div class="bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-200 px-4 py-2 rounded-full text-sm font-semibold border border-green-300 dark:border-green-600">
                <i data-feather="shield" class="w-4 h-4 inline mr-2"></i>
                Solo Lectura
            </div>
        </div>
    </div>

    <!-- Header con estadísticas -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-6">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Total Préstamos</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white mt-2"><?php echo number_format($stats['total_prestamos'] ?? 0); ?></p>
                </div>
                <div class="bg-green-100 dark:bg-green-900/30 p-3 rounded-full">
                    <i data-feather="dollar-sign" class="w-8 h-8 text-green-600 dark:text-green-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-yellow-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Pendientes</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white mt-2"><?php echo number_format($stats['prestamos_pendientes'] ?? 0); ?></p>
                </div>
                <div class="bg-yellow-100 dark:bg-yellow-900/30 p-3 rounded-full">
                    <i data-feather="clock" class="w-8 h-8 text-yellow-600 dark:text-yellow-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Aprobados</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white mt-2"><?php echo number_format($stats['prestamos_aprobados'] ?? 0); ?></p>
                </div>
                <div class="bg-green-100 dark:bg-green-900/30 p-3 rounded-full">
                    <i data-feather="check-circle" class="w-8 h-8 text-green-600 dark:text-green-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-red-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Rechazados</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white mt-2"><?php echo number_format($stats['prestamos_rechazados'] ?? 0); ?></p>
                </div>
                <div class="bg-red-100 dark:bg-red-900/30 p-3 rounded-full">
                    <i data-feather="x-circle" class="w-8 h-8 text-red-600 dark:text-red-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-blue-500">
            <div class="flex flex-col justify-between h-full">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Monto Total Aprobado</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white mt-2">$<?php echo number_format($stats['monto_total_aprobado'] ?? 0, 2); ?></p>
                </div>
                <div class="mt-2">
                    <div class="bg-blue-100 dark:bg-blue-900/30 p-2 rounded-full inline-block">
                        <i data-feather="trending-up" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                    </div>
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
                       class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-green-500 dark:focus:border-green-400 transition-all">
            </div>

            <!-- Filtro por estado -->
            <div class="md:w-64">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Filtrar por Estado</label>
                <select name="filtro"
                        class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-green-500 dark:focus:border-green-400 transition-all">
                    <option value="todos" <?php echo $filtro === 'todos' ? 'selected' : ''; ?>>Todos</option>
                    <option value="pendientes" <?php echo $filtro === 'pendientes' ? 'selected' : ''; ?>>Pendientes</option>
                    <option value="aprobados" <?php echo $filtro === 'aprobados' ? 'selected' : ''; ?>>Aprobados</option>
                    <option value="rechazados" <?php echo $filtro === 'rechazados' ? 'selected' : ''; ?>>Rechazados</option>
                </select>
            </div>

            <!-- Botones -->
            <div class="flex gap-2 items-end">
                <button type="submit"
                        class="bg-green-600 hover:bg-green-700 dark:bg-green-700 dark:hover:bg-green-800 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 flex items-center">
                    <i data-feather="search" class="w-5 h-5 mr-2"></i>
                    Buscar
                </button>
                <a href="consulta_prestamos.php"
                   class="bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 font-semibold py-3 px-6 rounded-xl transition-all duration-200 flex items-center">
                    <i data-feather="x" class="w-5 h-5 mr-2"></i>
                    Limpiar
                </a>
            </div>
        </form>
    </div>

    <!-- Tabla de Préstamos -->
    <?php if (!empty($prestamos)): ?>
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gradient-to-r from-green-50 to-green-100 dark:from-green-900/30 dark:to-green-800/30">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Empleado</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Cantidad</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Generado Por</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Estado RH</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Estado Gerencia</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Estado Final</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Fecha Solicitud</th>
                        <th class="px-6 py-4 text-center text-xs font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    <?php foreach ($prestamos as $p): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white"><?php echo htmlspecialchars($p['nombre_empleado']); ?></p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Ficha: <?php echo htmlspecialchars($p['num_ficha']); ?></p>
                                <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($p['puesto']); ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-lg font-bold text-green-700 dark:text-green-400">$<?php echo number_format($p['cantidad_solicitada'], 2); ?></span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300">
                            <?php echo htmlspecialchars($p['generador_nombre']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 text-xs font-semibold rounded-full
                                <?php
                                echo $p['estado_rh'] === 'pendiente' ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300' :
                                    ($p['estado_rh'] === 'aprobado' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' :
                                    'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300');
                                ?>">
                                <?php echo strtoupper($p['estado_rh']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 text-xs font-semibold rounded-full
                                <?php
                                echo $p['estado_gerencia'] === 'pendiente' ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300' :
                                    ($p['estado_gerencia'] === 'aprobado' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' :
                                    'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300');
                                ?>">
                                <?php echo strtoupper($p['estado_gerencia']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 text-xs font-semibold rounded-full
                                <?php
                                echo $p['estado_final'] === 'pendiente' ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300' :
                                    ($p['estado_final'] === 'aprobado' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' :
                                    'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300');
                                ?>">
                                <?php echo strtoupper($p['estado_final']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300">
                            <?php echo date('d/m/Y H:i', strtotime($p['fecha_solicitud'])); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <button onclick="verDetallePrestamo(<?php echo $p['id']; ?>)"
                                    class="bg-green-600 hover:bg-green-700 dark:bg-green-700 dark:hover:bg-green-800 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors inline-flex items-center">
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
        <h3 class="text-2xl font-bold text-gray-600 dark:text-gray-300 mb-2">No se encontraron préstamos</h3>
        <p class="text-gray-500 dark:text-gray-400">Intenta ajustar los filtros de búsqueda</p>
    </div>
    <?php endif; ?>
</div>

<!-- Modal para detalles de préstamos -->
<div id="modalDetallePrestamo" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4" onclick="cerrarModalClick(event, 'modalDetallePrestamo')">
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col" onclick="event.stopPropagation()">
        <!-- Header fijo -->
        <div class="flex items-center justify-between p-6 border-b border-gray-200 dark:border-gray-700 flex-shrink-0">
            <div class="flex items-center space-x-3">
                <div class="bg-green-100 dark:bg-green-900/30 p-2 rounded-lg">
                    <i data-feather="dollar-sign" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 dark:text-white">Detalle de Préstamo</h3>
            </div>
            <button onclick="cerrarModal('modalDetallePrestamo')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <i data-feather="x" class="w-6 h-6"></i>
            </button>
        </div>

        <!-- Contenido con scroll -->
        <div id="contenidoDetallePrestamo" class="p-6 overflow-y-auto flex-1 custom-scrollbar">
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

function verDetallePrestamo(id) {
    const prestamos = <?php echo json_encode($prestamos); ?>;
    const prestamo = prestamos.find(p => p.id == id);

    if (!prestamo) return;

    const contenido = `
        <div class="space-y-6">
            <div class="bg-green-50 dark:bg-green-900/30 rounded-xl p-6 border-l-4 border-green-500">
                <h4 class="font-bold text-gray-800 dark:text-white mb-4 text-lg">Información del Empleado</h4>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Nombre:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${prestamo.nombre_empleado}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Número de Ficha:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${prestamo.num_ficha}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Puesto:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${prestamo.puesto}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Generado por:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${prestamo.generador_nombre}</p>
                    </div>
                </div>
            </div>

            <div class="bg-gray-50 dark:bg-gray-700 rounded-xl p-6">
                <h4 class="font-bold text-gray-800 dark:text-white mb-4 text-lg">Detalles del Préstamo</h4>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div class="col-span-2">
                        <p class="text-gray-600 dark:text-gray-400">Cantidad Solicitada:</p>
                        <p class="text-3xl font-bold text-green-700 dark:text-green-400">$${parseFloat(prestamo.cantidad_solicitada).toLocaleString('es-MX', {minimumFractionDigits: 2})}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Estado RH:</p>
                        <span class="px-3 py-1 text-xs font-semibold rounded-full ${
                            prestamo.estado_rh === 'pendiente' ? 'bg-yellow-100 text-yellow-800' :
                            (prestamo.estado_rh === 'aprobado' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800')
                        }">${prestamo.estado_rh.toUpperCase()}</span>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Estado Gerencia:</p>
                        <span class="px-3 py-1 text-xs font-semibold rounded-full ${
                            prestamo.estado_gerencia === 'pendiente' ? 'bg-yellow-100 text-yellow-800' :
                            (prestamo.estado_gerencia === 'aprobado' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800')
                        }">${prestamo.estado_gerencia.toUpperCase()}</span>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Estado Final:</p>
                        <span class="px-3 py-1 text-xs font-semibold rounded-full ${
                            prestamo.estado_final === 'pendiente' ? 'bg-yellow-100 text-yellow-800' :
                            (prestamo.estado_final === 'aprobado' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800')
                        }">${prestamo.estado_final.toUpperCase()}</span>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Fecha de Solicitud:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${new Date(prestamo.fecha_solicitud).toLocaleString('es-MX')}</p>
                    </div>
                    ${prestamo.rh_approver_name ? `
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Aprobado por RH:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${prestamo.rh_approver_name}</p>
                    </div>
                    ` : ''}
                    ${prestamo.gerencia_approver_name ? `
                    <div>
                        <p class="text-gray-600 dark:text-gray-400">Aprobado por Gerencia:</p>
                        <p class="font-semibold text-gray-900 dark:text-white">${prestamo.gerencia_approver_name}</p>
                    </div>
                    ` : ''}
                </div>
            </div>

            ${prestamo.motivo ? `
            <div class="bg-blue-50 dark:bg-blue-900/30 rounded-xl p-6 border-l-4 border-blue-500">
                <h4 class="font-bold text-blue-800 dark:text-blue-300 mb-2 text-lg">Motivo del Préstamo</h4>
                <p class="text-gray-800 dark:text-gray-200">${prestamo.motivo}</p>
            </div>
            ` : ''}

            ${prestamo.motivo_rechazo_rh ? `
            <div class="bg-red-50 dark:bg-red-900/30 rounded-xl p-6 border-l-4 border-red-500">
                <h4 class="font-bold text-red-800 dark:text-red-300 mb-2 text-lg">Motivo de Rechazo (RH)</h4>
                <p class="text-gray-800 dark:text-gray-200">${prestamo.motivo_rechazo_rh}</p>
            </div>
            ` : ''}

            ${prestamo.motivo_rechazo_gerencia ? `
            <div class="bg-red-50 dark:bg-red-900/30 rounded-xl p-6 border-l-4 border-red-500">
                <h4 class="font-bold text-red-800 dark:text-red-300 mb-2 text-lg">Motivo de Rechazo (Gerencia)</h4>
                <p class="text-gray-800 dark:text-gray-200">${prestamo.motivo_rechazo_gerencia}</p>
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

    document.getElementById('contenidoDetallePrestamo').innerHTML = contenido;
    document.getElementById('modalDetallePrestamo').classList.remove('hidden');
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
