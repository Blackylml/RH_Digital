<?php
require_once __DIR__ . '/../../config/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'supervisor') {
    header('Location: ../../index.php');
    exit;
}

// --- INICIO: Lógica de procesamiento del formulario (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $puesto_requerido = trim($_POST['puesto_requerido']);
    $caracteristicas = trim($_POST['caracteristicas']);
    $cantidad_personas = intval($_POST['cantidad_personas']);
    $salario_mensual = floatval($_POST['salario_mensual']);

    try {
        $db = new Database();
        $pdo = $db->connect();

        $stmt = $pdo->prepare("
            INSERT INTO altas (puesto_requerido, caracteristicas, cantidad_personas, salario_mensual, generado_por, estado_gerencia, fecha_solicitud)
            VALUES (?, ?, ?, ?, ?, 'pendiente', NOW())
        ");

        $stmt->execute([
            $puesto_requerido, $caracteristicas, $cantidad_personas, $salario_mensual, $_SESSION['num_ficha']
        ]);

        $success_message = "Solicitud de alta enviada exitosamente. Será revisada por Gerencia.";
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
$page_title = "Solicitar Alta de Personal";
$base_url = '../../';

// Capturar el contenido para el layout
ob_start();
?>

<div class="p-6 space-y-6 animate-fade-in">

    <!-- Alert Messages -->
    <?php if (isset($error)): ?>
        <div class="bg-red-50 border-l-4 border-red-500 rounded-xl p-6 shadow-lg animate-fade-in">
            <div class="flex items-center">
                <div class="flex-shrink-0"><i data-feather="alert-circle" class="w-6 h-6 text-red-500"></i></div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">Error al procesar la solicitud</h3>
                    <p class="text-sm text-red-700 mt-1"><?php echo $error; ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div class="bg-green-50 border-l-4 border-green-500 rounded-xl p-6 shadow-lg animate-fade-in">
            <div class="flex items-center">
                <div class="flex-shrink-0"><i data-feather="check-circle" class="w-6 h-6 text-green-500"></i></div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-green-800">¡Éxito!</h3>
                    <p class="text-sm text-green-700 mt-1"><?php echo $success; ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Form Card -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all duration-300 ease-in-out transform hover:-translate-y-1 hover:shadow-2xl">
        <div class="p-8">
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="space-y-8" id="altaForm">
                <?php echo csrf_field(); ?>

                <!-- Puesto y Cantidad -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <div>
                        <label for="puesto_requerido" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <i data-feather="briefcase" class="w-4 h-4 inline mr-2 text-gray-500"></i>
                            Puesto Requerido
                        </label>
                        <input type="text" id="puesto_requerido" name="puesto_requerido" required
                               class="w-full px-4 py-3 bg-white dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all duration-300 ease-in-out shadow-sm text-gray-900 dark:text-white"
                               placeholder="Ej: Operador de Producción">
                    </div>
                    <div>
                        <label for="cantidad_personas" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <i data-feather="users" class="w-4 h-4 inline mr-2 text-gray-500"></i>
                            Cantidad de Personas
                        </label>
                        <input type="number" id="cantidad_personas" name="cantidad_personas" min="1" max="50" required
                               class="w-full px-4 py-3 bg-white dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all duration-300 ease-in-out shadow-sm text-gray-900 dark:text-white"
                               placeholder="1">
                    </div>
                </div>

                <!-- Salario Mensual -->
                <div>
                    <label for="salario_mensual" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        <i data-feather="dollar-sign" class="w-4 h-4 inline mr-2 text-gray-500"></i>
                        Salario Mensual
                    </label>
                    <input type="number" id="salario_mensual" name="salario_mensual" min="0" step="0.01" required
                           class="w-full px-4 py-3 bg-white dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all duration-300 ease-in-out shadow-sm text-gray-900 dark:text-white"
                           placeholder="Ej: 15000.00">
                </div>

                <!-- Características y aptitudes -->
                <div>
                    <label for="caracteristicas" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        <i data-feather="list" class="w-4 h-4 inline mr-2 text-gray-500"></i>
                        Características y Aptitudes Requeridas
                    </label>
                    <textarea id="caracteristicas" name="caracteristicas" required rows="6" 
                              class="w-full px-4 py-3 bg-white dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all duration-300 ease-in-out resize-none shadow-sm text-gray-900 dark:text-white"
                              placeholder="Describa detalladamente el perfil requerido:&#10;• Experiencia laboral&#10;• Habilidades técnicas&#10;• Nivel educativo&#10;• Competencias (trabajo en equipo, etc.)"></textarea>
                </div>

                <!-- Botones de acción -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" onclick="window.history.back()" 
                            class="flex-1 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold py-3 px-6 rounded-xl border-2 border-gray-200 dark:border-gray-600 shadow-md hover:shadow-lg hover:border-rh-red hover:text-rh-red transform hover:-translate-y-1 transition-all duration-300 ease-in-out flex items-center justify-center group">
                        <i data-feather="arrow-left" class="w-5 h-5 mr-2"></i>
                        Cancelar
                    </button>
                    <button type="submit" 
                            class="flex-1 bg-gradient-to-r from-rh-red to-rh-red-dark text-white font-semibold py-3 px-6 rounded-xl shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all duration-300 ease-in-out flex items-center justify-center group relative overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-700"></div>
                        <i data-feather="send" class="w-5 h-5 mr-2 relative z-10"></i>
                        <span class="relative z-10">Enviar Solicitud</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const altaForm = document.getElementById('altaForm');
    // Validaciones de campos
    const puestoRequerido = document.getElementById('puesto_requerido');
    const caracteristicas = document.getElementById('caracteristicas');
    const cantidadPersonas = document.getElementById('cantidad_personas');
    
    puestoRequerido.addEventListener('blur', function() {
        if (this.value.trim().length < 3) {
            if (typeof showToast === 'function') {
                showToast('El puesto requerido debe tener al menos 3 caracteres', 'warning', 3000);
            }
        }
    });
    
    caracteristicas.addEventListener('blur', function() {
        if (this.value.trim().length < 20) {
            if (typeof showToast === 'function') {
                showToast('Las características deben ser más detalladas (mínimo 20 caracteres)', 'warning', 4000);
            }
        }
    });
    
    cantidadPersonas.addEventListener('change', function() {
        const cantidad = parseInt(this.value);
        if (cantidad > 10) {
            if (typeof showToast === 'function') {
                showToast('Para solicitudes de más de 10 personas, considere contactar directamente a RH', 'info', 5000);
            }
        }
    });
    
    altaForm.addEventListener('submit', function(e) {
        if (typeof showToast === 'function') {
            showToast('Enviando solicitud de alta de personal...', 'info', 3000);
        }
        
        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>Enviando...`;
    });
});
</script>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>
