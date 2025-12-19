<?php
require_once __DIR__ . '/../../config/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'seguridad') {
    header('Location: ../../index.php');
    exit;
}

// Procesar acciones de marcar entrada/salida
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    csrf_validate();
    $pase_id = $_POST['pase_id'];
    $action = $_POST['action'];
    $coahuilaTime = getCoahuilaTime();
    $timestamp = formatDateTimeForDB($coahuilaTime);

    try {
        $db = new Database();
        $pdo = $db->connect();
        $success_message = '';

        if ($action === 'marcar_salida') {
            // Para pases de solo salida, el estado cambia a 'completado'
            // Para pases de entrada/salida, cambia a 'activo'
            $stmt_tipo = $pdo->prepare("SELECT tipo_pase FROM pases WHERE id = ?");
            $stmt_tipo->execute([$pase_id]);
            $tipo_pase = $stmt_tipo->fetchColumn();
            $nuevo_estado = ($tipo_pase === 'salida') ? 'completado' : 'activo';

            $stmt = $pdo->prepare("UPDATE pases SET fecha_salida_real = ?, estado = ? WHERE id = ?");
            $stmt->execute([$timestamp, $nuevo_estado, $pase_id]);
            $success_message = "Salida marcada exitosamente.";

        } elseif ($action === 'marcar_entrada') {
            $stmt = $pdo->prepare("UPDATE pases SET fecha_entrada_real = ?, estado = 'completado' WHERE id = ?");
            $stmt->execute([$timestamp, $pase_id]);
            $success_message = "Entrada marcada exitosamente.";
        }
        
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=success&message=' . urlencode($success_message));
        exit;

    } catch (Exception $e) {
        $error_message = "Error al procesar la acción: " . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=error&message=' . urlencode($error_message));
        exit;
    }
}

// Obtener pases activos/pendientes y el nombre de quien los generó
try {
    $db = new Database();
    $pdo = $db->connect();

    // Obtener la fecha actual en zona horaria de Coahuila
    $coahuilaDate = getCoahuilaTime()->format('Y-m-d');

    $stmt = $pdo->prepare("
        SELECT p.*, g.nombre as generador_nombre
        FROM pases p
        JOIN empleados g ON p.generado_por = g.num_ficha
        WHERE p.estado IN ('pendiente', 'activo')
        AND DATE(COALESCE(p.fecha_salida_programada, p.fecha_entrada_programada, p.fecha_solicitud)) >= ?
        ORDER BY p.fecha_solicitud DESC
    ");
    $stmt->execute([$coahuilaDate]);
    $pases = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $pases = [];
    $error = "Error al cargar pases: " . $e->getMessage();
}

// Variables para el layout
$page_title = "Control de Pases";
$base_url = '/web/RH/';

ob_start();
?>

<div class="p-6 space-y-6 animate-fade-in">
    <!-- Hora actual -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 p-6">
        <div class="text-center">
            <div class="text-7xl font-bold text-gray-900 dark:text-white" id="current-time">--:--:--</div>
            <div class="text-lg text-gray-600 dark:text-gray-300" id="current-date">Cargando fecha...</div>
            <div class="text-sm text-rh-red font-semibold mt-2">Zona Horaria: Coahuila, México</div>
        </div>
    </div>

    <!-- Pases Activos -->
    <?php if (empty($pases)): ?>
        <div class="text-center py-16">
            <div class="inline-block bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 p-6 rounded-full">
                <i data-feather="check-circle" class="w-16 h-16"></i>
            </div>
            <h3 class="mt-6 text-2xl font-bold text-gray-800 dark:text-white">No hay pases activos</h3>
            <p class="mt-2 text-gray-500 dark:text-gray-400">Todos los pases han sido procesados.</p>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($pases as $pase): 
                $color_class = '';
                $icon = '';
                switch ($pase['tipo_pase']) {
                    case 'entrada': $color_class = 'green'; $icon = 'log-in'; break;
                    case 'salida': $color_class = 'red'; $icon = 'log-out'; break;
                    case 'entrada_salida': $color_class = 'blue'; $icon = 'refresh-cw'; break;
                }
            ?>
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border-l-4 border-<?php echo $color_class; ?>-500 border-gray-100 dark:border-gray-700 overflow-hidden flex flex-col md:flex-row hover:shadow-2xl transition-all duration-300">
                <!-- Columna de Información -->
                <div class="p-6 flex-grow">
                    <div class="flex items-start space-x-4">
                        <div class="flex-shrink-0 bg-<?php echo $color_class; ?>-100 dark:bg-<?php echo $color_class; ?>-900/30 text-<?php echo $color_class; ?>-600 dark:text-<?php echo $color_class; ?>-400 rounded-full h-16 w-16 flex items-center justify-center ring-4 ring-<?php echo $color_class; ?>-50 dark:ring-<?php echo $color_class; ?>-900/50">
                            <i data-feather="<?php echo $icon; ?>" class="w-8 h-8"></i>
                        </div>
                        <div class="flex-grow">
                            <div class="flex items-center space-x-3">
                                <h3 class="text-xl font-bold text-gray-900 dark:text-white"><?php echo htmlspecialchars($pase['nombre_empleado']); ?></h3>
                                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-<?php echo $color_class; ?>-100 dark:bg-<?php echo $color_class; ?>-900/30 text-<?php echo $color_class; ?>-800 dark:text-<?php echo $color_class; ?>-300">
                                    <?php 
                                    switch($pase['tipo_pase']) {
                                        case 'entrada': echo 'SOLO ENTRADA'; break;
                                        case 'salida': echo 'SOLO SALIDA'; break;
                                        case 'entrada_salida': echo 'ENTRADA Y SALIDA'; break;
                                    }
                                    ?>
                                </span>
                            </div>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Ficha: <?php echo htmlspecialchars($pase['num_ficha']); ?> | <?php echo htmlspecialchars($pase['puesto']); ?></p>
                        </div>
                    </div>
                    <div class="mt-4 space-y-3 text-sm">
                        <!-- Estado actual del pase -->
                        <div class="flex items-center space-x-2">
                            <span class="text-gray-600 dark:text-gray-300 font-medium">Estado:</span>
                            <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $pase['estado'] === 'pendiente' ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300' : 'bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300'; ?>">
                                <?php echo strtoupper($pase['estado']); ?>
                            </span>
                        </div>
                        
                        <!-- Motivo del pase -->
                        <?php if (!empty($pase['motivo'])): ?>
                        <div>
                            <p class="font-semibold text-gray-600 dark:text-gray-300 mb-2">Motivo del Pase:</p>
                            <div class="bg-gray-100 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 p-3 rounded-lg">
                                <p class="text-gray-800 dark:text-white text-sm"><?php echo htmlspecialchars($pase['motivo']); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($pase['fecha_salida_programada'] || $pase['fecha_entrada_programada']): ?>
                        <div>
                            <p class="font-semibold text-gray-600 dark:text-gray-300 mb-2">Horarios Programados:</p>
                            <div class="bg-<?php echo $color_class; ?>-50 dark:bg-<?php echo $color_class; ?>-900/20 border border-<?php echo $color_class; ?>-200 dark:border-<?php echo $color_class; ?>-600 p-3 rounded-lg space-y-2">
                                <?php if ($pase['fecha_salida_programada']): ?>
                                    <div class="flex items-center space-x-2">
                                        <i data-feather="log-out" class="w-4 h-4 text-red-500"></i>
                                        <p class="text-gray-800 dark:text-white"><strong>Salida:</strong> 
                                            <span class="text-lg font-bold text-red-700 dark:text-red-400"><?php 
                                            if (!empty($pase['fecha_salida_programada'])) {
                                                $fecha = date('d/m/Y', strtotime($pase['fecha_salida_programada']));
                                                $hora = !empty($pase['hora_salida_programada']) ? date('g:i A', strtotime($pase['hora_salida_programada'])) : date('g:i A', strtotime($pase['fecha_salida_programada']));
                                                echo $fecha . ' ' . $hora;
                                            } else {
                                                echo 'Sin programar';
                                            }
                                        ?></span></p>
                                    </div>
.                                <?php endif; ?>
                                <?php if ($pase['fecha_entrada_programada']): ?>
                                    <div class="flex items-center space-x-2">
                                        <i data-feather="log-in" class="w-4 h-4 text-green-500"></i>
                                        <p class="text-gray-800 dark:text-white"><strong>Entrada:</strong> 
                                            <span class="text-lg font-bold text-green-700 dark:text-green-400"><?php 
                                            if (!empty($pase['fecha_entrada_programada'])) {
                                                $fecha = date('d/m/Y', strtotime($pase['fecha_entrada_programada']));
                                                $hora = !empty($pase['hora_entrada_programada']) ? date('g:i A', strtotime($pase['hora_entrada_programada'])) : date('g:i A', strtotime($pase['fecha_entrada_programada']));
                                                echo $fecha . ' ' . $hora;
                                            } else {
                                                echo 'Sin programar';
                                            }
                                        ?></span></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Tiempos reales si existen -->
                        <?php if ($pase['fecha_salida_real'] || $pase['fecha_entrada_real']): ?>
                        <div>
                            <p class="font-semibold text-gray-600 dark:text-gray-300 mb-2">Registros Reales:</p>
                            <div class="bg-gray-100 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 p-3 rounded-lg space-y-2">
                                <?php if ($pase['fecha_salida_real']): ?>
                                    <div class="flex items-center space-x-2">
                                        <i data-feather="check-circle" class="w-4 h-4 text-green-600"></i>
                                        <p class="text-gray-800 dark:text-white"><strong>Salida registrada:</strong> 
                                            <span class="text-lg font-bold text-blue-700 dark:text-blue-400"><?php 
                                            if (!empty($pase['fecha_salida_real'])) {
                                                echo date('d/m/Y g:i:s A', strtotime($pase['fecha_salida_real']));
                                            } else {
                                                echo 'Sin registro';
                                            }
                                        ?></span></p>
                                    </div>
                                <?php endif; ?>
                                <?php if ($pase['fecha_entrada_real']): ?>
                                    <div class="flex items-center space-x-2">
                                        <i data-feather="check-circle" class="w-4 h-4 text-green-600"></i>
                                        <p class="text-gray-800 dark:text-white"><strong>Entrada registrada:</strong> 
                                            <span class="text-lg font-bold text-blue-700 dark:text-blue-400"><?php 
                                            if (!empty($pase['fecha_entrada_real'])) {
                                                echo date('d/m/Y g:i:s A', strtotime($pase['fecha_entrada_real']));
                                            } else {
                                                echo 'Sin registro';
                                            }
                                        ?></span></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                     <p class="text-xs text-center text-gray-400 dark:text-gray-500 pt-3 mt-3 border-t dark:border-gray-600">Autorizado por: <?php echo htmlspecialchars($pase['generador_nombre']); ?></p>
                </div>

                <!-- Columna de Acción -->
                <div class="p-4 bg-<?php echo $color_class; ?>-50 dark:bg-<?php echo $color_class; ?>-900/20 border-t md:border-t-0 md:border-l border-<?php echo $color_class; ?>-200 dark:border-<?php echo $color_class; ?>-600 flex items-center justify-center md:w-1/3">
                    <?php 
                    $action_form = null;
                    if ($pase['tipo_pase'] === 'salida' && $pase['estado'] === 'pendiente') {
                        $action_form = ['action' => 'marcar_salida', 'text' => 'MARCAR SALIDA', 'color' => 'red', 'icon' => 'log-out'];
                    } elseif ($pase['tipo_pase'] === 'entrada' && $pase['estado'] === 'pendiente') {
                        $action_form = ['action' => 'marcar_entrada', 'text' => 'MARCAR ENTRADA', 'color' => 'green', 'icon' => 'log-in'];
                    } elseif ($pase['tipo_pase'] === 'entrada_salida') {
                        if ($pase['estado'] === 'pendiente') {
                            $action_form = ['action' => 'marcar_salida', 'text' => 'MARCAR SALIDA', 'color' => 'red', 'icon' => 'log-out'];
                        } elseif ($pase['estado'] === 'activo') {
                            $action_form = ['action' => 'marcar_entrada', 'text' => 'MARCAR ENTRADA', 'color' => 'green', 'icon' => 'log-in'];
                        }
                    }
                    ?>
                    <?php if ($action_form): ?>
                    <form method="POST" class="action-form w-full">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="pase_id" value="<?php echo $pase['id']; ?>">
                        <input type="hidden" name="action" value="<?php echo $action_form['action']; ?>">
                        <button type="submit" class="w-full bg-<?php echo $action_form['color']; ?>-600 hover:bg-<?php echo $action_form['color']; ?>-700 text-white font-bold py-6 px-6 rounded-2xl shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all duration-300 flex items-center justify-center text-xl">
                            <i data-feather="<?php echo $action_form['icon']; ?>" class="w-8 h-8 mr-4"></i>
                            <span><?php echo $action_form['text']; ?></span>
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal de Confirmación -->
<div id="confirmationModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl p-8 w-full max-w-md text-center">
        <div id="modalIconContainer" class="mx-auto h-16 w-16 flex items-center justify-center rounded-full mb-4">
            <!-- El ícono se insertará aquí con JS -->
        </div>
        <h3 class="text-2xl font-bold text-gray-800 dark:text-white" id="modalTitle">Confirmar Acción</h3>
        <p class="text-gray-600 my-4" id="modalMessage">¿Está seguro de que desea continuar?</p>
        <div class="flex justify-center space-x-4 mt-6">
            <button id="cancelButton" class="bg-white text-gray-700 font-semibold py-3 px-8 rounded-xl border-2 border-gray-200 hover:bg-gray-50">Cancelar</button>
            <button id="confirmButton" class="text-white font-semibold py-3 px-8 rounded-xl">Confirmar</button>
        </div>
    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    feather.replace();

    // Actualizar hora en tiempo real
    function updateTime() {
        const now = new Date();
        const options = { timeZone: 'America/Monterrey', hour12: true, hour: '2-digit', minute: '2-digit', second: '2-digit' };
        const dateOptions = { timeZone: 'America/Monterrey', weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('current-time').textContent = now.toLocaleTimeString('es-MX', options);
        document.getElementById('current-date').textContent = now.toLocaleDateString('es-MX', dateOptions);
    }
    updateTime();
    setInterval(updateTime, 1000);

    // Auto refresh cada 30 segundos
    setInterval(() => {
        window.location.reload();
    }, 30000);

    // Lógica del Modal de Confirmación
    const modal = document.getElementById('confirmationModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    const modalIconContainer = document.getElementById('modalIconContainer');
    const confirmButton = document.getElementById('confirmButton');
    const cancelButton = document.getElementById('cancelButton');
    let formToSubmit = null;

    function bindActionForms() {
        document.querySelectorAll('.action-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            formToSubmit = e.target;
            const action = formToSubmit.querySelector('input[name="action"]').value;
            
            // Limpiar el contenedor del ícono antes de agregar uno nuevo
            modalIconContainer.innerHTML = '';
            let iconName = 'alert-triangle';
            
            if (action === 'marcar_salida') {
                modalTitle.textContent = 'Confirmar Salida';
                modalMessage.textContent = '¿Está seguro de que desea registrar la SALIDA del empleado?';
                modalIconContainer.className = 'mx-auto h-16 w-16 flex items-center justify-center rounded-full bg-red-100 mb-4';
                iconName = 'log-out';
                confirmButton.className = 'bg-red-600 hover:bg-red-700 text-white font-semibold py-3 px-8 rounded-xl';
            } else {
                modalTitle.textContent = 'Confirmar Entrada';
                modalMessage.textContent = '¿Está seguro de que desea registrar la ENTRADA del empleado?';
                modalIconContainer.className = 'mx-auto h-16 w-16 flex items-center justify-center rounded-full bg-green-100 mb-4';
                iconName = 'log-in';
                confirmButton.className = 'bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-8 rounded-xl';
            }

            // Crear y agregar el nuevo ícono
            const iconElement = document.createElement('i');
            iconElement.setAttribute('data-feather', iconName);
            iconElement.className = 'h-8 w-8 ' + (action === 'marcar_salida' ? 'text-red-600' : 'text-green-600');
            modalIconContainer.appendChild(iconElement);
            
            feather.replace();
            modal.classList.remove('hidden');
        });
        });
    }
    
    // Initial binding
    bindActionForms();

    cancelButton.addEventListener('click', () => {
        modal.classList.add('hidden');
        formToSubmit = null;
    });

    confirmButton.addEventListener('click', () => {
        if (formToSubmit) {
            const button = formToSubmit.querySelector('button[type="submit"]');
            button.innerHTML = `<i data-feather="loader" class="w-6 h-6 mr-3 animate-spin"></i>PROCESANDO...`;
            button.disabled = true;
            feather.replace();
            formToSubmit.submit();
        }
    });
});
</script>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>
