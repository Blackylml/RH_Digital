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
    $categoria_actual = trim($_POST['categoria_actual']);
    $categoria_nueva = trim($_POST['categoria_nueva']);
    $motivo_cambio = trim($_POST['motivo_cambio']);

    try {
        $db = new Database();
        $pdo = $db->connect();
        
        // Obtener datos del empleado
        $stmt_empleado = $pdo->prepare("SELECT nombre, puesto FROM empleados WHERE num_ficha = ?");
        $stmt_empleado->execute([$num_ficha]);
        $empleado = $stmt_empleado->fetch(PDO::FETCH_ASSOC);

        if (!$empleado) {
            throw new Exception("Empleado no encontrado.");
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO cambios_categoria (num_ficha, nombre_empleado, puesto, categoria_actual, categoria_nueva, motivo_cambio, generado_por, estado_rh, fecha_solicitud)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente', NOW())
        ");
        
        $stmt->execute([
            $num_ficha,
            $empleado['nombre'],
            $empleado['puesto'],
            $categoria_actual,
            $categoria_nueva,
            $motivo_cambio,
            $_SESSION['num_ficha']
        ]);
        
        $success_message = "Solicitud de cambio de categoría enviada. Será revisada por RH.";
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
$page_title = "Solicitar Cambio de Categoría";
$base_url = '../../';

// Capturar el contenido para el layout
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
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all duration-300 ease-in-out hover:shadow-2xl">
        <div class="p-8">
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="space-y-8" id="categoriaForm">
                <?php echo csrf_field(); ?>

                <!-- Selección de empleado -->
                <div class="space-y-4 pb-8 border-b border-gray-200 dark:border-gray-700">
                    <label class="block text-lg font-bold text-gray-900 dark:text-white mb-2">
                        <i data-feather="user" class="w-5 h-5 inline mr-2 text-rh-red dark:text-red-400"></i>
                        Empleado
                    </label>
                    <?php 
                    // Este include ya debería funcionar con modo oscuro si actualizaste el archivo
                    require_once '../../includes/employee-lookup.php';
                    renderEmployeeLookup('num_ficha', 'Seleccionar Empleado', true, 'Buscar por número de ficha o nombre...', '../../');
                    ?>
                </div>

                <!-- Categorías -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <div>
                        <label for="categoria_actual" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <i data-feather="tag" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                            Categoría Actual
                        </label>
                        <input type="text" id="categoria_actual" name="categoria_actual" required
                               class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 ease-in-out shadow-sm"
                               placeholder="Ej: Operador A">
                    </div>
                    <div>
                        <label for="categoria_nueva" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <i data-feather="award" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                            Categoría Nueva
                        </label>
                        <input type="text" id="categoria_nueva" name="categoria_nueva" required
                               class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 ease-in-out shadow-sm"
                               placeholder="Ej: Operador B">
                    </div>
                </div>

                <!-- Motivo del Cambio -->
                <div>
                    <label for="motivo_cambio" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        <i data-feather="file-text" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                        Motivo del Cambio
                    </label>
                    <textarea id="motivo_cambio" name="motivo_cambio" required rows="5" 
                              class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 ease-in-out resize-none shadow-sm"
                              placeholder="Justifique detalladamente por qué se solicita el cambio de categoría..."></textarea>
                </div>

                <!-- Botones de acción -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" onclick="window.history.back()" 
                            class="flex-1 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold py-3 px-6 rounded-xl border-2 border-gray-200 dark:border-gray-600 shadow-md hover:shadow-lg hover:border-rh-red dark:hover:border-red-500 hover:text-rh-red dark:hover:text-red-400 transform hover:-translate-y-1 transition-all duration-300 ease-in-out flex items-center justify-center group">
                        <i data-feather="arrow-left" class="w-5 h-5 mr-2"></i>
                        Cancelar
                    </button>
                    <button type="submit" 
                            class="flex-1 bg-gradient-to-r from-rh-red to-rh-red-dark dark:bg-red-600 dark:hover:bg-red-700 text-white font-semibold py-3 px-6 rounded-xl shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all duration-300 ease-in-out flex items-center justify-center group relative overflow-hidden">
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
    document.getElementById('categoriaForm').addEventListener('submit', function(e) {
        if (typeof showToast === 'function') {
            showToast('Enviando solicitud de cambio de categoría...', 'info', 3000);
        }
        
        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>Enviando...`;
    });
    
    // Validación de campos
    const categoriaActual = document.getElementById('categoria_actual');
    const categoriaNueva = document.getElementById('categoria_nueva');
    const motivoCambio = document.getElementById('motivo_cambio');
    
    [categoriaActual, categoriaNueva].forEach(field => {
        field.addEventListener('blur', function() {
            if (this.value.trim().length < 2) {
                if (typeof showToast === 'function') {
                    showToast('La categoría debe tener al menos 2 caracteres', 'warning', 3000);
                }
            }
        });
    });
    
    motivoCambio.addEventListener('blur', function() {
        if (this.value.trim().length < 10) {
            if (typeof showToast === 'function') {
                showToast('El motivo del cambio debe ser más detallado (mínimo 10 caracteres)', 'warning', 4000);
            }
        }
    });
});
</script>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>
