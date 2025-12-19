<?php
require_once __DIR__ . '/../../config/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'supervisor') {
    header('Location: ../../index.php');
    exit;
}

// --- INICIO: Lógica de procesamiento del formulario (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $num_ficha = $_POST['num_ficha'];
    $turno_actual = $_POST['turno_actual'];
    $turno_nuevo = $_POST['turno_nuevo'];
    $fecha_cambio = $_POST['fecha_cambio'];
    $comentarios = trim($_POST['comentarios']);
    
    try {
        $db = new Database();
        $pdo = $db->connect();
        
        // Obtener datos del empleado
        $stmt = $pdo->prepare("SELECT nombre, puesto FROM empleados WHERE num_ficha = ?");
        $stmt->execute([$num_ficha]);
        $empleado = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$empleado) {
            throw new Exception("Empleado no encontrado.");
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO cambios_turno (num_ficha, nombre_empleado, puesto, turno_actual, 
                                     turno_nuevo, fecha_cambio, comentarios, generado_por, fecha_solicitud)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $num_ficha, $empleado['nombre'], $empleado['puesto'], 
            $turno_actual, $turno_nuevo, $fecha_cambio, $comentarios, $_SESSION['num_ficha']
        ]);
        
        $success_message = "Solicitud de cambio de turno creada exitosamente.";
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=success&message=' . urlencode($success_message));
        exit;

    } catch (Exception $e) {
        $error_message = "Error al crear la solicitud: " . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=error&message=' . urlencode($error_message));
        exit;
    }
}
// --- FIN: Lógica de procesamiento del formulario (POST) ---


// --- INICIO: Lógica para mostrar la página (GET) ---
if (isset($_GET['status']) && isset($_GET['message'])) {
    $message = htmlspecialchars(urldecode($_GET['message']));
    if ($_GET['status'] === 'success') {
        $success = $message;
    } elseif ($_GET['status'] === 'error') {
        $error = $message;
    }
}

$turnos = [
    'Primera',
    'Segunda',
    'Tercera'
];

// Variables para el layout
$page_title = "Cambio de Turno";
$base_url = '/web/RH/';

ob_start();
?>

<div class="p-6 space-y-6 animate-fade-in">

    <!-- Mensajes de Alerta -->
    <?php if (isset($error)): ?>
        <div class="bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 rounded-xl p-6 shadow-lg">
            <div class="flex items-center">
                <i data-feather="alert-circle" class="w-5 h-5 text-red-500 mr-3"></i>
                <p class="text-sm text-red-700 dark:text-red-300"><?php echo $error; ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div class="bg-green-50 dark:bg-green-900/20 border-l-4 border-green-500 rounded-xl p-6 shadow-lg">
            <div class="flex items-center">
                <i data-feather="check-circle" class="w-5 h-5 text-green-500 mr-3"></i>
                <p class="text-sm text-green-700 dark:text-green-300"><?php echo $success; ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Form Card -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-8">
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-6">Solicitar Cambio de Turno</h2>
            <form method="POST" class="space-y-8" id="turnosForm">
                <?php echo csrf_field(); ?>
                <!-- Selección de empleado -->
                <?php 
                require_once '../../includes/employee-lookup.php';
                renderEmployeeLookup('num_ficha', 'Empleado para Cambio de Turno', true, 'Ej: 001, 123, A001...', '../../');
                ?>

                <!-- Turnos -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Turno actual -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Turno Actual</label>
                        <select name="turno_actual" required class="w-full px-4 py-3 bg-white dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red text-gray-900 dark:text-white">
                            <option value="">Seleccionar turno actual</option>
                            <?php foreach ($turnos as $turno): ?>
                                <option value="<?php echo htmlspecialchars($turno); ?>"><?php echo htmlspecialchars($turno); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Turno nuevo -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Turno Nuevo</label>
                        <select name="turno_nuevo" required class="w-full px-4 py-3 bg-white dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red text-gray-900 dark:text-white">
                            <option value="">Seleccionar turno nuevo</option>
                            <?php foreach ($turnos as $turno): ?>
                                <option value="<?php echo htmlspecialchars($turno); ?>"><?php echo htmlspecialchars($turno); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Fecha de cambio -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Fecha del Cambio</label>
                    <input type="date" name="fecha_cambio" required
                           min="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-4 py-3 bg-white dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red text-gray-900 dark:text-white">
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Fecha en que entrará en efecto el cambio de turno.</p>
                </div>

                <!-- Comentarios -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Motivo del Cambio (Opcional)</label>
                    <textarea name="comentarios" rows="4" 
                              class="w-full px-4 py-3 bg-white dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red resize-none text-gray-900 dark:text-white"
                              placeholder="Explique el motivo del cambio de turno..."></textarea>
                </div>

                <!-- Botones de acción -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" onclick="window.history.back()" class="flex-1 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold py-3 px-6 rounded-xl border-2 border-gray-200 dark:border-gray-600 shadow-md hover:bg-gray-50 dark:hover:bg-gray-600">
                        Cancelar
                    </button>
                    <button type="submit" class="flex-1 bg-rh-red hover:bg-rh-red-dark text-white font-semibold py-3 px-6 rounded-xl shadow-lg">
                        Enviar Solicitud
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function initializeTurnosForm() {
    feather.replace();
    
    const turnosForm = document.getElementById('turnosForm');
    if (turnosForm) {
        // Add toast notification for form submission
        turnosForm.addEventListener('submit', function(e) {
            // Show toast for processing
            if (typeof showToast === 'function') {
                showToast('Enviando solicitud de cambio de turno...', 'info', 3000);
            }
            
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `<svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>Enviando...`;
            }
        });
        
        // Add validation toasts for shift selection
        const turnoActualSelect = turnosForm.querySelector('select[name="turno_actual"]');
        const turnoNuevoSelect = turnosForm.querySelector('select[name="turno_nuevo"]');
        
        if (turnoActualSelect && turnoNuevoSelect) {
            const validateShifts = () => {
                if (turnoActualSelect.value && turnoNuevoSelect.value && turnoActualSelect.value === turnoNuevoSelect.value) {
                    if (typeof showToast === 'function') {
                        showToast('El turno actual y nuevo no pueden ser iguales', 'warning', 3000);
                    }
                    turnoNuevoSelect.value = '';
                }
            };
            
            turnoActualSelect.addEventListener('change', validateShifts);
            turnoNuevoSelect.addEventListener('change', validateShifts);
        }
    }
}

// Execute immediately for AJAX compatibility
initializeTurnosForm();

// Also execute when DOM is ready (for direct load)
document.addEventListener('DOMContentLoaded', initializeTurnosForm);

// Execute when content is loaded via AJAX
document.addEventListener('ajaxContentLoaded', initializeTurnosForm);
</script>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>