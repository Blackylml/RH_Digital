<?php
if (!isset($_SESSION['user_id'])) {
    // Ruta dinámica para logout
    $currentDir = dirname($_SERVER['SCRIPT_NAME']);
    $levelsUp = substr_count(str_replace('/RH/', '', $currentDir), '/');
    $basePath = str_repeat('../', $levelsUp);
    header('Location: ' . $basePath . 'index.php');
    exit;
}

// Incluir configuración de rutas
require_once dirname(__DIR__) . '/config/paths.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - Sistema RH' : 'Sistema RH'; ?></title>
    
    <!-- CSS y JS locales -->
    <link rel="stylesheet" href="<?php echo getRHBaseUrl(); ?>assets/css/fonts.css">
    <link rel="stylesheet" href="<?php echo getRHBaseUrl(); ?>assets/css/tailwind.css">
    <script src="<?php echo getRHBaseUrl(); ?>assets/js/feather.min.js"></script>
    
    
    <!-- CSS personalizado inline para máxima compatibilidad -->
    <style>
        /* Animaciones simples */
        .fade-in { animation: fadeIn 0.3s ease-in; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        
        .slide-in { animation: slideIn 0.3s ease-out; }
        @keyframes slideIn { from { transform: translateX(-100%); } to { transform: translateX(0); } }
        
        /* Sidebar responsive */
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
        }
        
        /* Hover effects */
        .nav-link:hover { background-color: rgba(220, 38, 38, 0.1); color: #DC2626; }
        .nav-link.active { background-color: #DC2626; color: white; }
    </style>
</head>
<body class="bg-gray-50 font-sans">
    <!-- Mobile menu overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden md:hidden"></div>
    
    <!-- Sidebar -->
    <aside id="sidebar" class="sidebar fixed left-0 top-0 z-50 h-full w-64 bg-white shadow-lg transform transition-transform duration-300 ease-in-out">
        <!-- Header -->
        <div class="flex items-center justify-between p-4 border-b">
            <div class="flex items-center space-x-3">
                <div class="bg-rh-red text-white rounded-lg p-2">
                    <i data-feather="briefcase" class="w-6 h-6"></i>
                </div>
                <span class="text-xl font-bold text-gray-800">Sistema RH</span>
            </div>
            <button id="sidebar-close" class="md:hidden text-gray-500 hover:text-gray-700">
                <i data-feather="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <!-- User info -->
        <div class="p-4 border-b bg-gray-50">
            <div class="flex items-center space-x-3">
                <div class="bg-rh-red text-white rounded-full w-10 h-10 flex items-center justify-center">
                    <i data-feather="user" class="w-5 h-5"></i>
                </div>
                <div>
                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></p>
                    <p class="text-sm text-gray-600"><?php echo ucfirst($_SESSION['tipo_usuario']); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Navigation -->
        <nav class="flex-1 p-4 space-y-2 overflow-y-auto">
            <!-- Dashboard -->
            <a href="<?php echo rhPath('dashboard.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg transition-colors">
                <i data-feather="home" class="w-5 h-5 mr-3"></i>
                <span>Dashboard</span>
            </a>
            
            <!-- Mis Solicitudes -->
            <a href="<?php echo rhPath('modules/mis_solicitudes.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg transition-colors">
                <i data-feather="file-text" class="w-5 h-5 mr-3"></i>
                <span>Mis Solicitudes</span>
            </a>
            
            <?php if (in_array($_SESSION['tipo_usuario'], ['empleado', 'supervisor'])): ?>
            <!-- Generar Solicitudes -->
            <div class="pt-4">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Generar Solicitud</h3>
                <div class="space-y-1">
                    <a href="<?php echo rhPath('modules/pases/crear.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="key" class="w-4 h-4 mr-3"></i><span>Pases</span>
                    </a>
                    <a href="<?php echo rhPath('modules/vacaciones/crear.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="calendar" class="w-4 h-4 mr-3"></i><span>Vacaciones</span>
                    </a>
                    <a href="<?php echo rhPath('modules/turnos/crear.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="rotate-cw" class="w-4 h-4 mr-3"></i><span>Cambios de Turno</span>
                    </a>
                    <?php if ($_SESSION['tipo_usuario'] === 'supervisor'): ?>
                    <a href="<?php echo rhPath('modules/bajas/crear.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="user-minus" class="w-4 h-4 mr-3"></i><span>Bajas</span>
                    </a>
                    <a href="<?php echo rhPath('modules/altas/crear.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="user-plus" class="w-4 h-4 mr-3"></i><span>Altas</span>
                    </a>
                    <a href="<?php echo rhPath('modules/tiempo_extra/crear.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="clock" class="w-4 h-4 mr-3"></i><span>Tiempo Extra</span>
                    </a>
                    <a href="<?php echo rhPath('modules/categorias/crear.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="trending-up" class="w-4 h-4 mr-3"></i><span>Cambio Categoría</span>
                    </a>
                    <?php endif; ?>
                    <a href="<?php echo rhPath('modules/ausentismo/crear.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="user-x" class="w-4 h-4 mr-3"></i><span>Permisos Ausentismo</span>
                    </a>
                    <a href="<?php echo rhPath('modules/prestamos/crear.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="dollar-sign" class="w-4 h-4 mr-3"></i><span>Préstamos</span>
                    </a>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($_SESSION['tipo_usuario'] === 'rh'): ?>
            <!-- Gestión RH -->
            <div class="pt-4">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Gestión RH</h3>
                <div class="space-y-1">
                    <a href="<?php echo rhPath('modules/empleados/index.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="users" class="w-4 h-4 mr-3"></i><span>Empleados</span>
                    </a>
                    <a href="<?php echo rhPath('modules/revisiones/rh.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="check-circle" class="w-4 h-4 mr-3"></i><span>Revisar Solicitudes</span>
                    </a>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($_SESSION['tipo_usuario'] === 'revisor'): ?>
            <!-- Revisión Gerencia -->
            <div class="pt-4">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Revisión Gerencia</h3>
                <div class="space-y-1">
                    <a href="<?php echo rhPath('modules/revisiones/gerencia.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="clipboard" class="w-4 h-4 mr-3"></i><span>Revisar Solicitudes</span>
                    </a>
                </div>
            </div>
            <?php endif; ?>

            
            <?php if ($_SESSION['tipo_usuario'] === 'seguridad'): ?>
            <!-- Control de Acceso -->
            <div class="pt-4">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Control de Acceso</h3>
                <div class="space-y-1">
                    <a href="<?php echo rhPath('modules/seguridad/pases.php'); ?>" class="nav-link flex items-center py-2 px-3 rounded-lg text-sm">
                        <i data-feather="shield" class="w-4 h-4 mr-3"></i><span>Control de Pases</span>
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </nav>
        
        <!-- Logout -->
        <div class="p-4 border-t">
            <a href="<?php echo rhPath('auth/logout.php'); ?>" class="flex items-center justify-center w-full bg-red-50 hover:bg-red-100 text-rh-red font-semibold py-2 px-4 rounded-lg transition-colors">
                <i data-feather="log-out" class="w-4 h-4 mr-2"></i>
                <span>Cerrar Sesión</span>
            </a>
        </div>
    </aside>
    
    <!-- Main content -->
    <div class="md:ml-64">
        <!-- Top bar -->
        <header class="bg-white shadow-sm border-b">
            <div class="flex items-center justify-between px-4 py-3">
                <div class="flex items-center space-x-4">
                    <button id="sidebar-toggle" class="md:hidden text-gray-500 hover:text-gray-700">
                        <i data-feather="menu" class="w-6 h-6"></i>
                    </button>
                    
                    <?php if (isset($breadcrumb) && is_array($breadcrumb)): ?>
                    <nav class="hidden md:flex" aria-label="Breadcrumb">
                        <ol class="flex items-center space-x-2 text-sm">
                            <?php foreach ($breadcrumb as $index => $item): ?>
                                <?php if ($index > 0): ?>
                                    <li class="text-gray-400">/</li>
                                <?php endif; ?>
                                <li>
                                    <?php if (isset($item['url']) && $index < count($breadcrumb) - 1): ?>
                                        <a href="<?php echo htmlspecialchars($item['url']); ?>" class="text-rh-red hover:text-rh-red-dark">
                                            <?php echo htmlspecialchars($item['text']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-gray-600"><?php echo htmlspecialchars($item['text']); ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </nav>
                    <?php endif; ?>
                </div>
                
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-600">
                        <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?>
                    </span>
                </div>
            </div>
        </header>
        
        <!-- Page content -->
        <main class="flex-1">
            <?php if (isset($content)): ?>
                <div class="fade-in">
                    <?php echo $content; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- JavaScript -->
    <script>
        // Initialize Feather icons
        feather.replace();
        
        // Sidebar functionality
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebar-toggle');
            const sidebarClose = document.getElementById('sidebar-close');
            const overlay = document.getElementById('sidebar-overlay');
            
            function openSidebar() {
                sidebar.classList.add('open');
                overlay.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
            
            function closeSidebar() {
                sidebar.classList.remove('open');
                overlay.classList.add('hidden');
                document.body.style.overflow = '';
            }
            
            sidebarToggle?.addEventListener('click', openSidebar);
            sidebarClose?.addEventListener('click', closeSidebar);
            overlay?.addEventListener('click', closeSidebar);
            
            // Mark active navigation link
            const currentPath = window.location.pathname;
            document.querySelectorAll('.nav-link').forEach(link => {
                if (link.getAttribute('href') && currentPath.includes(link.getAttribute('href'))) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>