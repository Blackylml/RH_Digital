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
    $motivo_baja = trim($_POST['motivo_baja']);
    $fecha_efectiva = $_POST['fecha_efectiva'];
    
    try {
        $db = new Database();
        $pdo = $db->connect();
        
        $stmt = $pdo->prepare("SELECT nombre, puesto FROM empleados WHERE num_ficha = ?");
        $stmt->execute([$num_ficha]);
        $empleado = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$empleado) {
            header('Location: ' . $_SERVER['PHP_SELF'] . '?status=error&message=' . urlencode('Empleado no encontrado.'));
            exit;
        }

        $evidencia = null;
        $upload_error = null;
        
        // Manejar subida de archivo de evidencia
        if (isset($_FILES['evidencia']) && $_FILES['evidencia']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/bajas/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['evidencia']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $filename = 'baja_' . $num_ficha . '_' . uniqid() . '.' . $file_extension;
                $file_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['evidencia']['tmp_name'], $file_path)) {
                    $evidencia = $filename;
                } else {
                    $upload_error = 'No se pudo mover el archivo subido.';
                }
            } else {
                $upload_error = 'Tipo de archivo no permitido.';
            }
        } elseif (isset($_FILES['evidencia']) && $_FILES['evidencia']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload_error = 'Error al subir el archivo. Código: ' . $_FILES['evidencia']['error'];
        }

        if ($upload_error) {
            header('Location: ' . $_SERVER['PHP_SELF'] . '?status=error&message=' . urlencode($upload_error));
            exit;
        }
        
        // --- CAMBIO: Consulta INSERT actualizada para coincidir con la tabla ---
        $stmt = $pdo->prepare("
            INSERT INTO bajas (num_ficha, nombre_empleado, puesto, motivo_baja, 
                               fecha_efectiva, evidencia, generado_por, estado_gerencia, fecha_solicitud)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente', NOW())
        ");
        
        $stmt->execute([
            $num_ficha, $empleado['nombre'], $empleado['puesto'], 
            $motivo_baja, $fecha_efectiva, $evidencia, $_SESSION['num_ficha']
        ]);
        
        $success_message = "Solicitud de baja enviada exitosamente. Será revisada por Gerencia.";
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
$page_title = "Solicitar Baja";
$page_subtitle = "Iniciar el proceso de terminación laboral para un empleado";
$base_url = '/web/RH/';

// Capturar el contenido para el layout
ob_start();
?>

<div class="p-6 space-y-6 animate-fade-in">

    <!-- Alert Messages -->
    <?php if (isset($error)): ?>
        <div class="bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 rounded-xl p-6 shadow-lg animate-fade-in">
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
        <div class="bg-green-50 dark:bg-green-900/20 border-l-4 border-green-500 rounded-xl p-6 shadow-lg animate-fade-in">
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
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all duration-300 ease-in-out transform hover:-translate-y-1 hover:shadow-2xl">
        <div class="p-8">
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data" class="space-y-8" id="bajaForm">
                <?php echo csrf_field(); ?>

                <!-- Advertencia -->
                <div class="bg-yellow-50 dark:bg-yellow-900/20 border-l-4 border-yellow-400 dark:border-yellow-500 rounded-xl p-6">
                    <div class="flex">
                        <div class="flex-shrink-0"><i data-feather="alert-triangle" class="h-5 w-5 text-yellow-500 dark:text-yellow-400"></i></div>
                        <div class="ml-3">
                            <h3 class="text-sm font-bold text-yellow-800 dark:text-yellow-300">Proceso Crítico</h3>
                            <div class="mt-2 text-sm text-yellow-700 dark:text-yellow-400">
                                <p>Esta solicitud iniciará el proceso de terminación laboral. Asegúrese de que toda la información sea correcta y de contar con el respaldo necesario antes de enviar.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Selección de empleado -->
                <div class="space-y-4">
                    <label class="block text-lg font-bold text-gray-900 dark:text-white mb-2">
                        <i data-feather="user-minus" class="w-5 h-5 inline mr-2 text-rh-red"></i>
                        Empleado
                    </label>
                    <?php 
                    require_once '../../includes/employee-lookup.php';
                    renderEmployeeLookup('num_ficha', 'Seleccionar Empleado a dar de baja', true, 'Buscar por número de ficha o nombre...', '../../');
                    ?>
                </div>

                <!-- Fecha y Evidencia -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <div>
                        <label for="fecha_efectiva" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <i data-feather="calendar" class="w-4 h-4 inline mr-2 text-gray-500"></i>
                            Fecha Efectiva de Baja
                        </label>
                        <input type="date" id="fecha_efectiva" name="fecha_efectiva" required min="<?php echo date('Y-m-d'); ?>"
                               class="w-full px-4 py-3 bg-white dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all duration-300 ease-in-out shadow-sm text-gray-900 dark:text-white">
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Último día de labores del empleado.</p>
                    </div>
                    <div>
                        <label for="evidencia" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <i data-feather="paperclip" class="w-4 h-4 inline mr-2 text-gray-500"></i>
                            Evidencia (Opcional)
                        </label>
                        <input type="file" id="evidencia" name="evidencia" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                               class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-rh-red-light file:text-rh-red-dark hover:file:bg-rh-red-light/80">
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Documentos de respaldo (renuncia, etc.)</p>
                    </div>
                </div>

                <!-- Motivo de la baja -->
                <div>
                    <label for="motivo_baja" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        <i data-feather="file-text" class="w-4 h-4 inline mr-2 text-gray-500"></i>
                        Motivo Detallado de la Baja
                    </label>
                    <textarea id="motivo_baja" name="motivo_baja" required rows="5" 
                              class="w-full px-4 py-3 bg-white dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all duration-300 ease-in-out resize-none shadow-sm text-gray-900 dark:text-white"
                              placeholder="Describe detalladamente el motivo de la baja, incluyendo hechos, fechas y cualquier información relevante..."></textarea>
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
                        <span class="relative z-10">Enviar Solicitud de Baja</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function initializeBajaForm() {
    feather.replace();
    
    const bajaForm = document.getElementById('bajaForm');
    if (bajaForm) {
        // Add toast notification for form submission
        bajaForm.addEventListener('submit', function(e) {
            // Show toast for processing
            if (typeof showToast === 'function') {
                showToast('Enviando solicitud de baja...', 'info', 3000);
            }
            
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `<svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 714 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>Enviando...`;
            }
        });
        
        // Add toast notification for file upload
        const fileInput = bajaForm.querySelector('input[type="file"]');
        if (fileInput) {
            fileInput.addEventListener('change', function(e) {
                if (this.files.length > 0) {
                    const fileName = this.files[0].name;
                    const fileSize = (this.files[0].size / 1024 / 1024).toFixed(2); // MB
                    if (typeof showToast === 'function') {
                        showToast(`Archivo seleccionado: ${fileName} (${fileSize} MB)`, 'info', 2000);
                    }
                    
                    // Check file size (max 10MB)
                    if (this.files[0].size > 10 * 1024 * 1024) {
                        if (typeof showToast === 'function') {
                            showToast('El archivo es demasiado grande (máx 10MB)', 'warning', 4000);
                        }
                        this.value = '';
                    }
                }
            });
        }
    }
}

// Execute immediately for AJAX compatibility
initializeBajaForm();

// Also execute when DOM is ready (for direct load)
document.addEventListener('DOMContentLoaded', initializeBajaForm);

// Execute when content is loaded via AJAX
document.addEventListener('ajaxContentLoaded', initializeBajaForm);
</script>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>
