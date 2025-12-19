<?php
require_once __DIR__ . '/../../config/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'rh') {
    header('Location: ../../index.php');
    exit;
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// --- INICIO: Lógica de procesamiento de acciones (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    csrf_validate();
    $action = $_POST['action'];
    
    try {
        $db = new Database();
        $pdo = $db->connect();
        
        if ($action === 'add_employee') {
            $num_ficha = trim($_POST['num_ficha']);
            $nombre = trim($_POST['nombre']);
            $puesto = trim($_POST['puesto']);
            
            $stmt = $pdo->prepare("INSERT INTO empleados (num_ficha, nombre, puesto) VALUES (?, ?, ?)");
            $stmt->execute([$num_ficha, $nombre, $puesto]);
            $success_message = "Empleado agregado exitosamente.";
            
        } elseif ($action === 'update_user_role') {
            $user_id = $_POST['user_id'];
            $new_role = $_POST['new_role'];
            
            $stmt = $pdo->prepare("UPDATE usuarios SET tipo_usuario = ? WHERE id = ?");
            $stmt->execute([$new_role, $user_id]);
            $success_message = "Rol de usuario actualizado exitosamente.";
            
        } elseif ($action === 'toggle_user_status') {
            $user_id = $_POST['user_id'];
            $new_status = $_POST['new_status'];
            
            $stmt = $pdo->prepare("UPDATE usuarios SET activo = ? WHERE id = ?");
            $stmt->execute([$new_status, $user_id]);
            $success_message = "Estado de usuario actualizado exitosamente.";
        }

        // Redirigir para evitar reenvío del formulario
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=success&message=' . urlencode($success_message));
        exit;

    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=error&message=' . urlencode($error_message));
        exit;
    }
}
// --- FIN: Lógica de procesamiento de acciones (POST) ---


// --- INICIO: Lógica para obtener datos con búsqueda y paginación ---
try {
    $db = new Database();
    $pdo = $db->connect();
    
    // Contar total de registros para la paginación
    $count_sql = "SELECT COUNT(e.num_ficha) FROM empleados e";
    $count_params = [];
    if (!empty($search)) {
        $count_sql .= " WHERE e.nombre LIKE :search OR e.num_ficha LIKE :search";
        $count_params[':search'] = "%$search%";
    }
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($count_params);
    $total_records = $count_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);

    // Obtener registros para la página actual
    $sql = "
        SELECT e.*, u.id as user_id, u.username, u.tipo_usuario, u.email, u.activo
        FROM empleados e
        LEFT JOIN usuarios u ON e.num_ficha = u.num_ficha
    ";
    if (!empty($search)) {
        $sql .= " WHERE e.nombre LIKE :search OR e.num_ficha LIKE :search";
    }
    $sql .= " ORDER BY e.nombre LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql);

    // Enlazar parámetros de búsqueda si existen
    if (!empty($search)) {
        $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
    }
    
    // Se enlazan los parámetros de paginación explícitamente como enteros
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();
    $empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $empleados = [];
    $error = "Error al cargar datos: " . $e->getMessage();
}
// --- FIN: Lógica para obtener datos ---


// Variables para el layout
$page_title = "Gestión de Empleados";
$base_url = '/web/RH/';

ob_start();
?>

<div class="p-6 space-y-6 animate-fade-in">

    <!-- Mensajes de Alerta -->
    <?php if (isset($_GET['status']) && isset($_GET['message'])): ?>
        <?php if ($_GET['status'] === 'success'): ?>
            <div class="bg-green-50 dark:bg-green-900/20 border-l-4 border-green-500 rounded-xl p-6 shadow-lg">
                <p class="text-sm text-green-700 dark:text-green-300"><?php echo htmlspecialchars(urldecode($_GET['message'])); ?></p>
            </div>
        <?php elseif ($_GET['status'] === 'error'): ?>
            <div class="bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 rounded-xl p-6 shadow-lg">
                <p class="text-sm text-red-700 dark:text-red-300"><?php echo htmlspecialchars(urldecode($_GET['message'])); ?></p>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Cabecera y Controles -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex flex-col md:flex-row justify-between items-center gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Directorio de Empleados</h2>
                <p class="text-gray-500 dark:text-gray-400">Gestiona empleados y sus roles en el sistema.</p>
            </div>
            <div class="flex items-center gap-4 w-full md:w-auto">
                <form method="GET" class="flex-grow">
                    <div class="relative">
                        <input type="text" name="search" placeholder="Buscar por nombre o ficha..." value="<?php echo htmlspecialchars($search); ?>" class="w-full pl-10 pr-4 py-2 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red">
                        <i data-feather="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 dark:text-gray-500"></i>
                    </div>
                </form>
                <button onclick="mostrarModal('modalEmpleado')" class="bg-rh-red hover:bg-rh-red-dark text-white font-bold py-2 px-4 rounded-xl flex-shrink-0 flex items-center gap-2">
                    <i data-feather="plus" class="w-5 h-5"></i>
                    <span>Agregar</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Lista de empleados -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Empleado</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Usuario del Sistema</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rol Asignado</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Estado</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-600">
                    <?php if (empty($empleados)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-12 text-gray-500 dark:text-gray-400">
                                <i data-feather="inbox" class="w-12 h-12 mx-auto mb-2"></i>
                                No se encontraron empleados.
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($empleados as $empleado): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($empleado['nombre']); ?></div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Ficha: <?php echo htmlspecialchars($empleado['num_ficha']); ?></div>
                                <div class="text-sm text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($empleado['puesto']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($empleado['username']): ?>
                                    <div class="text-sm text-gray-900 dark:text-white"><?php echo htmlspecialchars($empleado['username']); ?></div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($empleado['email']); ?></div>
                                <?php else: ?>
                                    <span class="text-sm text-gray-400 dark:text-gray-500">Sin cuenta de usuario</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($empleado['user_id']): ?>
                                    <form method="POST">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="update_user_role">
                                        <input type="hidden" name="user_id" value="<?php echo $empleado['user_id']; ?>">
                                        <select name="new_role" onchange="this.form.submit()" class="text-sm bg-white dark:bg-gray-700 text-gray-900 dark:text-white border border-gray-300 dark:border-gray-600 rounded-lg px-2 py-1 w-full max-w-xs focus:outline-none focus:ring-2 focus:ring-rh-red">
                                            <?php $roles = ['admin', 'empleado', 'supervisor', 'revisor', 'rh', 'lean', 'seguridad']; ?>
                                            <?php foreach($roles as $role): ?>
                                                <option value="<?php echo $role; ?>" <?php echo $empleado['tipo_usuario'] === $role ? 'selected' : ''; ?>><?php echo ucfirst($role); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <?php if ($empleado['user_id']): ?>
                                    <form method="POST">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="toggle_user_status">
                                        <input type="hidden" name="user_id" value="<?php echo $empleado['user_id']; ?>">
                                        <input type="hidden" name="new_status" value="<?php echo $empleado['activo'] ? '0' : '1'; ?>">
                                        <button type="submit" class="text-xs font-bold px-3 py-1 rounded-full <?php echo $empleado['activo'] ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 hover:bg-green-200 dark:hover:bg-green-900/50' : 'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300 hover:bg-red-200 dark:hover:bg-red-900/50'; ?>">
                                            <?php echo $empleado['activo'] ? 'Activo' : 'Inactivo'; ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Paginación -->
        <?php if ($total_pages > 1): ?>
        <div class="p-4 border-t dark:border-gray-600 flex justify-between items-center">
            <span class="text-sm text-gray-600 dark:text-gray-300">Página <?php echo $page; ?> de <?php echo $total_pages; ?></span>
            <div class="flex gap-2">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-sm">Anterior</a>
                <?php endif; ?>
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-sm">Siguiente</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal para agregar empleado -->
<div id="modalEmpleado" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-8 w-full max-w-md">
        <h3 class="text-xl font-bold mb-6 text-gray-800 dark:text-white">Agregar Nuevo Empleado</h3>
        <form method="POST" class="space-y-4">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="add_employee">
            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Número de Ficha</label>
                <input type="text" name="num_ficha" required class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Nombre Completo</label>
                <input type="text" name="nombre" required class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Puesto</label>
                <input type="text" name="puesto" required class="w-full px-4 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red">
            </div>
            <div class="flex justify-end space-x-4 pt-4">
                <button type="button" onclick="cerrarModal('modalEmpleado')" class="bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-semibold py-2 px-6 rounded-xl border-2 border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600">Cancelar</button>
                <button type="submit" class="bg-rh-red hover:bg-rh-red-dark text-white font-semibold py-2 px-6 rounded-xl">Agregar</button>
            </div>
        </form>
    </div>
</div>

<script>
    function mostrarModal(modalId) {
        document.getElementById(modalId).classList.remove('hidden');
        // Toast informativo
        if (typeof showToast === 'function') {
            showToast('Completar formulario para agregar empleado', 'info', 3000);
        }
    }
    function cerrarModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }
    
    // Agregar toast para formulario de búsqueda
    const searchForm = document.querySelector('form[method="GET"]');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const searchInput = this.querySelector('input[name="search"]');
            if (searchInput && searchInput.value.trim()) {
                if (typeof showToast === 'function') {
                    showToast(`Buscando empleados: "${searchInput.value.trim()}"`, 'info', 2000);
                }
            }
        });
    }
    
    // Agregar toasts para botones de estado
    document.querySelectorAll('form button[type="submit"]').forEach(button => {
        const parentForm = button.closest('form');
        if (parentForm) {
            parentForm.addEventListener('submit', function(e) {
                const action = this.querySelector('input[name="action"]');
                if (action) {
                    let message = '';
                    switch(action.value) {
                        case 'add_employee':
                            message = 'Creando nuevo empleado...';
                            break;
                        case 'update_user_role':
                            message = 'Actualizando rol de usuario...';
                            break;
                        case 'toggle_user_status':
                            message = 'Cambiando estado de usuario...';
                            break;
                    }
                    
                    if (message && typeof showToast === 'function') {
                        showToast(message, 'info', 2000);
                    }
                }
            });
        }
    });
</script>

<?php
$content = ob_get_clean();
include '../../includes/layout.php';
?>
