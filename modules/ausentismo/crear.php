<?php
require_once __DIR__ . '/../../config/init.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['tipo_usuario'] !== 'empleado' && $_SESSION['tipo_usuario'] !== 'supervisor')) {
    header('Location: ../../index.php');
    exit;
}

// --- INICIO: Lógica de procesamiento del formulario (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $num_ficha_beneficiario = trim($_POST['num_ficha'] ?? '');
    if (empty($num_ficha_beneficiario)) {
        $num_ficha_beneficiario = $_SESSION['num_ficha'];
    }
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    $motivo = trim($_POST['motivo']);
    
    try {
        $db = new Database();
        $pdo = $db->connect();
        
        $empleado_stmt = $pdo->prepare("SELECT nombre, puesto FROM empleados WHERE num_ficha = ?");
        $empleado_stmt->execute([$num_ficha_beneficiario]);
        $empleado = $empleado_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$empleado) {
            throw new Exception("No se encontraron los datos del empleado con ficha: " . $num_ficha_beneficiario);
        }

        $evidencia = null;
        if (isset($_FILES['evidencia']) && $_FILES['evidencia']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/ausentismo/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['evidencia']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $filename = 'ausencia_' . $num_ficha_beneficiario . '_' . uniqid() . '.' . $file_extension;
                $file_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['evidencia']['tmp_name'], $file_path)) {
                    $evidencia = $filename;
                } else {
                     throw new Exception("Error al mover el archivo subido.");
                }
            } else {
                throw new Exception("Tipo de archivo no permitido.");
            }
        }

        if (!$evidencia) {
            throw new Exception("La evidencia es obligatoria para solicitar el permiso.");
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO permisos_ausentismo (num_ficha, nombre_empleado, puesto, fecha_inicio, 
                                             fecha_fin, motivo, evidencia, generado_por, estado, fecha_solicitud)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', NOW())
        ");
        
        $stmt->execute([
            $num_ficha_beneficiario, $empleado['nombre'], $empleado['puesto'], 
            $fecha_inicio, $fecha_fin, $motivo, $evidencia, $_SESSION['num_ficha']
        ]);
        
        $success_message = "Solicitud de permiso enviada. Será revisada por Recursos Humanos.";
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
$page_title = "Solicitar Permiso de Ausentismo";
$base_url = '/web/RH/';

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
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data" class="space-y-8" id="permisoForm">
                <?php echo csrf_field(); ?>

                <!-- Selección de empleado -->
                <div class="space-y-4 border-b border-gray-200 dark:border-gray-700 pb-8">
                    <label class="block text-lg font-bold text-gray-900 dark:text-white">
                        <i data-feather="user" class="w-5 h-5 inline mr-2 text-rh-red dark:text-red-400"></i>
                        Empleado
                    </label>
                    
                    <!-- Opción rápida para uno mismo -->
                    <div class="flex items-center space-x-4 mb-4">
                        <button type="button" id="paramiBtn" 
                                class="bg-blue-50 hover:bg-blue-100 dark:bg-blue-900/30 dark:hover:bg-blue-900/50 text-blue-700 dark:text-blue-300 px-4 py-2 rounded-lg border border-blue-200 dark:border-blue-600 text-sm font-medium transition-colors duration-200">
                            <i data-feather="user" class="w-4 h-4 inline mr-2"></i>
                            Para mí
                        </button>
                        <span class="text-sm text-gray-500 dark:text-gray-400">o busque otro empleado:</span>
                    </div>
                    
                    <?php 
                    require_once '../../includes/employee-lookup.php';
                    renderEmployeeLookup('num_ficha', 'Seleccionar Empleado', false, 'Ej: 001, 123, A001...', '../../');
                    ?>
                </div>

                <!-- Advertencia sobre evidencia -->
                <div class="bg-yellow-50 dark:bg-yellow-900/20 border-l-4 border-yellow-400 dark:border-yellow-600 rounded-xl p-6 transition-colors duration-200">
                    <div class="flex">
                        <div class="flex-shrink-0"><i data-feather="alert-triangle" class="h-5 w-5 text-yellow-500 dark:text-yellow-400"></i></div>
                        <div class="ml-3">
                            <h3 class="text-sm font-bold text-yellow-800 dark:text-yellow-200">Evidencia Obligatoria</h3>
                            <div class="mt-2 text-sm text-yellow-700 dark:text-yellow-300">
                                <p>Debe adjuntar un archivo que justifique su ausencia (certificado médico, documento oficial, etc.). Sin evidencia, la solicitud no podrá ser procesada.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fechas -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <div>
                        <label for="fecha_inicio" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <i data-feather="calendar" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                            Primer Día de Ausencia
                        </label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" required
                               class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 ease-in-out shadow-sm">
                    </div>
                    <div>
                        <label for="fecha_fin" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <i data-feather="calendar" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                            Último Día de Ausencia
                        </label>
                        <input type="date" id="fecha_fin" name="fecha_fin" required
                               class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 ease-in-out shadow-sm">
                    </div>
                </div>

                <!-- Motivo -->
                <div>
                    <label for="motivo" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        <i data-feather="file-text" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                        Motivo Detallado del Permiso
                    </label>
                    <textarea id="motivo" name="motivo" required rows="4" 
                              class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 ease-in-out resize-none shadow-sm"
                              placeholder="Explique brevemente el motivo de su ausencia..."></textarea>
                </div>

                <!-- Evidencia -->
                <div>
                    <label for="evidencia" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        <i data-feather="paperclip" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                        Adjuntar Evidencia <span class="text-rh-red dark:text-red-400">*</span>
                    </label>
                    <input type="file" id="evidencia" name="evidencia" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                           class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-rh-red-light dark:file:bg-red-900/50 file:text-rh-red-dark dark:file:text-red-300 hover:file:bg-rh-red-light/80 dark:hover:file:bg-red-900/80 transition-colors duration-200 cursor-pointer">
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
function initializeAusentismoForm() {
    feather.replace();
    
    const form = document.getElementById('permisoForm');
    const fechaInicioInput = document.getElementById('fecha_inicio');
    const fechaFinInput = document.getElementById('fecha_fin');
    const evidenciaInput = document.getElementById('evidencia');

    if (form) {
        // Toast notification for form submission
        form.addEventListener('submit', function(e) {
            // Show toast for processing
            if (typeof showToast === 'function') {
                showToast('Enviando solicitud de permiso de ausentismo...', 'info', 3000);
            }
            
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `<svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 718-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 714 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>Enviando...`;
            }
        });
    }

    if (fechaInicioInput && fechaFinInput) {
        // Validar que la fecha de fin no sea anterior a la de inicio
        fechaInicioInput.addEventListener('change', function() {
            fechaFinInput.min = this.value;
            if (fechaFinInput.value && new Date(fechaFinInput.value) < new Date(this.value)) {
                fechaFinInput.value = this.value;
                if (typeof showToast === 'function') {
                    showToast('Fecha de fin ajustada automáticamente', 'info', 2000);
                }
            }
        });
        
        // Toast for date validation
        fechaFinInput.addEventListener('change', function() {
            if (fechaInicioInput.value && new Date(this.value) < new Date(fechaInicioInput.value)) {
                this.value = fechaInicioInput.value;
                if (typeof showToast === 'function') {
                    showToast('La fecha de fin no puede ser anterior al inicio', 'warning', 3000);
                }
            }
        });
    }
    
    if (evidenciaInput) {
        // Toast notification for file upload
        evidenciaInput.addEventListener('change', function(e) {
            if (this.files.length > 0) {
                const file = this.files[0];
                const fileName = file.name;
                const fileSize = (file.size / 1024 / 1024).toFixed(2); // MB
                const allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
                const fileExtension = fileName.split('.').pop().toLowerCase();
                
                if (!allowedExtensions.includes(fileExtension)) {
                    if (typeof showToast === 'function') {
                        showToast('Tipo de archivo no permitido. Use: PDF, JPG, PNG, DOC, DOCX', 'error', 4000);
                    }
                    this.value = '';
                    return;
                }
                
                // Check file size (max 10MB)
                if (file.size > 10 * 1024 * 1024) {
                    if (typeof showToast === 'function') {
                        showToast('El archivo es demasiado grande (máx 10MB)', 'warning', 4000);
                    }
                    this.value = '';
                    return;
                }
                
                if (typeof showToast === 'function') {
                    showToast(`Evidencia seleccionada: ${fileName} (${fileSize} MB)`, 'success', 3000);
                }
            }
        });
    }
}

// Función para botón "Para mí"
document.addEventListener('DOMContentLoaded', function() {
    const paramiBtn = document.getElementById('paramiBtn');
    const numFichaInput = document.getElementById('num_ficha');
    
    if (paramiBtn && numFichaInput) {
        paramiBtn.addEventListener('click', function() {
            numFichaInput.value = '<?php echo $_SESSION['num_ficha']; ?>';
            // Disparar el evento de input para que busque los datos
            const event = new Event('input', { bubbles: true });
            numFichaInput.dispatchEvent(event);
        });
    }
});

// Execute immediately for AJAX compatibility
initializeAusentismoForm();

// Also execute when DOM is ready (for direct load)
document.addEventListener('DOMContentLoaded', initializeAusentismoForm);

// Execute when content is loaded via AJAX
document.addEventListener('ajaxContentLoaded', initializeAusentismoForm);
</script>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>