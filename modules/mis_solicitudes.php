<?php
require_once __DIR__ . '/../config/init.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

try {
    $db = new Database();
    $pdo = $db->connect();
    
    $mis_solicitudes = [];
    
    // Pases
    $stmt = $pdo->prepare("
        SELECT 'pase' as tipo, id, tipo_pase as subtipo, motivo as descripcion, 
               estado, fecha_solicitud, fecha_salida_real, fecha_entrada_real,
               nombre_empleado, num_ficha as empleado_ficha
        FROM pases 
        WHERE generado_por = ? OR num_ficha = ?
        ORDER BY fecha_solicitud DESC
    ");
    $stmt->execute([$_SESSION['num_ficha'], $_SESSION['num_ficha']]);
    $pases = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $mis_solicitudes = array_merge($mis_solicitudes, $pases);
    
    // Vacaciones
    $stmt = $pdo->prepare("
        SELECT 'vacaciones' as tipo, id, '' as subtipo, 
               CONCAT('Del ', DATE_FORMAT(fecha_inicio, '%d/%m/%Y'), ' al ', DATE_FORMAT(fecha_fin, '%d/%m/%Y')) as descripcion,
               estado, fecha_solicitud, motivo_rechazo, nombre_empleado, num_ficha as empleado_ficha
        FROM vacaciones 
        WHERE generado_por = ? OR num_ficha = ?
        ORDER BY fecha_solicitud DESC
    ");
    $stmt->execute([$_SESSION['num_ficha'], $_SESSION['num_ficha']]);
    $vacaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $mis_solicitudes = array_merge($mis_solicitudes, $vacaciones);
    
    // Préstamos
    $stmt = $pdo->prepare("
        SELECT 'prestamo' as tipo, id, '' as subtipo,
               CONCAT('$', FORMAT(cantidad_solicitada, 2), ' - ', motivo) as descripcion,
               estado_final as estado, fecha_solicitud, 
               COALESCE(motivo_rechazo_rh, motivo_rechazo_gerencia) as motivo_rechazo,
               nombre_empleado, num_ficha as empleado_ficha
        FROM prestamos 
        WHERE generado_por = ? OR num_ficha = ?
        ORDER BY fecha_solicitud DESC
    ");
    $stmt->execute([$_SESSION['num_ficha'], $_SESSION['num_ficha']]);
    $prestamos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $mis_solicitudes = array_merge($mis_solicitudes, $prestamos);
    
    // Cambios de turno
    $stmt = $pdo->prepare("
        SELECT 'cambio_turno' as tipo, id, '' as subtipo,
               CONCAT('De ', turno_actual, ' a ', turno_nuevo) as descripcion,
               estado, fecha_solicitud, motivo_rechazo, nombre_empleado, num_ficha as empleado_ficha
        FROM cambios_turno 
        WHERE generado_por = ? OR num_ficha = ?
        ORDER BY fecha_solicitud DESC
    ");
    $stmt->execute([$_SESSION['num_ficha'], $_SESSION['num_ficha']]);
    $cambios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $mis_solicitudes = array_merge($mis_solicitudes, $cambios);
    
    // Permisos de ausentismo
    $stmt = $pdo->prepare("
        SELECT 'ausentismo' as tipo, id, '' as subtipo,
               CONCAT('Permiso de ausentismo por ', motivo, ' (', DATE_FORMAT(fecha_inicio, '%d/%m/%Y'), ' - ', DATE_FORMAT(fecha_fin, '%d/%m/%Y'), ')') as descripcion,
               estado, fecha_solicitud, motivo_rechazo, nombre_empleado, num_ficha as empleado_ficha
        FROM permisos_ausentismo 
        WHERE generado_por = ? OR num_ficha = ?
        ORDER BY fecha_solicitud DESC
    ");
    $stmt->execute([$_SESSION['num_ficha'], $_SESSION['num_ficha']]);
    $ausentismo = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $mis_solicitudes = array_merge($mis_solicitudes, $ausentismo);
    
    // Tiempo Extra
    $stmt = $pdo->prepare("
        SELECT 'tiempo_extra' as tipo, id, '' as subtipo,
               CONCAT('Tiempo extra - ', DATE_FORMAT(dia_inicio, '%d/%m/%Y')) as descripcion,
               estado_gerencia as estado, fecha_solicitud, motivo_rechazo, 
               '' as nombre_empleado, '' as empleado_ficha
        FROM tiempo_extra 
        WHERE generado_por = ?
        ORDER BY fecha_solicitud DESC
    ");
    $stmt->execute([$_SESSION['num_ficha']]);
    $tiempo_extra = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $mis_solicitudes = array_merge($mis_solicitudes, $tiempo_extra);
    
    // Cambios de Categoría
    $stmt = $pdo->prepare("
        SELECT 'cambio_categoria' as tipo, id, '' as subtipo,
               CONCAT('De ', categoria_actual, ' a ', categoria_nueva) as descripcion,
               CASE
                   WHEN estado_lean = 'rechazado' THEN 'rechazado'
                   WHEN estado_lean = 'aprobado' THEN 'aprobado'
                   ELSE 'pendiente'
               END as estado, 
               fecha_solicitud, motivo_rechazo, nombre_empleado, num_ficha as empleado_ficha
        FROM cambios_categoria 
        WHERE generado_por = ? OR num_ficha = ?
        ORDER BY fecha_solicitud DESC
    ");
    $stmt->execute([$_SESSION['num_ficha'], $_SESSION['num_ficha']]);
    $cambios_categoria = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $mis_solicitudes = array_merge($mis_solicitudes, $cambios_categoria);
    
    // Ordenar por fecha
    usort($mis_solicitudes, function($a, $b) {
        return strtotime($b['fecha_solicitud']) - strtotime($a['fecha_solicitud']);
    });
    
    // Agrupar por estado para estadísticas
    $stats = [
        'pendiente' => 0,
        'aprobado' => 0,
        'completado' => 0,
        'rechazado' => 0,
        'activo' => 0
    ];
    
    foreach ($mis_solicitudes as $solicitud) {
        $estado = $solicitud['estado'];
        if (isset($stats[$estado])) {
            $stats[$estado]++;
        }
    }
    
} catch (Exception $e) {
    $mis_solicitudes = [];
    $stats = [
        'pendiente' => 0,
        'aprobado' => 0,
        'completado' => 0,
        'rechazado' => 0,
        'activo' => 0
    ];
    $error = "Error al cargar solicitudes: " . $e->getMessage();
}

// Variables para el layout
$page_title = "Mis Solicitudes";
$base_url = '/web/RH/';

ob_start();
?>

<div class="p-6 space-y-6 animate-fade-in">
    <!-- Header -->
    <div class="bg-gradient-to-r from-rh-red to-rh-red-dark rounded-2xl shadow-xl p-6 text-white mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Mis Solicitudes</h1>
                <p class="text-rh-red-light">Seguimiento de todas tus solicitudes</p>
            </div>
            <div class="text-right">
                <div class="text-4xl font-bold" id="total-count"><?php echo count($mis_solicitudes); ?></div>
                <div class="text-sm text-rh-red-light">Total de solicitudes</div>
            </div>
        </div>
    </div>

    <!-- Barra de filtros -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 mb-6 overflow-hidden">
        <div class="flex overflow-x-auto justify-between lg:justify-center">
            <?php 
            $filter_config = [
                'todas' => ['label' => 'Todas', 'icon' => 'list', 'count' => count($mis_solicitudes)],
                'pase' => ['label' => 'Pases', 'icon' => 'key', 'count' => 0],
                'vacaciones' => ['label' => 'Vacaciones', 'icon' => 'calendar', 'count' => 0],
                'prestamo' => ['label' => 'Préstamos', 'icon' => 'dollar-sign', 'count' => 0],
                'cambio_turno' => ['label' => 'Cambios de Turno', 'icon' => 'rotate-cw', 'count' => 0],
                'ausentismo' => ['label' => 'Ausentismo', 'icon' => 'user-x', 'count' => 0],
                'tiempo_extra' => ['label' => 'Tiempo Extra', 'icon' => 'clock', 'count' => 0],
                'cambio_categoria' => ['label' => 'Cambios de Categoría', 'icon' => 'trending-up', 'count' => 0]
            ];

            // Contar solicitudes por tipo
            foreach ($mis_solicitudes as $solicitud) {
                if (isset($filter_config[$solicitud['tipo']])) {
                    $filter_config[$solicitud['tipo']]['count']++;
                }
            }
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

    <?php if (isset($error)): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg">
            <div class="flex items-center">
                <i data-feather="alert-circle" class="w-5 h-5 text-red-500 mr-3"></i>
                <p class="text-red-700"><?php echo htmlspecialchars($error); ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($mis_solicitudes)): ?>
        <div class="text-center py-16">
            <div class="inline-block bg-gray-100 text-gray-400 p-8 rounded-full mb-6">
                <i data-feather="inbox" class="w-16 h-16"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-600 dark:text-gray-300 mb-2">No hay solicitudes</h3>
            <p class="text-gray-500">Aún no tienes solicitudes registradas en el sistema.</p>
        </div>
    <?php else: ?>
        <!-- Lista de solicitudes -->
        <div class="space-y-4">
            <?php foreach ($mis_solicitudes as $solicitud): ?>
                <?php
                // Configuración de tipos
                $tipo_config = [
                    'pase' => [
                        'title' => 'Pase de ' . ucfirst(str_replace('_', ' y ', $solicitud['subtipo'])),
                        'icon' => 'key',
                        'color' => 'blue'
                    ],
                    'vacaciones' => [
                        'title' => 'Solicitud de Vacaciones',
                        'icon' => 'calendar',
                        'color' => 'green'
                    ],
                    'prestamo' => [
                        'title' => 'Solicitud de Préstamo',
                        'icon' => 'dollar-sign',
                        'color' => 'purple'
                    ],
                    'cambio_turno' => [
                        'title' => 'Cambio de Turno',
                        'icon' => 'rotate-cw',
                        'color' => 'orange'
                    ],
                    'ausentismo' => [
                        'title' => 'Permiso de Ausentismo',
                        'icon' => 'user-x',
                        'color' => 'red'
                    ],
                    'tiempo_extra' => [
                        'title' => 'Tiempo Extra',
                        'icon' => 'clock',
                        'color' => 'indigo'
                    ],
                    'cambio_categoria' => [
                        'title' => 'Cambio de Categoría',
                        'icon' => 'trending-up',
                        'color' => 'cyan'
                    ]
                ];
                
                $config = $tipo_config[$solicitud['tipo']] ?? [
                    'title' => ucfirst($solicitud['tipo']),
                    'icon' => 'file',
                    'color' => 'gray'
                ];
                
                // Configuración de estados
                $estado = $solicitud['estado'];
                $estado_config = [
                    'pendiente' => ['color' => 'yellow', 'icon' => 'clock'],
                    'aprobado' => ['color' => 'green', 'icon' => 'check-circle'],
                    'completado' => ['color' => 'blue', 'icon' => 'check-square'],
                    'rechazado' => ['color' => 'red', 'icon' => 'x-circle'],
                    'activo' => ['color' => 'purple', 'icon' => 'activity']
                ];
                
                $estado_info = $estado_config[$estado] ?? ['color' => 'gray', 'icon' => 'help-circle'];
                ?>
                
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 overflow-hidden hover:shadow-xl transition-all duration-300 solicitud-item" data-tipo="<?php echo $solicitud['tipo']; ?>">
                    <div class="p-6">
                        <div class="flex items-start space-x-4">
                            <!-- Icono del tipo -->
                            <div class="flex-shrink-0 bg-<?php echo $config['color']; ?>-100 text-<?php echo $config['color']; ?>-600 rounded-full h-14 w-14 flex items-center justify-center">
                                <i data-feather="<?php echo $config['icon']; ?>" class="w-7 h-7"></i>
                            </div>
                            
                            <!-- Contenido principal -->
                            <div class="flex-grow">
                                <div class="flex items-center justify-between mb-3">
                                    <h3 class="text-xl font-bold text-gray-900 dark:text-white"><?php echo $config['title']; ?></h3>
                                    <div class="flex items-center space-x-2">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-<?php echo $estado_info['color']; ?>-100 text-<?php echo $estado_info['color']; ?>-800">
                                            <i data-feather="<?php echo $estado_info['icon']; ?>" class="w-4 h-4 mr-1"></i>
                                            <?php echo ucfirst($estado); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <!-- Descripción -->
                                <p class="text-gray-700 dark:text-gray-300 mb-4 text-lg"><?php echo htmlspecialchars($solicitud['descripcion']); ?></p>
                                
                                <!-- Información adicional -->
                                <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 space-y-2">
                                    <div class="flex items-center text-sm text-gray-600 dark:text-gray-300">
                                        <i data-feather="calendar" class="w-4 h-4 mr-2"></i>
                                        <span class="font-medium">Solicitado:</span>
                                        <span class="ml-2"><?php echo date('d/m/Y g:i A', strtotime($solicitud['fecha_solicitud'])); ?></span>
                                    </div>
                                    
                                    <?php if ($solicitud['tipo'] === 'pase'): ?>
                                        <?php if ($solicitud['fecha_salida_real']): ?>
                                            <div class="flex items-center text-sm text-gray-600 dark:text-gray-300">
                                                <i data-feather="log-out" class="w-4 h-4 mr-2"></i>
                                                <span class="font-medium">Salida real:</span>
                                                <span class="ml-2"><?php echo date('d/m/Y g:i A', strtotime($solicitud['fecha_salida_real'])); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($solicitud['fecha_entrada_real']): ?>
                                            <div class="flex items-center text-sm text-gray-600 dark:text-gray-300">
                                                <i data-feather="log-in" class="w-4 h-4 mr-2"></i>
                                                <span class="font-medium">Entrada real:</span>
                                                <span class="ml-2"><?php echo date('d/m/Y g:i A', strtotime($solicitud['fecha_entrada_real'])); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($solicitud['nombre_empleado']) && $solicitud['empleado_ficha'] !== $_SESSION['num_ficha']): ?>
                                        <div class="flex items-center text-sm text-gray-600 dark:text-gray-300">
                                            <i data-feather="user" class="w-4 h-4 mr-2"></i>
                                            <span class="font-medium">Empleado:</span>
                                            <span class="ml-2"><?php echo htmlspecialchars($solicitud['nombre_empleado']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($solicitud['motivo_rechazo']) && $solicitud['motivo_rechazo']): ?>
                                        <div class="flex items-start text-sm">
                                            <?php if ($solicitud['tipo'] === 'cambio_categoria' && $solicitud['estado'] === 'aprobado'): ?>
                                                <i data-feather="message-circle" class="w-4 h-4 mr-2 text-blue-500 mt-0.5"></i>
                                                <div>
                                                    <span class="font-medium text-blue-600">Comentarios de la decisión:</span>
                                                    <p class="text-blue-600 ml-0 mt-1"><?php echo htmlspecialchars($solicitud['motivo_rechazo']); ?></p>
                                                </div>
                                            <?php else: ?>
                                                <i data-feather="alert-triangle" class="w-4 h-4 mr-2 text-red-500 mt-0.5"></i>
                                                <div>
                                                    <?php if ($solicitud['tipo'] === 'cambio_categoria'): ?>
                                                        <span class="font-medium text-red-600">Motivo del rechazo:</span>
                                                    <?php else: ?>
                                                        <span class="font-medium text-red-600">Motivo de rechazo:</span>
                                                    <?php endif; ?>
                                                    <p class="text-red-600 ml-0 mt-1"><?php echo htmlspecialchars($solicitud['motivo_rechazo']); ?></p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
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
        
        .solicitud-item {
            display: block;
        }
        
        .solicitud-item.hidden {
            display: none !important;
        }
    </style>

    <script>
        let currentFilter = 'todas';
        
        function filterSolicitudes(tipo) {
            currentFilter = tipo;
            
            // Actualizar botones de filtro
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            document.querySelector(`[data-filter="${tipo}"]`).classList.add('active');
            
            // Filtrar solicitudes
            const solicitudes = document.querySelectorAll('.solicitud-item');
            let visibleCount = 0;
            
            solicitudes.forEach(solicitud => {
                const tipoSolicitud = solicitud.getAttribute('data-tipo');
                
                if (tipo === 'todas' || tipoSolicitud === tipo) {
                    solicitud.classList.remove('hidden');
                    visibleCount++;
                } else {
                    solicitud.classList.add('hidden');
                }
            });
            
            // Actualizar contador
            document.getElementById('total-count').textContent = visibleCount;
            
            // Mostrar toast informativo sobre el filtro
            if (tipo !== 'todas' && typeof showToast === 'function') {
                const filterName = document.querySelector(`[data-filter="${tipo}"] .font-semibold`).textContent;
                showToast(`Mostrando ${visibleCount} solicitudes de ${filterName}`, 'info', 2000);
            }
            
            // Mostrar mensaje si no hay solicitudes del tipo seleccionado
            const emptyMessage = document.getElementById('empty-message');
            const solicitudesList = document.querySelector('.space-y-4');
            
            if (visibleCount === 0 && tipo !== 'todas') {
                if (!emptyMessage) {
                    const messageDiv = document.createElement('div');
                    messageDiv.id = 'empty-message';
                    messageDiv.className = 'text-center py-16';
                    messageDiv.innerHTML = `
                        <div class="inline-block bg-gray-100 text-gray-400 p-8 rounded-full mb-6">
                            <i data-feather="filter" class="w-16 h-16"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-600 dark:text-gray-300 mb-2">No hay solicitudes de este tipo</h3>
                        <p class="text-gray-500">No tienes solicitudes registradas de este tipo.</p>
                    `;
                    solicitudesList.parentNode.insertBefore(messageDiv, solicitudesList.nextSibling);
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
        });
    </script>
</div>

<?php
$content = ob_get_clean();
include '../includes/layout.php';
?>