<?php
require_once __DIR__ . '/../../config/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'supervisor') {
    header('Location: ../../index.php');
    exit;
}

// --- INICIO: Lógica de procesamiento del formulario (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $dia_inicio = $_POST['dia_inicio'];
    
    // Arrays para las partidas
    $empleados_partidas = $_POST['empleado_ficha']; // Se usa el input hidden con la ficha validada
    $ordenes_trabajo = $_POST['orden_trabajo'];
    $estaciones = $_POST['estacion'];
    $horas_partidas = $_POST['horas'];

    $pdo = null; 

    try {
        $db = new Database();
        $pdo = $db->connect();
        $pdo->beginTransaction();

        // 1. Manejar la subida del archivo opcional
        $archivo_excel = null;
        if (isset($_FILES['archivo_excel']) && $_FILES['archivo_excel']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/tiempo_extra/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $file_extension = strtolower(pathinfo($_FILES['archivo_excel']['name'], PATHINFO_EXTENSION));
            if (in_array($file_extension, ['xls', 'xlsx'])) {
                $filename = 'te_' . uniqid() . '.' . $file_extension;
                if (move_uploaded_file($_FILES['archivo_excel']['tmp_name'], $upload_dir . $filename)) {
                    $archivo_excel = $filename;
                } else {
                    throw new Exception("Error al mover el archivo subido.");
                }
            } else {
                throw new Exception("Tipo de archivo no válido. Solo se permiten archivos de Excel (.xls, .xlsx).");
            }
        }

        // 2. Obtener el siguiente ID para tiempo_extra manualmente (mínimo 200)
        $stmt_max_te = $pdo->query("SELECT GREATEST(COALESCE(MAX(id), 0) + 1, 200) as next_id FROM tiempo_extra FOR UPDATE");
        $tiempo_extra_id = $stmt_max_te->fetch(PDO::FETCH_ASSOC)['next_id'];

        // 3. Insertar el registro principal en la tabla `tiempo_extra`
        $stmt_main = $pdo->prepare("
            INSERT INTO tiempo_extra (id, dia_inicio, archivo_excel, generado_por, estado_gerencia, fecha_solicitud)
            VALUES (?, ?, ?, ?, 'pendiente', NOW())
        ");
        $stmt_main->execute([$tiempo_extra_id, $dia_inicio, $archivo_excel, $_SESSION['num_ficha']]);

        // 4. Obtener el siguiente ID disponible para partidas manualmente (mínimo 500)
        $stmt_max_id = $pdo->query("SELECT GREATEST(COALESCE(MAX(id), 0) + 1, 500) as next_id FROM tiempo_extra_partidas FOR UPDATE");
        $next_id = $stmt_max_id->fetch(PDO::FETCH_ASSOC)['next_id'];

        // 4. Insertar cada partida en la tabla `tiempo_extra_partidas`
        $stmt_partida = $pdo->prepare("
            INSERT INTO tiempo_extra_partidas (id, tiempo_extra_id, num_ficha, nombre_empleado, orden_trabajo, estacion, horas)
            VALUES (?, ?, ?, (SELECT nombre FROM empleados WHERE num_ficha = ?), ?, ?, ?)
        ");

        for ($i = 0; $i < count($empleados_partidas); $i++) {
            if (!empty($empleados_partidas[$i])) {
                $stmt_partida->execute([
                    $next_id++,
                    $tiempo_extra_id,
                    $empleados_partidas[$i],
                    $empleados_partidas[$i],
                    $ordenes_trabajo[$i],
                    $estaciones[$i],
                    $horas_partidas[$i]
                ]);
            }
        }

        $pdo->commit();
        $success_message = "Solicitud de tiempo extra enviada exitosamente.";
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
$page_title = "Solicitar Tiempo Extra";
$base_url = '../../';

ob_start();
?>
<style>
    /* Estilos adaptados de employee-lookup.php */
    .employee-input {
        width: 100%;
        padding: 0.75rem 3rem 0.75rem 1rem;
        border: 2px solid #E5E7EB;
        border-radius: 0.75rem;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    .employee-input:focus {
        outline: none;
        border-color: #DC2626;
        box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1);
    }
    .employee-input.success { border-color: #10B981; }
    .employee-input.error { border-color: #DC2626; }
    .employee-info-card {
        margin-top: 0.5rem;
        background-color: #F9FAFB;
        border: 1px solid #E5E7EB;
        border-radius: 0.75rem;
        animation: slideInUp 0.3s ease-out;
    }
    @keyframes slideInUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="p-6 space-y-6 animate-fade-in">

    <!-- Mensajes de Alerta -->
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

    <!-- Formulario Principal -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-8">
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data" class="space-y-8" id="tiempoExtraForm">
                <?php echo csrf_field(); ?>

                <!-- Fecha y Archivo -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <div>
                        <label for="dia_inicio" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <i data-feather="calendar" class="w-4 h-4 inline mr-2 text-gray-500"></i>
                            Día de Inicio del Tiempo Extra
                        </label>
                        <input type="date" id="dia_inicio" name="dia_inicio" required
                               class="w-full px-4 py-3 bg-white dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all duration-300 ease-in-out shadow-sm text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label for="archivo_excel" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                            <i data-feather="file" class="w-4 h-4 inline mr-2 text-gray-500"></i>
                            Archivo de Excel (Opcional)
                        </label>
                        <input type="file" id="archivo_excel" name="archivo_excel" accept=".xls,.xlsx"
                               class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-rh-red-light file:text-rh-red-dark hover:file:bg-rh-red-light/80">
                    </div>
                </div>

                <!-- Partidas Dinámicas -->
                <div class="space-y-4">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white border-b pb-2 border-gray-200 dark:border-gray-700">
                        <i data-feather="users" class="w-5 h-5 inline mr-2 text-rh-red"></i>
                        Partidas de Tiempo Extra
                    </h3>
                    <div id="partidas-container" class="space-y-4">
                        <!-- Plantilla de Partida (se clona con JS) -->
                    </div>
                    <button type="button" id="add-partida-btn" class="flex items-center text-sm font-semibold text-rh-red hover:text-rh-red-dark mt-4">
                        <i data-feather="plus-circle" class="w-5 h-5 mr-2"></i>
                        Añadir otra partida
                    </button>
                </div>

                <!-- Botones de acción -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" onclick="window.history.back()" class="flex-1 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold py-3 px-6 rounded-xl border-2 border-gray-200 dark:border-gray-600 shadow-md hover:shadow-lg hover:border-rh-red hover:text-rh-red transform hover:-translate-y-1 transition-all flex items-center justify-center">
                        <i data-feather="arrow-left" class="w-5 h-5 mr-2"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="flex-1 bg-gradient-to-r from-rh-red to-rh-red-dark text-white font-semibold py-3 px-6 rounded-xl shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all flex items-center justify-center">
                        <i data-feather="send" class="w-5 h-5 mr-2"></i>
                        <span>Enviar Solicitud</span>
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
    
    // Plantilla HTML para una nueva partida
    const partidaTemplateHTML = `
        <div class="partida-item grid grid-cols-1 lg:grid-cols-10 gap-4 items-start bg-gray-50 dark:bg-gray-700 p-4 rounded-lg border border-gray-200 dark:border-gray-600">
            <div class="lg:col-span-3">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">No. Ficha Empleado</label>
                <div class="relative">
                    <input type="text" class="employee-input employee-lookup" placeholder="Escribir ficha..." required autocomplete="off">
                    <input type="hidden" name="empleado_ficha[]" class="empleado-ficha-hidden">
                    <div class="absolute right-3 top-1/2 transform -translate-y-1/2 employee-status-icon"></div>
                </div>
                <div class="employee-info-card hidden mt-2">
                    <div class="flex items-center p-2">
                        <div class="ml-2 flex-1">
                            <h4 class="font-bold text-sm text-gray-900 employee-nombre">-</h4>
                            <p class="text-xs text-gray-600 employee-puesto">-</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="lg:col-span-2">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Orden de Trabajo</label>
                <input type="text" name="orden_trabajo[]" class="w-full mt-1 p-2 bg-white dark:bg-gray-600 border-2 border-gray-200 dark:border-gray-500 rounded-lg text-gray-900 dark:text-white" required>
            </div>
            <div class="lg:col-span-2">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Estación</label>
                <input type="text" name="estacion[]" class="w-full mt-1 p-2 bg-white dark:bg-gray-600 border-2 border-gray-200 dark:border-gray-500 rounded-lg text-gray-900 dark:text-white" required>
            </div>
            <div class="lg:col-span-2">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Horas</label>
                <input type="number" name="horas[]" class="w-full mt-1 p-2 bg-white dark:bg-gray-600 border-2 border-gray-200 dark:border-gray-500 rounded-lg text-gray-900 dark:text-white" min="0.5" step="0.5" required>
            </div>
            <div class="lg:col-span-1 self-center">
                <button type="button" class="remove-partida-btn bg-red-100 text-red-600 hover:bg-red-200 p-2 rounded-lg w-full flex justify-center items-center">
                    <i data-feather="trash-2" class="w-5 h-5"></i>
                </button>
            </div>
        </div>`;

    function addNewPartida() {
        container.insertAdjacentHTML('beforeend', partidaTemplateHTML);
        feather.replace();
    }

    // Añadir la primera partida al cargar la página
    addNewPartida();

    addButton.addEventListener('click', addNewPartida);

    container.addEventListener('click', function(e) {
        const removeButton = e.target.closest('.remove-partida-btn');
        if (removeButton) {
            if (container.querySelectorAll('.partida-item').length > 1) {
                removeButton.closest('.partida-item').remove();
            } else {
                if (typeof showToast === 'function') {
                showToast('Debe haber al menos una partida', 'warning', 3000);
            }
            }
        }
    });

    // Delegación de eventos para la búsqueda de empleados
    container.addEventListener('input', function(e) {
        if (e.target.classList.contains('employee-lookup')) {
            const input = e.target;
            const partidaItem = input.closest('.partida-item');
            const infoCard = partidaItem.querySelector('.employee-info-card');
            const nombreEl = partidaItem.querySelector('.employee-nombre');
            const puestoEl = partidaItem.querySelector('.employee-puesto');
            const hiddenInput = partidaItem.querySelector('.empleado-ficha-hidden');
            const statusIcon = partidaItem.querySelector('.employee-status-icon');
            const ficha = input.value.trim();

            // Resetear estados
            infoCard.classList.add('hidden');
            statusIcon.innerHTML = '';
            input.classList.remove('success', 'error');
            hiddenInput.value = '';

            if (ficha.length < 1) return;

            clearTimeout(input.debounceTimer);
            input.debounceTimer = setTimeout(() => {
                statusIcon.innerHTML = `<i data-feather="loader" class="w-5 h-5 text-gray-400 animate-spin"></i>`;
                feather.replace();

                // CAMBIO: Ruta corregida para apuntar a la ubicación correcta del API
                fetch(`../../auth/get_employee.php?num_ficha=${ficha}`)
                    .then(response => response.json())
                    .then(data => {
                        statusIcon.innerHTML = '';
                        if (data.error || !data.success) { // Manejar ambos tipos de error
                            input.classList.add('error');
                            statusIcon.innerHTML = `<i data-feather="alert-circle" class="w-5 h-5 text-red-500"></i>`;
                            infoCard.classList.add('hidden');
                        } else {
                            input.classList.add('success');
                            statusIcon.innerHTML = `<i data-feather="check-circle" class="w-5 h-5 text-green-500"></i>`;
                            hiddenInput.value = ficha;
                            nombreEl.textContent = data.nombre;
                            puestoEl.textContent = data.puesto;
                            infoCard.classList.remove('hidden');
                        }
                        feather.replace();
                    })
                    .catch(() => {
                        statusIcon.innerHTML = `<i data-feather="alert-circle" class="w-5 h-5 text-red-500"></i>`;
                        input.classList.add('error');
                        feather.replace();
                    });
            }, 500);
        }
    });

    // Validación de archivo Excel
    const archivoExcelInput = document.getElementById('archivo_excel');
    if (archivoExcelInput) {
        archivoExcelInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const allowedTypes = ['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
                const fileSize = (file.size / 1024 / 1024).toFixed(2); // MB
                
                if (!allowedTypes.includes(file.type)) {
                    if (typeof showToast === 'function') {
                        showToast('Tipo de archivo no válido. Solo se permiten archivos de Excel (.xls, .xlsx)', 'error', 4000);
                    }
                    this.value = '';
                    return;
                }
                
                if (file.size > 5 * 1024 * 1024) { // 5MB
                    if (typeof showToast === 'function') {
                        showToast('El archivo es muy grande. Tamaño máximo: 5MB', 'error', 4000);
                    }
                    this.value = '';
                    return;
                }
                
                if (typeof showToast === 'function') {
                    showToast(`Archivo Excel seleccionado: ${file.name} (${fileSize} MB)`, 'success', 3000);
                }
            }
        });
    }

    document.getElementById('tiempoExtraForm').addEventListener('submit', function(e) {
        // Validación final para asegurar que todas las fichas son válidas
        const invalidFichas = container.querySelectorAll('.employee-lookup.error');
        if (invalidFichas.length > 0) {
            e.preventDefault();
            if (typeof showToast === 'function') {
                showToast('Por favor, corrija las fichas de empleado no válidas antes de enviar', 'error', 4000);
            }
            return;
        }
        
        if (typeof showToast === 'function') {
            showToast('Enviando solicitud de tiempo extra...', 'info', 3000);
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
