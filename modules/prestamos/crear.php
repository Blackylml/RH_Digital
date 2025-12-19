<?php
require_once __DIR__ . '/../../config/init.php';

// Permite el acceso a empleados y supervisores
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['tipo_usuario'], ['empleado', 'supervisor'])) {
    header('Location: ../../index.php');
    exit;
}

// --- INICIO: Lógica de procesamiento del formulario (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $cantidad_solicitada = $_POST['cantidad_solicitada'];
    $motivo = trim($_POST['motivo']);
    $prestamo_para = $_POST['prestamo_para'] ?? 'propio';

    // Determinar para quién es el préstamo
    if ($prestamo_para === 'otro' && $_SESSION['tipo_usuario'] === 'supervisor') {
        if (empty($_POST['num_ficha'])) {
             header('Location: ' . $_SERVER['PHP_SELF'] . '?status=error&message=' . urlencode("Debe seleccionar un empleado."));
             exit;
        }
        $num_ficha_solicitante = $_POST['num_ficha'];
    } else {
        $num_ficha_solicitante = $_SESSION['num_ficha'];
    }
    
    try {
        $db = new Database();
        $pdo = $db->connect();
        
        $empleado_stmt = $pdo->prepare("SELECT nombre, puesto FROM empleados WHERE num_ficha = ?");
        $empleado_stmt->execute([$num_ficha_solicitante]);
        $empleado = $empleado_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$empleado) {
            throw new Exception("No se encontraron los datos del empleado.");
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO prestamos (num_ficha, nombre_empleado, puesto, cantidad_solicitada, motivo, generado_por, 
                                   estado_rh, estado_gerencia, estado_final, fecha_solicitud)
            VALUES (?, ?, ?, ?, ?, ?, 'pendiente', 'pendiente', 'pendiente', NOW())
        ");
        
        $stmt->execute([
            $num_ficha_solicitante, $empleado['nombre'], $empleado['puesto'], 
            $cantidad_solicitada, $motivo, $_SESSION['num_ficha'] // Quien genera es siempre el usuario logueado
        ]);
        
        $success_message = "Solicitud de préstamo enviada. Será revisada por Recursos Humanos.";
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

// Variables para el layout
$page_title = "Solicitar Préstamo";
$base_url = '../../';

ob_start();
?>

<div class="p-6 space-y-6 animate-fade-in">

    <!-- Alert Messages -->
    <?php if (isset($error)): ?>
        <div class="bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 rounded-xl p-6 shadow-lg animate-fade-in transition-colors duration-200">
            <div class="flex items-center">
                <div class="flex-shrink-0"><i data-feather="alert-circle" class="w-6 h-6 text-red-500 dark:text-red-400"></i></div>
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
                <div class="flex-shrink-0"><i data-feather="check-circle" class="w-6 h-6 text-green-500 dark:text-green-400"></i></div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-green-800 dark:text-green-300">¡Éxito!</h3>
                    <p class="text-sm text-green-700 dark:text-green-400 mt-1"><?php echo $success; ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Form Card -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden hover:shadow-2xl transition-shadow duration-300">
        <div class="p-8">
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="space-y-8" id="prestamoForm">
                <?php echo csrf_field(); ?>

                <?php if ($_SESSION['tipo_usuario'] === 'supervisor'): ?>
                <!-- Selección de para quién es el préstamo (solo para supervisores) -->
                <div class="space-y-4 pb-8 border-b border-gray-200 dark:border-gray-700">
                    <label class="block text-lg font-bold text-gray-900 dark:text-white mb-4">
                        <i data-feather="users" class="w-5 h-5 inline mr-2 text-rh-red dark:text-red-400"></i>
                        ¿Para quién es el préstamo?
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="relative">
                            <input type="radio" name="prestamo_para" value="propio" checked onchange="toggleEmployee()" class="sr-only peer">
                            <div class="p-4 border-2 border-gray-200 dark:border-gray-600 rounded-xl cursor-pointer peer-checked:border-rh-red dark:peer-checked:border-red-500 peer-checked:bg-rh-red-light dark:peer-checked:bg-red-900/30 transition-all text-center font-semibold text-gray-700 dark:text-gray-300">Para mí</div>
                        </label>
                        <label class="relative">
                            <input type="radio" name="prestamo_para" value="otro" onchange="toggleEmployee()" class="sr-only peer">
                            <div class="p-4 border-2 border-gray-200 dark:border-gray-600 rounded-xl cursor-pointer peer-checked:border-rh-red dark:peer-checked:border-red-500 peer-checked:bg-rh-red-light dark:peer-checked:bg-red-900/30 transition-all text-center font-semibold text-gray-700 dark:text-gray-300">Para otro empleado</div>
                        </label>
                    </div>
                </div>
                
                <!-- Sección de empleado (inicialmente oculta) -->
                <div id="empleado_section" class="hidden">
                    <?php 
                    require_once '../../includes/employee-lookup.php';
                    renderEmployeeLookup('num_ficha', 'Seleccionar Empleado', false, 'Buscar por número de ficha o nombre...', '../../');
                    ?>
                </div>
                <?php else: ?>
                    <input type="hidden" name="prestamo_para" value="propio">
                <?php endif; ?>

                <!-- Datos del Solicitante (para préstamos propios) -->
                <div id="datos_propios" class="bg-gray-50 dark:bg-gray-700/50 border dark:border-gray-700 rounded-xl p-6">
                    <h3 class="font-bold text-lg text-gray-800 dark:text-white mb-4">Datos del Solicitante</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                        <div>
                            <label class="block text-gray-500 dark:text-gray-400">Nombre</label>
                            <p class="font-semibold text-gray-900 dark:text-gray-200"><?php echo htmlspecialchars($_SESSION['nombre']); ?></p>
                        </div>
                        <div>
                            <label class="block text-gray-500 dark:text-gray-400">Número de Ficha</label>
                            <p class="font-semibold text-gray-900 dark:text-gray-200"><?php echo htmlspecialchars($_SESSION['num_ficha']); ?></p>
                        </div>
                        <div>
                            <label class="block text-gray-500 dark:text-gray-400">Puesto</label>
                            <p class="font-semibold text-gray-900 dark:text-gray-200"><?php echo htmlspecialchars($_SESSION['puesto']); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Cantidad -->
                <div>
                    <label for="cantidad_solicitada" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        <i data-feather="dollar-sign" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                        Cantidad Solicitada (MXN)
                    </label>
                    <input type="number" id="cantidad_solicitada" name="cantidad_solicitada" required min="1" step="0.01"
                           class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 shadow-sm"
                           placeholder="Ej: 1500.00">
                </div>

                <!-- Motivo -->
                <div>
                    <label for="motivo" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        <i data-feather="file-text" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                        Motivo del Préstamo
                    </label>
                    <textarea id="motivo" name="motivo" required rows="4" 
                              class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 resize-none shadow-sm"
                              placeholder="Describa brevemente el motivo de su solicitud..."></textarea>
                </div>

                <!-- Información del Proceso -->
                <div class="bg-blue-50 dark:bg-gray-700/50 border-l-4 border-blue-400 dark:border-blue-600 rounded-xl p-6">
                    <div class="flex">
                        <div class="flex-shrink-0"><i data-feather="info" class="h-5 w-5 text-blue-500 dark:text-blue-400"></i></div>
                        <div class="ml-3">
                            <h3 class="text-sm font-bold text-blue-800 dark:text-blue-200">Proceso de Aprobación</h3>
                            <div class="mt-2 text-sm text-blue-700 dark:text-blue-300 space-y-1">
                                <p>1. Su solicitud será revisada primero por Recursos Humanos.</p>
                                <p>2. Si es aprobada por RH, pasará a Gerencia para la aprobación final.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botones de acción -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" onclick="window.history.back()" 
                            class="flex-1 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold py-3 px-6 rounded-xl border-2 border-gray-200 dark:border-gray-600 shadow-md hover:shadow-lg hover:border-rh-red dark:hover:border-red-500 hover:text-rh-red dark:hover:text-red-400 transform hover:-translate-y-1 transition-all duration-300 flex items-center justify-center group">
                        <i data-feather="arrow-left" class="w-5 h-5 mr-2"></i>
                        Cancelar
                    </button>
                    <button type="submit" 
                            class="flex-1 bg-gradient-to-r from-rh-red to-rh-red-dark dark:bg-red-600 dark:hover:bg-red-700 text-white font-semibold py-3 px-6 rounded-xl shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all duration-300 flex items-center justify-center group relative overflow-hidden">
                        <i data-feather="send" class="w-5 h-5 mr-2 relative z-10"></i>
                        <span class="relative z-10">Enviar Solicitud</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleEmployee() {
    const checkedRadio = document.querySelector('input[name="prestamo_para"]:checked');
    if (!checkedRadio) {
        console.warn('No radio button selected for prestamo_para');
        return;
    }
    
    const esOtro = checkedRadio.value === 'otro';
    const empleadoSection = document.getElementById('empleado_section');
    const datosPropiosSection = document.getElementById('datos_propios');
    
    if (!empleadoSection || !datosPropiosSection) {
        console.warn('Required sections not found:', { empleadoSection, datosPropiosSection });
        return;
    }
    
    const numFichaInput = empleadoSection.querySelector('input[name="num_ficha"]');

    if (esOtro) {
        empleadoSection.classList.remove('hidden');
        datosPropiosSection.classList.add('hidden');
        if (numFichaInput) numFichaInput.required = true;
    } else {
        empleadoSection.classList.add('hidden');
        datosPropiosSection.classList.remove('hidden');
        if (numFichaInput) numFichaInput.required = false;
    }
}

function initializePrestamoForm() {
    // Solo ejecutar la lógica de toggle si existen los radio buttons (para supervisores)
    if (document.querySelector('input[name="prestamo_para"]')) {
        toggleEmployee();
    }

    const prestamoForm = document.getElementById('prestamoForm');
    if (prestamoForm) {
        prestamoForm.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                // Mostrar toast de procesamiento
                if (typeof showToast === 'function') {
                    showToast('Enviando solicitud de préstamo...', 'info', 3000);
                }
                
                submitBtn.disabled = true;
                submitBtn.innerHTML = `<svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>Enviando...`;
            }
        });
    }
}

// Ejecutar inmediatamente para compatibilidad con AJAX
initializePrestamoForm();

// También ejecutar cuando el DOM está listo (para carga directa)
document.addEventListener('DOMContentLoaded', initializePrestamoForm);

// Ejecutar cuando se carga contenido vía AJAX
document.addEventListener('ajaxContentLoaded', initializePrestamoForm);
</script>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>
