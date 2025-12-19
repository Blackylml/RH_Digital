<?php
require_once __DIR__ . '/../../config/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'supervisor') {
    header('Location: ../../index.php');
    exit;
}

// --- INICIO: Lógica de procesamiento del formulario (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $empleados_partidas = $_POST['empleado_ficha'];
    $ordenes_trabajo = $_POST['orden_trabajo'];
    $estaciones = $_POST['estacion'];
    $comentarios = $_POST['comentarios'];
    $pdo = null;

    try {
        $db = new Database();
        $pdo = $db->connect();
        $pdo->beginTransaction();

        // 1. Manejar la subida del archivo opcional
        $evidencia = null;
        if (isset($_FILES['evidencia']) && $_FILES['evidencia']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/tiempo_por_tiempo/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $file_extension = strtolower(pathinfo($_FILES['evidencia']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $filename = 'tpt_' . uniqid() . '.' . $file_extension;
                if (move_uploaded_file($_FILES['evidencia']['tmp_name'], $upload_dir . $filename)) {
                    $evidencia = $filename;
                } else {
                    throw new Exception("Error al mover el archivo subido.");
                }
            } else {
                throw new Exception("Tipo de archivo no válido.");
            }
        }

        // 2. Obtener el siguiente ID para tiempo_por_tiempo manualmente (mínimo 300)
        $stmt_max_tpt = $pdo->query("SELECT GREATEST(COALESCE(MAX(id), 0) + 1, 300) as next_id FROM tiempo_por_tiempo FOR UPDATE");
        $tpt_id = $stmt_max_tpt->fetch(PDO::FETCH_ASSOC)['next_id'];

        // 3. Insertar el registro principal en `tiempo_por_tiempo`
        $stmt_main = $pdo->prepare("
            INSERT INTO tiempo_por_tiempo (id, evidencia, generado_por, estado, fecha_solicitud)
            VALUES (?, ?, ?, 'pendiente', NOW())
        ");
        $stmt_main->execute([$tpt_id, $evidencia, $_SESSION['num_ficha']]);

        // 4. Obtener el siguiente ID disponible para partidas manualmente (mínimo 700)
        $stmt_max_id = $pdo->query("SELECT GREATEST(COALESCE(MAX(id), 0) + 1, 700) as next_id FROM tiempo_por_tiempo_partidas FOR UPDATE");
        $next_id = $stmt_max_id->fetch(PDO::FETCH_ASSOC)['next_id'];

        // 5. Insertar cada partida
        $stmt_partida = $pdo->prepare("
            INSERT INTO tiempo_por_tiempo_partidas (id, tiempo_por_tiempo_id, num_ficha, nombre_empleado, orden_trabajo, comentarios, estacion)
            VALUES (?, ?, ?, (SELECT nombre FROM empleados WHERE num_ficha = ?), ?, ?, ?)
        ");

        for ($i = 0; $i < count($empleados_partidas); $i++) {
            if (!empty($empleados_partidas[$i])) {
                $stmt_partida->execute([
                    $next_id++,
                    $tpt_id,
                    $empleados_partidas[$i],
                    $empleados_partidas[$i],
                    $ordenes_trabajo[$i],
                    isset($comentarios[$i]) ? trim($comentarios[$i]) : null,
                    $estaciones[$i]
                ]);
            }
        }

        $pdo->commit();
        $success_message = "Solicitud de Tiempo por Tiempo enviada exitosamente.";
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=success&message=' . urlencode($success_message));
        exit;

    } catch (Exception $e) {
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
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
$page_title = "Solicitar Tiempo por Tiempo";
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
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data" class="space-y-8" id="tptForm">
                <?php echo csrf_field(); ?>

                <!-- Evidencia Opcional -->
                <div>
                    <label for="evidencia" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        <i data-feather="paperclip" class="w-4 h-4 inline mr-2 text-gray-500 dark:text-gray-400"></i>
                        Adjuntar Evidencia (Opcional)
                    </label>
                    <input type="file" id="evidencia" name="evidencia" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                           class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-rh-red-light dark:file:bg-red-900/50 file:text-rh-red-dark dark:file:text-red-300 hover:file:bg-rh-red-light/80 dark:hover:file:bg-red-900/80 transition-colors duration-200 cursor-pointer">
                </div>

                <!-- Partidas Dinámicas -->
                <div class="space-y-4">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white border-b border-gray-200 dark:border-gray-700 pb-2">
                        <i data-feather="users" class="w-5 h-5 inline mr-2 text-rh-red dark:text-red-400"></i>
                        Partidas de Tiempo por Tiempo
                    </h3>
                    <div id="partidas-container" class="space-y-4">
                        <!-- Las partidas se insertan aquí con JS -->
                    </div>
                    <button type="button" id="add-partida-btn" class="flex items-center text-sm font-semibold text-rh-red dark:text-red-400 hover:text-rh-red-dark dark:hover:text-red-300 mt-4 transition-colors duration-200">
                        <i data-feather="plus-circle" class="w-5 h-5 mr-2"></i>
                        Añadir otra partida
                    </button>
                </div>

                <!-- Botones de acción -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" onclick="window.history.back()" 
                            class="flex-1 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold py-3 px-6 rounded-xl border-2 border-gray-200 dark:border-gray-600 shadow-md hover:shadow-lg hover:border-rh-red dark:hover:border-red-500 hover:text-rh-red dark:hover:text-red-400 transform hover:-translate-y-1 transition-all duration-300 flex items-center justify-center group">
                        <i data-feather="arrow-left" class="w-5 h-5 mr-2"></i>
                        Cancelar
                    </button>
                    <button type="submit" 
                            class="flex-1 bg-gradient-to-r from-rh-red to-rh-red-dark dark:bg-red-600 dark:hover:bg-red-700 text-white font-semibold py-3 px-6 rounded-xl shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all duration-300 flex items-center justify-center group">
                        <i data-feather="send" class="w-5 h-5 mr-2"></i>
                        Enviar Solicitud
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('partidas-container');
    const addButton = document.getElementById('add-partida-btn');
    
    const partidaTemplateHTML = `
        <div class="partida-item bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-200 dark:border-gray-700 transition-colors duration-200">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                <div class="lg:col-span-4 space-y-2">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-400">No. Ficha Empleado</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i data-feather="search" class="w-5 h-5 text-gray-400"></i>
                        </div>
                        <input type="text" class="employee-lookup w-full pl-10 pr-10 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 ease-in-out shadow-sm" placeholder="Escribir ficha..." required autocomplete="off">
                        <input type="hidden" name="empleado_ficha[]" class="empleado-ficha-hidden">
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center employee-status-icon">
                            <!-- Icons will be injected here by JS -->
                        </div>
                    </div>
                    <!-- Employee Info Card -->
                    <div class="employee-info-card bg-blue-50 dark:bg-gray-700/50 border border-blue-200 dark:border-gray-600 rounded-xl p-4 hidden animate-fade-in">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-lg">
                                <i data-feather="user" class="w-6 h-6 text-white"></i>
                            </div>
                            <div class="ml-4 flex-1">
                                <h4 class="font-bold text-gray-900 dark:text-white employee-nombre">-</h4>
                                <p class="text-sm text-gray-600 dark:text-gray-300 employee-puesto">-</p>
                                <p class="text-xs text-blue-600 dark:text-blue-400 font-medium employee-ficha">Ficha: -</p>
                            </div>
                        </div>
                    </div>
                    <!-- Error Message -->
                    <div class="employee-error-msg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-600 rounded-xl p-3 hidden animate-fade-in">
                        <div class="flex items-center">
                            <i data-feather="alert-triangle" class="w-5 h-5 text-red-500 dark:text-red-400 mr-2"></i>
                            <span class="text-sm text-red-700 dark:text-red-300">Empleado no encontrado</span>
                        </div>
                    </div>
                </div>
                
                <div class="lg:col-span-2">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-400">Orden de Trabajo</label>
                    <input type="text" name="orden_trabajo[]" class="w-full mt-1 px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 transition-all" required>
                </div>
                <div class="lg:col-span-2">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-400">Horas</label>
                    <input type="text" name="estacion[]" class="w-full mt-1 px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 transition-all" required>
                </div>
                <div class="lg:col-span-3">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-400">Comentarios</label>
                    <textarea name="comentarios[]" rows="2" class="w-full mt-1 px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 transition-all resize-none" placeholder="Comentarios adicionales (opcional)"></textarea>
                </div>
                <div class="lg:col-span-1 self-center pt-6">
                    <button type="button" class="remove-partida-btn bg-red-100 dark:bg-red-900/50 text-red-600 dark:text-red-400 hover:bg-red-200 dark:hover:bg-red-900/80 p-3 rounded-xl w-full flex justify-center items-center">
                        <i data-feather="trash-2" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>
        </div>`;

    function addNewPartida() {
        container.insertAdjacentHTML('beforeend', partidaTemplateHTML);
        if (typeof feather !== 'undefined') feather.replace();
    }

    addNewPartida(); // Add the first row on page load
    addButton.addEventListener('click', addNewPartida);

    container.addEventListener('click', function(e) {
        const removeButton = e.target.closest('.remove-partida-btn');
        if (removeButton) {
            if (container.querySelectorAll('.partida-item').length > 1) {
                removeButton.closest('.partida-item').remove();
            } else {
                alert('Debe haber al menos una partida.');
            }
        }
    });

    // Event delegation for employee lookup
    container.addEventListener('input', function(e) {
        if (e.target.classList.contains('employee-lookup')) {
            const input = e.target;
            const partidaItem = input.closest('.partida-item');
            const infoCard = partidaItem.querySelector('.employee-info-card');
            const errorMsg = partidaItem.querySelector('.employee-error-msg');
            const nombreEl = partidaItem.querySelector('.employee-nombre');
            const puestoEl = partidaItem.querySelector('.employee-puesto');
            const fichaEl = partidaItem.querySelector('.employee-ficha');
            const hiddenInput = partidaItem.querySelector('.empleado-ficha-hidden');
            const statusIcon = partidaItem.querySelector('.employee-status-icon');
            const ficha = input.value.trim();

            // Reset states
            infoCard.classList.add('hidden');
            errorMsg.classList.add('hidden');
            statusIcon.innerHTML = '';
            input.classList.remove('border-green-500', 'dark:border-green-400', 'border-red-500', 'dark:border-red-400');
            hiddenInput.value = '';

            if (ficha.length < 1) return;

            clearTimeout(input.debounceTimer);
            input.debounceTimer = setTimeout(() => {
                statusIcon.innerHTML = `<i data-feather="loader" class="w-5 h-5 text-gray-400 animate-spin"></i>`;
                if (typeof feather !== 'undefined') feather.replace();

                fetch(`../../auth/get_employee.php?num_ficha=${ficha}`)
                    .then(response => response.json())
                    .then(data => {
                        statusIcon.innerHTML = '';
                        if (data.error || !data.success) {
                            input.classList.add('border-red-500', 'dark:border-red-400');
                            statusIcon.innerHTML = `<i data-feather="alert-circle" class="w-5 h-5 text-red-500 dark:text-red-400"></i>`;
                            errorMsg.classList.remove('hidden');
                        } else {
                            input.classList.add('border-green-500', 'dark:border-green-400');
                            statusIcon.innerHTML = `<i data-feather="check-circle" class="w-5 h-5 text-green-500 dark:text-green-400"></i>`;
                            hiddenInput.value = ficha;
                            nombreEl.textContent = data.nombre;
                            puestoEl.textContent = data.puesto;
                            fichaEl.textContent = 'Ficha: ' + ficha;
                            infoCard.classList.remove('hidden');
                        }
                        if (typeof feather !== 'undefined') feather.replace();
                    })
                    .catch(() => {
                        statusIcon.innerHTML = `<i data-feather="alert-circle" class="w-5 h-5 text-red-500 dark:text-red-400"></i>`;
                        input.classList.add('border-red-500', 'dark:border-red-400');
                        errorMsg.classList.remove('hidden');
                        if (typeof feather !== 'undefined') feather.replace();
                    });
            }, 500);
        }
    });

    // Validación de archivo de evidencia
    const evidenciaInput = document.getElementById('evidencia');
    if (evidenciaInput) {
        evidenciaInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 
                                    'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                    'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
                const fileSize = (file.size / 1024 / 1024).toFixed(2); // MB
                
                if (!allowedTypes.includes(file.type)) {
                    if (typeof showToast === 'function') {
                        showToast('Tipo de archivo no permitido. Use: PDF, JPG, PNG, DOC, DOCX, XLS, XLSX', 'error', 4000);
                    }
                    this.value = '';
                    return;
                }
                
                if (file.size > 10 * 1024 * 1024) { // 10MB
                    if (typeof showToast === 'function') {
                        showToast('El archivo es muy grande. Tamaño máximo: 10MB', 'error', 4000);
                    }
                    this.value = '';
                    return;
                }
                
                if (typeof showToast === 'function') {
                    showToast(`Evidencia seleccionada: ${file.name} (${fileSize} MB)`, 'success', 3000);
                }
            }
        });
    }

    document.getElementById('tptForm').addEventListener('submit', function(e) {
        const invalidFichas = container.querySelectorAll('.border-red-500');
        if (invalidFichas.length > 0) {
            e.preventDefault();
            if (typeof showToast === 'function') {
                showToast('Por favor, corrija las fichas de empleado no válidas antes de enviar', 'error', 4000);
            }
            return;
        }
        
        if (typeof showToast === 'function') {
            showToast('Enviando solicitud de Tiempo por Tiempo...', 'info', 3000);
        }

        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w.org/2000/svg" fill="none" viewBox="0 0 24 24">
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
