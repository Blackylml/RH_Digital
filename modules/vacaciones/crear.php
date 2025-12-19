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
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    $comentarios = trim($_POST['comentarios']);
    
    try {
        $db = new Database();
        $pdo = $db->connect();
        
        // Obtener datos del empleado
        $stmt = $pdo->prepare("SELECT nombre, puesto FROM empleados WHERE num_ficha = ?");
        $stmt->execute([$num_ficha]);
        $empleado = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$empleado) {
            header('Location: ' . $_SERVER['PHP_SELF'] . '?status=error&message=' . urlencode('Empleado no encontrado.'));
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO vacaciones (num_ficha, nombre_empleado, puesto, fecha_inicio, fecha_fin,
                                     comentarios, generado_por, estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente')
        ");

        $stmt->execute([
            $num_ficha, $empleado['nombre'], $empleado['puesto'],
            $fecha_inicio, $fecha_fin, $comentarios, $_SESSION['num_ficha']
        ]);
        
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=success&message=' . urlencode('Solicitud de vacaciones creada exitosamente.'));
        exit;

    } catch (Exception $e) {
        $errorMessage = "Error al crear la solicitud: " . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=error&message=' . urlencode($errorMessage));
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

// Variables para el layout
$page_title = "Solicitar Vacaciones";
$page_subtitle = "Crear nueva solicitud de vacaciones para empleados";
$breadcrumb = [
    ['text' => 'Dashboard', 'url' => '../../dashboard.php'],
    ['text' => 'Vacaciones', 'url' => '#'],
    ['text' => 'Nueva Solicitud']
];
$base_url = '/web/RH/';

// Capturar el contenido
ob_start();
?>

<div class="p-6 space-y-6 animate-fade-in">

    <!-- Alert Messages -->
    <?php if (isset($error)): ?>
        <div class="bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 rounded-xl p-6 shadow-lg animate-fade-in transition-colors duration-200">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i data-feather="alert-circle" class="w-6 h-6 text-red-500 dark:text-red-400"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800 dark:text-red-300">Error al procesar la solicitud</h3>
                    <p class="text-sm text-red-700 dark:text-red-400 mt-1"><?php echo $error; ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div class="bg-green-50 dark:bg-green-900/20 border-l-4 border-green-500 rounded-xl p-6 shadow-lg animate-fade-in transition-colors duration-200">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i data-feather="check-circle" class="w-6 h-6 text-green-500 dark:text-green-400"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-green-800 dark:text-green-300">¡Éxito!</h3>
                    <p class="text-sm text-green-700 dark:text-green-400 mt-1"><?php echo $success; ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Form Card -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl hover:shadow-2xl transition-shadow duration-300 border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-8">
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="space-y-8" id="vacacionesForm">
                <?php echo csrf_field(); ?>

                <div class="space-y-8 border-b border-gray-200 dark:border-gray-700 pb-8">
                    <!-- Selección de empleado -->
                    <div class="space-y-4">
                        <label class="block text-lg font-bold text-gray-900 dark:text-white">
                            <i data-feather="user" class="w-5 h-5 inline mr-2 text-rh-red dark:text-red-400"></i>
                            Empleado
                        </label>
                        <?php 
                        // Asegúrate de que el HTML generado por renderEmployeeLookup
                        // use las clases de Tailwind de abajo para el input.
                        require_once '../../includes/employee-lookup.php';
                        renderEmployeeLookup('num_ficha', 'Seleccionar Empleado', true, 'Ej: 001, 123, A001...', '../../');
                        ?>
                        <!-- Ejemplo del HTML que debería generar tu include:
                        <input type="text" name="num_ficha" required
                               class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 ease-in-out shadow-sm"
                               placeholder="Seleccionar Empleado (Ej: 001, 123, A001...)">
                        -->
                    </div>

                    <!-- Fechas de vacaciones -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <!-- Fecha de inicio -->
                        <div>
                            <label for="fecha_inicio" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                <i data-feather="play-circle" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                                Fecha de Inicio
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                     <i data-feather="calendar" class="w-5 h-5 text-gray-400"></i>
                                </div>
                                <input type="date" id="fecha_inicio" name="fecha_inicio" required
                                       class="w-full pl-10 pr-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 ease-in-out shadow-sm">
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Primer día de ausencia del empleado.</p>
                        </div>

                        <!-- Fecha de fin (regreso) -->
                        <div>
                            <label for="fecha_fin" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                <i data-feather="pause-circle" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                                Fecha de Fin
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                     <i data-feather="calendar" class="w-5 h-5 text-gray-400"></i>
                                </div>
                                <input type="date" id="fecha_fin" name="fecha_fin" required
                                       class="w-full pl-10 pr-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 ease-in-out shadow-sm">
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Último día de ausencia. El empleado regresa al día siguiente.</p>
                        </div>
                    </div>
                </div>

                <!-- Comentarios -->
                <div>
                    <label for="comentarios" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        <i data-feather="message-square" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                        Comentarios Adicionales (Opcional)
                    </label>
                    <textarea id="comentarios" name="comentarios" rows="4" 
                              class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 ease-in-out resize-none shadow-sm"
                              placeholder="Añadir notas relevantes sobre la solicitud..."></textarea>
                </div>

                <!-- Información del proceso -->
                <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-500/30 rounded-xl p-6 transition-colors duration-200">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <i data-feather="info" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                        </div>
                        <div class="ml-3">
                            <h4 class="text-sm font-bold text-blue-900 dark:text-blue-200 mb-2">Proceso de Aprobación</h4>
                            <p class="text-sm text-blue-700 dark:text-blue-300">
                                Una vez enviada, la solicitud será revisada para su aprobación. 
                                Se notificará al empleado y al supervisor cuando el estado cambie.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Botones de acción -->
                <div class="pt-8">
                    <div class="flex flex-col sm:flex-row gap-4">
                        <button type="button" onclick="window.history.back()" 
                                class="flex-1 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold py-4 px-6 rounded-xl border-2 border-gray-200 dark:border-gray-600 shadow-md hover:shadow-xl hover:border-gray-400 dark:hover:bg-gray-600 dark:hover:border-gray-500 hover:text-gray-800 dark:hover:text-white transform hover:-translate-y-1 transition-all duration-300 ease-in-out flex items-center justify-center group">
                            <i data-feather="arrow-left" class="w-5 h-5 mr-2 group-hover:animate-bounce"></i>
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="flex-1 bg-gradient-to-r from-rh-red via-red-600 to-rh-red-dark dark:bg-red-600 dark:hover:bg-red-700 text-white font-bold py-4 px-6 rounded-xl shadow-lg hover:shadow-2xl dark:hover:shadow-red-900/50 transform hover:-translate-y-1 hover:scale-105 transition-all duration-300 ease-in-out flex items-center justify-center group relative overflow-hidden">
                            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-700"></div>
                            <i data-feather="send" class="w-5 h-5 mr-2 group-hover:animate-pulse relative z-10"></i>
                            <span class="relative z-10">Enviar Solicitud</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function initializeVacacionesForm() {
    feather.replace();
    
    const vacacionesForm = document.getElementById('vacacionesForm');
    if (vacacionesForm) {
        // Add toast notification for form submission
        vacacionesForm.addEventListener('submit', function(e) {
            // Show toast for processing
            if (typeof showToast === 'function') {
                showToast('Enviando solicitud de vacaciones...', 'info', 3000);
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
    }

    const fechaInicioInput = document.getElementById('fecha_inicio');
    const fechaFinInput = document.getElementById('fecha_fin');

    if (fechaInicioInput && fechaFinInput) {
        const hoy = new Date().toISOString().split('T')[0];
        fechaInicioInput.min = hoy;
        fechaFinInput.min = hoy;

        fechaInicioInput.addEventListener('change', function() {
            if (fechaFinInput.value && fechaFinInput.value < this.value) {
                fechaFinInput.value = this.value;
                if (typeof showToast === 'function') {
                    showToast('Fecha de fin ajustada automáticamente', 'info', 2000);
                }
            }
            fechaFinInput.min = this.value;
        });
        
        // Toast for date validation
        fechaFinInput.addEventListener('change', function() {
            if (fechaInicioInput.value && this.value < fechaInicioInput.value) {
                this.value = fechaInicioInput.value;
                if (typeof showToast === 'function') {
                    showToast('La fecha de fin no puede ser anterior al inicio', 'warning', 3000);
                }
            }
        });
    }
}

// Execute immediately for AJAX compatibility
initializeVacacionesForm();

// Also execute when DOM is ready (for direct load)
document.addEventListener('DOMContentLoaded', initializeVacacionesForm);

// Execute when content is loaded via AJAX
document.addEventListener('ajaxContentLoaded', initializeVacacionesForm);
</script>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>
