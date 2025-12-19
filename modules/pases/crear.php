<?php
require_once __DIR__ . '/../../config/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'supervisor') {
    header('Location: ../../index.php');
    exit;
}

// --- INICIO: Lógica de procesamiento del formulario (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $tipo_pase = $_POST['tipo_pase'];
    // El valor de 'es_propio' viene de un input hidden, que se actualiza con JS.
    // No es necesario un checkbox aquí.
    $es_propio = $_POST['es_propio']; 
    $num_ficha = ($es_propio == '1') ? $_SESSION['num_ficha'] : $_POST['num_ficha'];
    $motivo = trim($_POST['motivo']);
    
    try {
        $db = new Database();
        $pdo = $db->connect();
        
        // Obtener datos del empleado
        $stmt = $pdo->prepare("SELECT nombre, puesto FROM empleados WHERE num_ficha = ?");
        $stmt->execute([$num_ficha]);
        $empleado = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$empleado) {
            // --- CAMBIO: Redirección en caso de error ---
            header('Location: ' . $_SERVER['PHP_SELF'] . '?status=error&message=' . urlencode('Empleado no encontrado.'));
            exit;
        }

        $fecha_salida_programada = null;
        $hora_salida_programada = null;
        $fecha_entrada_programada = null;
        $hora_entrada_programada = null;
        
        if ($tipo_pase === 'salida' || $tipo_pase === 'entrada_salida') {
            $fecha_salida_programada = $_POST['fecha_salida'];
            $hora_salida_programada = $_POST['hora_salida'];
        }
        
        if ($tipo_pase === 'entrada' || $tipo_pase === 'entrada_salida') {
            $fecha_entrada_programada = $_POST['fecha_entrada'];
            $hora_entrada_programada = $_POST['hora_entrada'];
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO pases (num_ficha, nombre_empleado, puesto, tipo_pase, es_propio, 
                               fecha_salida_programada, hora_salida_programada, 
                               fecha_entrada_programada, hora_entrada_programada, 
                               motivo, generado_por, estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')
        ");
        
        $stmt->execute([
            $num_ficha, $empleado['nombre'], $empleado['puesto'], $tipo_pase, $es_propio,
            $fecha_salida_programada, $hora_salida_programada,
            $fecha_entrada_programada, $hora_entrada_programada,
            $motivo, $_SESSION['num_ficha']
        ]);
        
        // --- CAMBIO: Redirección en caso de éxito ---
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=success');
        exit;

    } catch (Exception $e) {
        // --- CAMBIO: Redirección en caso de excepción ---
        $errorMessage = "Error al crear el pase: " . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=error&message=' . urlencode($errorMessage));
        exit;
    }
}
// --- FIN: Lógica de procesamiento del formulario (POST) ---


// --- INICIO: Lógica para mostrar la página (GET) ---

// --- CAMBIO: Comprobar el estado desde la URL para mostrar alertas ---
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'success') {
        $success = "Pase creado exitosamente.";
    } elseif ($_GET['status'] === 'error' && isset($_GET['message'])) {
        $error = htmlspecialchars(urldecode($_GET['message']));
    }
}


// Obtener empleados para el combo
try {
    $db = new Database();
    $pdo = $db->connect();
    $stmt = $pdo->prepare("SELECT num_ficha, nombre, puesto FROM empleados ORDER BY nombre");
    $stmt->execute();
    $empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $empleados = [];
    // Es buena idea manejar este error también
    $error = "No se pudieron cargar los empleados. " . $e->getMessage();
}

// Variables para el layout
$page_title = "Crear Pase";
$page_subtitle = "Generar pases de entrada y salida para empleados";
$breadcrumb = [
    ['text' => 'Dashboard', 'url' => '../../dashboard.php'],
    ['text' => 'Pases', 'url' => '#'],
    ['text' => 'Crear Pase']
];
$base_url = '/web/RH/';

// Capturar el contenido
ob_start();
?>

<div class="p-6 space-y-6 animate-fade-in">

    <!-- Alert Messages -->
    <?php if (isset($error)): ?>
        <div class="bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 rounded-xl p-6 shadow-lg animate-fade-in">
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
        <div class="bg-green-50 dark:bg-green-900/20 border-l-4 border-green-500 rounded-xl p-6 shadow-lg animate-fade-in">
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
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden card-hover">
        <div class="p-8">
            <!-- El action ahora apunta a sí mismo de forma segura -->
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="space-y-8" id="paseForm">
                <?php echo csrf_field(); ?>
                <!-- Tipo de Pase -->
                <div class="space-y-4">
                    <label class="block text-lg font-bold text-gray-900 dark:text-white mb-4">
                        <i data-feather="clipboard" class="w-5 h-5 inline mr-2 text-rh-red"></i>
                        Tipo de Pase
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <label class="relative">
                            <input type="radio" name="tipo_pase" value="entrada" required onchange="toggleFields()" 
                                   class="sr-only peer">
                            <div class="bg-gradient-to-br from-green-50 to-green-100 border-2 border-green-200 rounded-xl p-6 cursor-pointer transition-all duration-300 peer-checked:border-green-500 peer-checked:bg-gradient-to-br peer-checked:from-green-500 peer-checked:to-green-600 peer-checked:text-white hover:shadow-lg transform hover:-translate-y-1">
                                <div class="text-center">
                                    <i data-feather="log-in" class="w-8 h-8 mx-auto mb-2"></i>
                                    <div class="font-semibold">Entrada</div>
                                    <div class="text-sm opacity-75">Solo ingreso</div>
                                </div>
                            </div>
                        </label>
                        
                        <label class="relative">
                            <input type="radio" name="tipo_pase" value="salida" required onchange="toggleFields()" 
                                   class="sr-only peer">
                            <div class="bg-gradient-to-br from-red-50 to-red-100 border-2 border-red-200 rounded-xl p-6 cursor-pointer transition-all duration-300 peer-checked:border-red-500 peer-checked:bg-gradient-to-br peer-checked:from-red-500 peer-checked:to-red-600 peer-checked:text-white hover:shadow-lg transform hover:-translate-y-1">
                                <div class="text-center">
                                    <i data-feather="log-out" class="w-8 h-8 mx-auto mb-2"></i>
                                    <div class="font-semibold">Salida</div>
                                    <div class="text-sm opacity-75">Solo egreso</div>
                                </div>
                            </div>
                        </label>
                        
                        <label class="relative">
                            <input type="radio" name="tipo_pase" value="entrada_salida" required onchange="toggleFields()" 
                                   class="sr-only peer">
                            <div class="bg-gradient-to-br from-blue-50 to-blue-100 border-2 border-blue-200 rounded-xl p-6 cursor-pointer transition-all duration-300 peer-checked:border-blue-500 peer-checked:bg-gradient-to-br peer-checked:from-blue-500 peer-checked:to-blue-600 peer-checked:text-white hover:shadow-lg transform hover:-translate-y-1">
                                <div class="text-center">
                                    <i data-feather="refresh-cw" class="w-8 h-8 mx-auto mb-2"></i>
                                    <div class="font-semibold">Entrada y Salida</div>
                                    <div class="text-sm opacity-75">Ambos</div>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Para quién es el pase -->
                <div class="space-y-4">
                    <label class="block text-lg font-bold text-gray-900 dark:text-white mb-4">
                        <i data-feather="user" class="w-5 h-5 inline mr-2 text-rh-red"></i>
                        ¿Para quién es el pase?
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="relative">
                            <input type="radio" name="pase_para" value="propio" checked onchange="toggleEmployee()" 
                                   class="sr-only peer">
                            <div class="bg-gradient-to-br from-purple-50 to-purple-100 border-2 border-purple-200 rounded-xl p-6 cursor-pointer transition-all duration-300 peer-checked:border-purple-500 peer-checked:bg-gradient-to-br peer-checked:from-purple-500 peer-checked:to-purple-600 peer-checked:text-white hover:shadow-lg">
                                <div class="flex items-center">
                                    <i data-feather="user-check" class="w-6 h-6 mr-3"></i>
                                    <div>
                                        <div class="font-semibold">Pase Propio</div>
                                        <div class="text-sm opacity-75">Para mí mismo</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                        
                        <label class="relative">
                            <input type="radio" name="pase_para" value="otro" onchange="toggleEmployee()" 
                                   class="sr-only peer">
                            <div class="bg-gradient-to-br from-orange-50 to-orange-100 border-2 border-orange-200 rounded-xl p-6 cursor-pointer transition-all duration-300 peer-checked:border-orange-500 peer-checked:bg-gradient-to-br peer-checked:from-orange-500 peer-checked:to-orange-600 peer-checked:text-white hover:shadow-lg">
                                <div class="flex items-center">
                                    <i data-feather="users" class="w-6 h-6 mr-3"></i>
                                    <div>
                                        <div class="font-semibold">Otro Empleado</div>
                                        <div class="text-sm opacity-75">Para alguien más</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Selección de empleado -->
                <div id="empleado_section" style="display: none;" class="transform transition-all duration-500 ease-in-out">
                    <?php 
                    require_once '../../includes/employee-lookup.php';
                    renderEmployeeLookup('num_ficha', 'Seleccionar Empleado', true, 'Ej: 001, 123, A001...', '../../');
                    ?>
                </div>

                <!-- Campos de fecha y hora -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Datos de Salida -->
                    <div id="salida_fields" style="display: none;" class="transform transition-all duration-500 ease-in-out">
                        <div class="bg-red-50 dark:bg-red-900/20 rounded-xl p-6 border border-red-200 dark:border-red-800">
                            <h3 class="text-lg font-bold text-red-800 dark:text-red-300 mb-4 flex items-center">
                                <i data-feather="log-out" class="w-5 h-5 mr-2"></i>
                                Datos de Salida
                            </h3>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-semibold text-red-700 dark:text-red-400 mb-2">Fecha de Salida</label>
                                    <input type="date" name="fecha_salida" class="w-full px-4 py-3 border-2 border-red-300 dark:border-red-600 rounded-xl focus:outline-none focus:border-red-500 focus:ring-4 focus:ring-red-200 transition-all duration-300 ease-in-out bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-red-700 dark:text-red-400 mb-2">Hora de Salida</label>
                                    <input type="time" name="hora_salida" class="w-full px-4 py-3 border-2 border-red-300 dark:border-red-600 rounded-xl focus:outline-none focus:border-red-500 focus:ring-4 focus:ring-red-200 transition-all duration-300 ease-in-out bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Datos de Entrada -->
                    <div id="entrada_fields" style="display: none;" class="transform transition-all duration-500 ease-in-out">
                        <div class="bg-green-50 dark:bg-green-900/20 rounded-xl p-6 border border-green-200 dark:border-green-800">
                            <h3 class="text-lg font-bold text-green-800 dark:text-green-300 mb-4 flex items-center">
                                <i data-feather="log-in" class="w-5 h-5 mr-2"></i>
                                Datos de Entrada
                            </h3>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-semibold text-green-700 dark:text-green-400 mb-2">Fecha de Entrada</label>
                                    <input type="date" name="fecha_entrada" class="w-full px-4 py-3 border-2 border-green-300 dark:border-green-600 rounded-xl focus:outline-none focus:border-green-500 focus:ring-4 focus:ring-green-200 transition-all duration-300 ease-in-out bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-green-700 dark:text-green-400 mb-2">Hora de Entrada</label>
                                    <input type="time" name="hora_entrada" class="w-full px-4 py-3 border-2 border-green-300 dark:border-green-600 rounded-xl focus:outline-none focus:border-green-500 focus:ring-4 focus:ring-green-200 transition-all duration-300 ease-in-out bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Motivo -->
                <div class="space-y-4">
                    <label class="block text-lg font-bold text-gray-900 dark:text-white mb-4">
                        <i data-feather="message-square" class="w-5 h-5 inline mr-2 text-rh-red"></i>
                        Motivo del Pase
                    </label>
                    <textarea name="motivo" required rows="4" 
                              class="w-full px-4 py-3 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all duration-300 ease-in-out resize-none shadow-sm bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                              placeholder="Describe el motivo por el cual se requiere este pase..."></textarea>
                </div>

                <input type="hidden" name="es_propio" id="es_propio" value="1">

                <!-- Información del proceso -->
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-6">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <i data-feather="info" class="w-6 h-6 text-blue-600"></i>
                        </div>
                        <div class="ml-3">
                            <h4 class="text-sm font-bold text-blue-900 mb-2">Proceso del Pase</h4>
                            <p class="text-sm text-blue-700">
                                Una vez creado, el pase estará disponible para el personal de seguridad. 
                                Ellos registrarán las horas reales de entrada y/o salida según corresponda.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Botones de acción -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-gray-200 dark:border-gray-600">
                    <button type="button" onclick="window.history.back()" 
                            class="flex-1 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold py-4 px-6 rounded-xl border-2 border-gray-200 dark:border-gray-600 shadow-md hover:shadow-xl hover:border-gray-400 dark:hover:border-gray-500 hover:text-gray-800 dark:hover:text-white transform hover:-translate-y-1 transition-all duration-300 ease-in-out flex items-center justify-center group">
                        <i data-feather="arrow-left" class="w-5 h-5 mr-2 group-hover:animate-bounce"></i>
                        Cancelar
                    </button>
                    <button type="submit" 
                            class="flex-1 bg-gradient-to-r from-rh-red via-red-600 to-rh-red-dark text-white font-bold py-4 px-6 rounded-xl shadow-lg hover:shadow-2xl transform hover:-translate-y-1 hover:scale-105 transition-all duration-300 ease-in-out flex items-center justify-center group relative overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-700"></div>
                        <i data-feather="send" class="w-5 h-5 mr-2 group-hover:animate-pulse relative z-10"></i>
                        <span class="relative z-10">Crear Pase</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    feather.replace();
    
    function toggleFields() {
        const tipoPase = document.querySelector('input[name="tipo_pase"]:checked')?.value;
        const salidaFields = document.getElementById('salida_fields');
        const entradaFields = document.getElementById('entrada_fields');
        const fechaSalida = salidaFields.querySelector('input[name="fecha_salida"]');
        const horaSalida = salidaFields.querySelector('input[name="hora_salida"]');
        const fechaEntrada = entradaFields.querySelector('input[name="fecha_entrada"]');
        const horaEntrada = entradaFields.querySelector('input[name="hora_entrada"]');

        // Ocultar y deshabilitar todos los campos primero
        salidaFields.style.display = 'none';
        fechaSalida.required = false;
        horaSalida.required = false;
        
        entradaFields.style.display = 'none';
        fechaEntrada.required = false;
        horaEntrada.required = false;
        
        // Mostrar y requerir campos relevantes con animación
        if (tipoPase === 'salida' || tipoPase === 'entrada_salida') {
            salidaFields.style.display = 'block';
            fechaSalida.required = true;
            horaSalida.required = true;
            salidaFields.classList.add('animate-fade-in');
        }
        
        if (tipoPase === 'entrada' || tipoPase === 'entrada_salida') {
            entradaFields.style.display = 'block';
            fechaEntrada.required = true;
            horaEntrada.required = true;
            entradaFields.classList.add('animate-fade-in');
        }
    }

    function toggleEmployee() {
        const esPropio = document.querySelector('input[name="pase_para"]:checked')?.value === 'propio';
        const empleadoSection = document.getElementById('empleado_section');
        const esPropioInput = document.getElementById('es_propio');
        const numFichaInput = empleadoSection.querySelector('input[name="num_ficha"]');
        
        if (esPropio) {
            empleadoSection.style.display = 'none';
            esPropioInput.value = '1';
            if(numFichaInput) numFichaInput.required = false; // No requerir si está oculto
        } else {
            empleadoSection.style.display = 'block';
            esPropioInput.value = '0';
            if(numFichaInput) numFichaInput.required = true; // Requerir si está visible
            empleadoSection.classList.add('animate-fade-in');
        }
    }

    // Add loading state to form
    document.getElementById('paseForm').addEventListener('submit', function(e) {
        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>Creando...`;
    });

    // --- NOVEDAD: Se llama a las funciones al cargar la página ---
    // Esto asegura que el estado del formulario sea correcto si el navegador
    // recuerda las selecciones de los radio buttons al recargar.
    document.addEventListener('DOMContentLoaded', function() {
        toggleFields();
        toggleEmployee();
    });

</script>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>
