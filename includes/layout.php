<?php
// Incluir sistema de rutas dinámicas
require_once dirname(__DIR__) . '/config/paths.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . rhUrl('index.php'));
    exit;
}

// Mantener compatibilidad con código existente
$base_url = getRHBaseUrl();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - Sistema RH' : 'Sistema RH'; ?></title>
    <link rel="icon" type="image/x-icon" href="<?php echo getRHBaseUrl(); ?>favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo getRHBaseUrl(); ?>favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="<?php echo getRHBaseUrl(); ?>favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo getRHBaseUrl(); ?>apple-touch-icon.png">
    <link rel="stylesheet" href="<?php echo getRHBaseUrl(); ?>assets/css/fonts.css">
    <link rel="stylesheet" href="<?php echo getRHBaseUrl(); ?>assets/css/tailwind.css">
    <script src="<?php echo getRHBaseUrl(); ?>assets/js/feather.min.js"></script>
    
    <!-- Theme Detection Script (DEBE ir antes de cualquier contenido visible) -->
    <script>
        // Detectar y aplicar tema INMEDIATAMENTE para evitar parpadeo
        (function() {
            // Primero verificar si hay un tema preservado por navegación AJAX
            const preservedTheme = sessionStorage.getItem('preserveTheme');
            if (preservedTheme) {
                localStorage.setItem('theme', preservedTheme);
                sessionStorage.removeItem('preserveTheme');
            }
            
            const savedTheme = localStorage.getItem('theme');
            const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            const currentTheme = savedTheme || systemTheme;
            
            if (currentTheme === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    
    <style>
        /* Estilos base y scrollbar personalizado */
        body {
            font-family: 'Inter', system-ui, sans-serif;
        }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: rgba(0, 0, 0, 0.05); border-radius: 3px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: linear-gradient(135deg, #DC2626, #B91C1C); border-radius: 3px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: linear-gradient(135deg, #B91C1C, #991B1B); }
        
        /* Dark mode scrollbar */
        .dark .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.1); }
        .dark .custom-scrollbar::-webkit-scrollbar-thumb { background: linear-gradient(135deg, #EF4444, #DC2626); }
        .dark .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: linear-gradient(135deg, #DC2626, #B91C1C); }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900 font-inter transition-colors duration-200">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside id="sidebar" class="bg-white dark:bg-gray-800 shadow-2xl transition-all duration-300 ease-in-out w-72 flex-shrink-0 fixed lg:relative z-[60] h-full -translate-x-full lg:translate-x-0 border-r border-gray-200 dark:border-gray-700">
            <div class="flex flex-col h-full">
                <!-- Logo -->
                <div class="flex items-center justify-between p-6">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-rh-red rounded-xl flex items-center justify-center shadow-lg">
                            <i data-feather="users" class="w-6 h-6 text-white"></i>
                        </div>
                        <div class="ml-4">
                            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Sistema RH</h1>
                            <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">Recursos Humanos</p>
                        </div>
                    </div>
                    <!-- Close button -->
                    <button id="sidebar-close" class="p-2 rounded-md text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700 transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <!-- User Info Card -->
                <div class="mx-4 mb-4">
                    <div class="bg-white dark:bg-gray-700 rounded-xl p-3 shadow-sm border border-gray-100 dark:border-gray-600">
                        <div class="flex items-center">
                            <div class="relative flex-shrink-0">
                                <div class="w-12 h-12 bg-rh-red-light rounded-lg flex items-center justify-center">
                                    <span class="text-rh-red-dark font-bold text-lg">
                                        <?php echo strtoupper(substr($_SESSION['nombre'], 0, 1)); ?>
                                    </span>
                                </div>
                                <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-green-500 rounded-full border-2 border-white"></div>
                            </div>
                            <div class="ml-3 flex-1 min-w-0">
                                <p class="text-sm font-bold text-gray-800 dark:text-white truncate"><?php echo htmlspecialchars($_SESSION['nombre']); ?></p>
                                <p class="text-xs text-rh-red font-semibold uppercase truncate"><?php echo ucfirst(htmlspecialchars($_SESSION['tipo_usuario'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 px-4 pb-4 overflow-y-auto custom-scrollbar">
                    <?php $user_type = $_SESSION['tipo_usuario']; ?>

                    <!-- Menú para Supervisor -->
                    <?php if ($user_type === 'supervisor'): ?>
                    <h3 class="px-4 pt-4 pb-2 text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Generar Solicitud</h3>
                    <div class="space-y-1">
                        <a href="<?php echo rhUrl('modules/pases/crear.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="key" class="w-5 h-5 mr-3"></i><span>Pases</span></a>
                        <a href="<?php echo rhUrl('modules/vacaciones/crear.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="calendar" class="w-5 h-5 mr-3"></i><span>Vacaciones</span></a>
                        <a href="<?php echo rhUrl('modules/turnos/crear.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="rotate-cw" class="w-5 h-5 mr-3"></i><span>Cambios de Turno</span></a>
                        <a href="<?php echo rhUrl('modules/bajas/crear.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="user-minus" class="w-5 h-5 mr-3"></i><span>Bajas</span></a>
                        <a href="<?php echo rhUrl('modules/altas/crear.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="user-plus" class="w-5 h-5 mr-3"></i><span>Altas</span></a>
                        <a href="<?php echo rhUrl('modules/tiempo_extra/crear.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="clock" class="w-5 h-5 mr-3"></i><span>Tiempo Extra</span></a>
                        <a href="<?php echo rhUrl('modules/categorias/crear.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="trending-up" class="w-5 h-5 mr-3"></i><span>Cambio Categoría</span></a>
                        <a href="<?php echo rhUrl('modules/ausentismo/crear.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="user-x" class="w-5 h-5 mr-3"></i><span>Permisos Ausentismo</span></a>
                        <a href="<?php echo rhUrl('modules/prestamos/crear.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="dollar-sign" class="w-5 h-5 mr-3"></i><span>Préstamos</span></a>
                        <a href="<?php echo rhUrl('modules/tiempo_por_tiempo/crear.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="clock" class="w-5 h-5 mr-3"></i><span>Tiempo por Tiempo</span></a>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Menú para Empleado -->
                    <?php if ($user_type === 'empleado'): ?>
                    <h3 class="px-4 pt-4 pb-2 text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Mis Solicitudes</h3>
                    <div class="space-y-1">
                        <a href="<?php echo rhUrl('modules/ausentismo/crear.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="user-x" class="w-5 h-5 mr-3"></i><span>Permisos Ausentismo</span></a>
                        <a href="<?php echo rhUrl('modules/prestamos/crear.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="dollar-sign" class="w-5 h-5 mr-3"></i><span>Préstamos</span></a>
                    </div>
                    <?php endif; ?>

                    <!-- Menú para RH -->
                    <?php if ($user_type === 'rh'): ?>
                    <h3 class="px-4 pt-4 pb-2 text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Gestión RH</h3>
                    <div class="space-y-1">
                        <a href="<?php echo rhUrl('modules/empleados/index.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="users" class="w-5 h-5 mr-3"></i><span>Gestionar Empleados</span></a>
                        <a href="<?php echo rhUrl('empleados.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="list" class="w-5 h-5 mr-3"></i><span>Lista de Empleados</span></a>
                        <a href="<?php echo rhUrl('modules/revisiones/rh.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="check-circle" class="w-5 h-5 mr-3"></i><span>Revisar Solicitudes</span></a>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Menú para Revisor (Gerencia) -->
                    <?php if ($user_type === 'revisor'): ?>
                    <h3 class="px-4 pt-4 pb-2 text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Revisión Gerencia</h3>
                    <div class="space-y-1">
                        <a href="<?php echo rhUrl('modules/revisiones/gerencia.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="clipboard" class="w-5 h-5 mr-3"></i><span>Revisar Solicitudes</span></a>
                    </div>
                    <?php endif; ?>

                    <!-- Menú para Revisor de Lectura -->
                    <?php if ($user_type === 'revisor_lectura'): ?>
                    <h3 class="px-4 pt-4 pb-2 text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Consulta</h3>
                    <div class="space-y-1">
                        <a href="<?php echo rhUrl('modules/revisiones/consulta_vacaciones.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="calendar" class="w-5 h-5 mr-3"></i><span>Ver Vacaciones</span></a>
                        <a href="<?php echo rhUrl('modules/revisiones/consulta_prestamos.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="dollar-sign" class="w-5 h-5 mr-3"></i><span>Ver Préstamos</span></a>
                    </div>
                    <?php endif; ?>

                    <!-- Menú para Seguridad -->
                    <?php if ($user_type === 'seguridad'): ?>
                    <h3 class="px-4 pt-4 pb-2 text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Control de Acceso</h3>
                    <div class="space-y-1">
                        <a href="<?php echo rhUrl('modules/seguridad/pases.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg"><i data-feather="shield" class="w-5 h-5 mr-3"></i><span>Control de Pases</span></a>
                    </div>
                    <?php endif; ?>

                    <?php if (!in_array($user_type, ['seguridad', 'revisor_lectura'])): ?>
                    <!-- Menú General para todos excepto seguridad y revisor_lectura -->
                    <h3 class="px-4 pt-4 pb-2 text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">General</h3>
                    <div class="space-y-1">
                        <a href="<?php echo rhUrl('dashboard.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg">
                            <i data-feather="home" class="w-5 h-5 mr-3"></i><span>Dashboard</span>
                        </a>
                        <a href="<?php echo rhUrl('modules/mis_solicitudes.php'); ?>" class="nav-link ajax-link flex items-center py-2 px-4 rounded-lg">
                            <i data-feather="file-text" class="w-5 h-5 mr-3"></i><span>Mis Solicitudes</span>
                        </a>
                    </div>
                    <?php endif; ?>
                </nav>

                <!-- Logout -->
                <div class="p-4">
                    <a href="<?php echo rhUrl('auth/logout.php'); ?>" class="flex items-center justify-center w-full bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/30 text-rh-red dark:text-red-400 font-semibold py-3 px-4 rounded-lg transition-all duration-300 group">
                        <i data-feather="log-out" class="w-5 h-5 mr-3"></i>
                        <span>Cerrar Sesión</span>
                    </a>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <div id="main-container" class="flex-1 flex flex-col overflow-hidden transition-all duration-300 ease-in-out">
             <!-- Top Bar (Header) -->
            <header class="flex-shrink-0 bg-white dark:bg-gray-800 shadow-sm border-b border-gray-200 dark:border-gray-700 transition-colors duration-200">
                <div class="flex items-center justify-between h-16 px-6">
                    <!-- Menu Toggle (All devices) -->
                    <button id="sidebar-toggle" class="p-2 -ml-2 rounded-md text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors duration-200">
                        <i data-feather="menu" class="w-6 h-6"></i>
                    </button>
                    <div class="flex-1"></div>
                    <!-- Theme Toggle Button -->
                    <button id="theme-toggle" class="p-2 rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors duration-200">
                        <i id="theme-icon" data-feather="moon" class="w-5 h-5"></i>
                    </button>
                </div>
            </header>
            <main class="flex-1 overflow-auto bg-gray-50 dark:bg-gray-900 custom-scrollbar transition-colors duration-200">
                <!-- Loading Spinner -->
                <div id="ajax-loading" class="hidden fixed inset-0 bg-black/20 backdrop-blur-sm z-50 flex items-center justify-center">
                    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 shadow-2xl flex items-center space-x-4">
                        <div class="animate-spin rounded-full h-6 w-6 border-2 border-rh-red border-t-transparent"></div>
                        <span class="text-gray-700 dark:text-gray-300 font-medium">Cargando...</span>
                    </div>
                </div>
                
                <!-- Main Content Container -->
                <div id="main-content">
                    <?php echo $content; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toast-container" class="fixed top-4 right-4 z-50 space-y-2">
        <!-- Los toasts se insertarán aquí dinámicamente -->
    </div>

    <!-- Mobile Sidebar Overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 dark:bg-black/70 z-[50] lg:hidden hidden"></div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            feather.replace();

            // Sidebar functionality
            const sidebar = document.getElementById('sidebar');
            const sidebarOverlay = document.getElementById('sidebar-overlay');
            const sidebarToggle = document.getElementById('sidebar-toggle');
            const sidebarClose = document.getElementById('sidebar-close');
            const mainContainer = document.getElementById('main-container');
            
            let sidebarOpen = false;

            function toggleSidebar() {
                console.log('Toggle sidebar clicked, current state:', sidebarOpen);
                
                if (sidebarOpen) {
                    // Close sidebar
                    if (window.innerWidth < 1024) {
                        // Mobile: hide with translate
                        sidebar.classList.add('-translate-x-full');
                        sidebarOverlay.classList.add('hidden');
                    } else {
                        // Desktop: collapse width to 0 and hide content
                        sidebar.style.width = '0';
                        sidebar.style.minWidth = '0';
                        sidebar.style.overflow = 'hidden';
                    }
                    sidebarOpen = false;
                    
                    // Update icon
                    const icon = sidebarToggle.querySelector('i');
                    if (icon) {
                        icon.setAttribute('data-feather', 'menu');
                        feather.replace();
                    }
                } else {
                    // Open sidebar
                    if (window.innerWidth < 1024) {
                        // Mobile: show with translate
                        sidebar.classList.remove('-translate-x-full');
                        sidebarOverlay.classList.remove('hidden');
                    } else {
                        // Desktop: restore width and show content
                        sidebar.style.width = '18rem'; // w-72 = 18rem
                        sidebar.style.minWidth = '18rem';
                        sidebar.style.overflow = 'visible';
                    }
                    sidebarOpen = true;
                    
                    // Update icon
                    const icon = sidebarToggle.querySelector('i');
                    if (icon) {
                        icon.setAttribute('data-feather', 'x');
                        feather.replace();
                    }
                }
                
                localStorage.setItem('sidebarOpen', sidebarOpen.toString());
            }

            function closeSidebar() {
                console.log('Close sidebar called');
                if (sidebarOpen) {
                    if (window.innerWidth < 1024) {
                        // Mobile: hide with translate
                        sidebar.classList.add('-translate-x-full');
                        sidebarOverlay.classList.add('hidden');
                    } else {
                        // Desktop: collapse width
                        sidebar.style.width = '0';
                        sidebar.style.minWidth = '0';
                        sidebar.style.overflow = 'hidden';
                    }
                    sidebarOpen = false;
                    
                    const icon = sidebarToggle.querySelector('i');
                    if (icon) {
                        icon.setAttribute('data-feather', 'menu');
                        feather.replace();
                    }
                    
                    localStorage.setItem('sidebarOpen', 'false');
                }
            }

            // Event listeners
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', toggleSidebar);
                console.log('Toggle button listener added');
            }
            
            if (sidebarClose) {
                sidebarClose.addEventListener('click', closeSidebar);
                console.log('Close button listener added');
            }
            
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', closeSidebar);
                console.log('Overlay listener added');
            }
            
            // Initialize sidebar state
            console.log('Initializing sidebar...');
            const savedState = localStorage.getItem('sidebarOpen');
            
            if (window.innerWidth >= 1024) {
                // Desktop: start visible by default unless explicitly closed
                if (savedState === 'false') {
                    // Closed state
                    sidebar.style.width = '0';
                    sidebar.style.minWidth = '0';
                    sidebar.style.overflow = 'hidden';
                    sidebarOpen = false;
                    const icon = sidebarToggle.querySelector('i');
                    if (icon) {
                        icon.setAttribute('data-feather', 'menu');
                        feather.replace();
                    }
                } else {
                    // Open state (default)
                    sidebar.style.width = '18rem';
                    sidebar.style.minWidth = '18rem';
                    sidebar.style.overflow = 'visible';
                    sidebarOpen = true;
                    const icon = sidebarToggle.querySelector('i');
                    if (icon) {
                        icon.setAttribute('data-feather', 'x');
                        feather.replace();
                    }
                }
            } else {
                // Mobile: start hidden by default unless explicitly opened
                if (savedState === 'true') {
                    sidebar.classList.remove('-translate-x-full');
                    sidebarOpen = true;
                    const icon = sidebarToggle.querySelector('i');
                    if (icon) {
                        icon.setAttribute('data-feather', 'x');
                        feather.replace();
                    }
                } else {
                    sidebar.classList.add('-translate-x-full');
                    sidebarOpen = false;
                    const icon = sidebarToggle.querySelector('i');
                    if (icon) {
                        icon.setAttribute('data-feather', 'menu');
                        feather.replace();
                    }
                }
            }
            
            // ESC key to close sidebar
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && sidebarOpen) {
                    closeSidebar();
                }
            });
            
            // Handle window resize
            window.addEventListener('resize', () => {
                if (window.innerWidth < 1024) {
                    // Switching to mobile
                    sidebarOverlay.classList.add('hidden');
                    
                    // Reset desktop styles
                    sidebar.style.width = '';
                    sidebar.style.minWidth = '';
                    sidebar.style.overflow = '';
                    
                    // Apply mobile behavior
                    if (sidebarOpen) {
                        sidebar.classList.remove('-translate-x-full');
                        sidebarOverlay.classList.remove('hidden');
                    } else {
                        sidebar.classList.add('-translate-x-full');
                    }
                } else {
                    // Switching to desktop
                    sidebarOverlay.classList.add('hidden');
                    sidebar.classList.remove('-translate-x-full');
                    
                    // Apply desktop behavior
                    if (sidebarOpen) {
                        sidebar.style.width = '18rem';
                        sidebar.style.minWidth = '18rem';
                        sidebar.style.overflow = 'visible';
                    } else {
                        sidebar.style.width = '0';
                        sidebar.style.minWidth = '0';
                        sidebar.style.overflow = 'hidden';
                    }
                }
            });
            
            // Navigation links highlighting
            const currentPath = window.location.pathname;
            const navLinks = document.querySelectorAll('.nav-link');
            
            // Close sidebar when clicking on nav links (only on mobile)
            navLinks.forEach(link => {
                // Add styles based on current page
                if (link.pathname === currentPath) {
                    link.classList.add('bg-rh-red-light', 'dark:bg-red-900/30', 'text-rh-red-dark', 'dark:text-red-400', 'font-bold');
                } else {
                    link.classList.add('text-gray-600', 'dark:text-gray-300', 'hover:bg-gray-100', 'dark:hover:bg-gray-700', 'hover:text-gray-900', 'dark:hover:text-white');
                }
                
                // Close sidebar on mobile when clicking links
                link.addEventListener('click', () => {
                    if (window.innerWidth < 1024) {
                        closeSidebar();
                    }
                });
            });
            
            // Theme toggle functionality
            const themeToggle = document.getElementById('theme-toggle');
            const themeIcon = document.getElementById('theme-icon');
            const html = document.documentElement;
            
            console.log('Theme elements:', { themeToggle, themeIcon, html });
            
            // Check for saved theme preference or default to light mode
            const savedTheme = localStorage.getItem('theme');
            const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            const currentTheme = savedTheme || systemTheme;
            
            console.log('Theme info:', { savedTheme, systemTheme, currentTheme });
            
            // Apply the theme
            function applyTheme(theme) {
                console.log('Applying theme:', theme);
                if (theme === 'dark') {
                    html.classList.add('dark');
                    if (themeIcon) themeIcon.setAttribute('data-feather', 'sun');
                } else {
                    html.classList.remove('dark');
                    if (themeIcon) themeIcon.setAttribute('data-feather', 'moon');
                }
                feather.replace();
            }
            
            // Initialize theme
            applyTheme(currentTheme);
            
            // Theme toggle event listener
            if (themeToggle) {
                themeToggle.addEventListener('click', () => {
                    console.log('Theme toggle clicked');
                    const isDark = html.classList.contains('dark');
                    const newTheme = isDark ? 'light' : 'dark';
                    
                    applyTheme(newTheme);
                    localStorage.setItem('theme', newTheme);
                });
                console.log('Theme toggle listener added');
            } else {
                console.error('Theme toggle button not found');
            }
            
            // Listen for system theme changes
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                if (!localStorage.getItem('theme')) {
                    applyTheme(e.matches ? 'dark' : 'light');
                }
            });
            
            // AJAX Navigation System - Preload para navegación instantánea
            function setupAjaxNavigation() {
                const ajaxLinks = document.querySelectorAll('.ajax-link');
                const mainContent = document.getElementById('main-content');
                const ajaxLoading = document.getElementById('ajax-loading');
                
                // Cache para almacenar páginas precargadas
                const pageCache = new Map();
                let currentUrl = window.location.href;
                
                // Función para convertir URL relativa a absoluta usando el elemento <a>
                function getAbsoluteUrl(url) {
                    const a = document.createElement('a');
                    a.href = url;
                    return a.href;
                }
                
                // Ya no necesitamos preload porque navegamos normalmente
                console.log('AJAX Navigation inicializado - Modo: Navegación normal con preservación de tema');
                
                ajaxLinks.forEach(link => {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        const url = getAbsoluteUrl(this.getAttribute('href'));
                        
                        if (url === currentUrl) return; // Don't reload same page
                        
                        loadPage(url);
                    });
                });
                
                async function loadPage(url) {
                    try {
                        console.log('Cargando página:', url);
                        
                        // Mostrar loading
                        ajaxLoading.classList.remove('hidden');
                        
                        // Para evitar problemas de JavaScript, simplemente recargar la página
                        // pero preservando el tema para evitar parpadeo
                        const currentTheme = localStorage.getItem('theme') || 
                                           (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                        
                        // Guardar el tema antes de navegar
                        sessionStorage.setItem('preserveTheme', currentTheme);
                        
                        // Navegar normalmente
                        window.location.href = url;
                        
                    } catch (error) {
                        console.error('Navigation failed:', error);
                        ajaxLoading.classList.add('hidden');
                        // Fallback to normal navigation
                        window.location.href = url;
                    }
                }
                
                function updateContent(html, url) {
                    // Update content with smooth transition
                    mainContent.style.opacity = '0.5';
                    
                    setTimeout(() => {
                        mainContent.innerHTML = html;
                        mainContent.style.opacity = '1';
                        
                        // Update browser history
                        if (url !== currentUrl) {
                            history.pushState({url: url}, '', url);
                            currentUrl = url;
                        }
                        
                        // Update active nav link
                        updateActiveNavLink(url);
                        
                        // Re-initialize Feather icons
                        if (typeof feather !== 'undefined') {
                            feather.replace();
                        }
                        
                        // Re-ejecutar todos los scripts del nuevo contenido
                        reinitializePageScripts();
                        
                        // Scroll to top smoothly
                        const mainElement = document.querySelector('main');
                        if (mainElement) {
                            mainElement.scrollTo({ top: 0, behavior: 'smooth' });
                        }
                        
                        // Hide loading if it was shown
                        ajaxLoading.classList.add('hidden');
                        
                    }, 100);
                }
                
                function updateActiveNavLink(url) {
                    // Remove active class from all nav links
                    document.querySelectorAll('.nav-link').forEach(link => {
                        link.classList.remove('bg-rh-red-light', 'dark:bg-red-900/30', 'text-rh-red-dark', 'dark:text-red-400', 'font-bold');
                        link.classList.add('text-gray-600', 'dark:text-gray-300', 'hover:bg-gray-100', 'dark:hover:bg-gray-700', 'hover:text-gray-900', 'dark:hover:text-white');
                    });
                    
                    // Add active class to current link - buscar por URL absoluta
                    ajaxLinks.forEach(link => {
                        const linkUrl = getAbsoluteUrl(link.getAttribute('href'));
                        if (linkUrl === url && link.classList.contains('nav-link')) {
                            link.classList.remove('text-gray-600', 'dark:text-gray-300', 'hover:bg-gray-100', 'dark:hover:bg-gray-700', 'hover:text-gray-900', 'dark:hover:text-white');
                            link.classList.add('bg-rh-red-light', 'dark:bg-red-900/30', 'text-rh-red-dark', 'dark:text-red-400', 'font-bold');
                        }
                    });
                }
                
                // Handle browser back/forward buttons
                window.addEventListener('popstate', function(e) {
                    if (e.state && e.state.url) {
                        loadPage(e.state.url);
                    }
                });
                
                // Set initial active state
                updateActiveNavLink(currentUrl);
            }
            
            // Función para re-inicializar scripts cuando se carga contenido AJAX
            function reinitializePageScripts() {
                console.log('Reinicializando scripts para contenido AJAX...');
                
                // Esperar un pequeño delay para que el DOM se establezca completamente
                setTimeout(() => {
                    // 1. Re-ejecutar todos los scripts en el contenido principal
                    const scripts = document.querySelectorAll('#main-content script');
                    console.log(`Encontrados ${scripts.length} scripts para ejecutar`);
                    
                    scripts.forEach((script, index) => {
                        if (script.src) {
                            // Script externo - crear nuevo elemento
                            const newScript = document.createElement('script');
                            newScript.src = script.src;
                            newScript.onload = () => {
                                console.log(`Script externo ${index + 1} cargado:`, script.src);
                            };
                            document.head.appendChild(newScript);
                        } else {
                            // Script inline - evaluar el contenido con manejo de errores mejorado
                            try {
                                console.log(`Ejecutando script inline ${index + 1}...`);
                                // Crear un contexto aislado para evitar conflictos
                                const scriptFunction = new Function(script.textContent);
                                scriptFunction();
                                console.log(`Script inline ${index + 1} ejecutado exitosamente`);
                            } catch (e) {
                                console.warn(`Error ejecutando script inline ${index + 1}:`, e);
                                // Intentar evaluación directa como fallback
                                try {
                                    eval(script.textContent);
                                    console.log(`Script ${index + 1} ejecutado con eval como fallback`);
                                } catch (e2) {
                                    console.error(`Error definitivo en script ${index + 1}:`, e2);
                                }
                            }
                        }
                    });
                    
                    // 2. Re-inicializar eventos comunes después de los scripts
                    initializeCommonEvents();
                    
                    // 3. Disparar evento personalizado para que las páginas puedan re-inicializarse
                    const reinitEvent = new CustomEvent('ajaxContentLoaded', {
                        detail: { timestamp: Date.now() }
                    });
                    document.dispatchEvent(reinitEvent);
                    console.log('Evento ajaxContentLoaded disparado');
                    
                }, 100); // Aumenté el delay para dar más tiempo al DOM
            }
            
            // Función para inicializar eventos comunes que se usan en múltiples páginas
            function initializeCommonEvents() {
                console.log('Inicializando eventos comunes...');
                
                // 1. Modales globales
                window.mostrarModal = function(modalId) {
                    const modal = document.getElementById(modalId);
                    if (modal) {
                        modal.classList.remove('hidden');
                        console.log('Modal mostrado:', modalId);
                    }
                };
                
                window.cerrarModal = function(modalId) {
                    const modal = document.getElementById(modalId);
                    if (modal) {
                        modal.classList.add('hidden');
                        console.log('Modal cerrado:', modalId);
                    }
                };
                
                // 2. Event listeners para filtros (como en mis_solicitudes)
                const filterBtns = document.querySelectorAll('.filter-btn');
                if (filterBtns.length > 0) {
                    console.log(`Inicializando ${filterBtns.length} botones de filtro`);
                    filterBtns.forEach(btn => {
                        // Remover listeners previos para evitar duplicados
                        btn.replaceWith(btn.cloneNode(true));
                    });
                    
                    // Re-obtener los elementos después del clone
                    document.querySelectorAll('.filter-btn').forEach(btn => {
                        btn.addEventListener('click', function() {
                            const filter = this.getAttribute('data-filter');
                            if (filter && typeof filterSolicitudes === 'function') {
                                filterSolicitudes(filter);
                            }
                        });
                    });
                }
                
                // 3. Re-inicializar formularios y botones de acción
                const actionForms = document.querySelectorAll('.action-form');
                if (actionForms.length > 0) {
                    console.log(`Inicializando ${actionForms.length} formularios de acción`);
                    actionForms.forEach(form => {
                        // Remover listeners previos
                        const newForm = form.cloneNode(true);
                        form.parentNode.replaceChild(newForm, form);
                        
                        newForm.addEventListener('submit', function(e) {
                            const button = this.querySelector('button[type="submit"]');
                            if (button && !button.disabled) {
                                button.innerHTML = '<i data-feather="loader" class="w-6 h-6 mr-3 animate-spin"></i>PROCESANDO...';
                                button.disabled = true;
                                if (typeof feather !== 'undefined') {
                                    feather.replace();
                                }
                            }
                        });
                    });
                }
                
                // 4. Inicializar datepickers si existen
                const dateInputs = document.querySelectorAll('input[type="date"], input[type="datetime-local"]');
                if (dateInputs.length > 0) {
                    console.log(`Inicializando ${dateInputs.length} campos de fecha`);
                }
                
                // 5. Inicializar campos de empleado si existen
                const empleadoInputs = document.querySelectorAll('input[name="num_ficha"]');
                if (empleadoInputs.length > 0) {
                    console.log(`Inicializando ${empleadoInputs.length} campos de empleado`);
                }
                
                // 6. Re-aplicar feather icons
                if (typeof feather !== 'undefined') {
                    feather.replace();
                    console.log('Feather icons re-aplicados');
                }
                
                // 7. Inicializar funciones específicas si existen
                const initFunctions = [
                    'initializePrestamoForm',
                    'initializeTiempoPorTiempo',
                    'initializeTurnoForm',
                    'initializeBajaForm',
                    'initializeCategoriaForm',
                    'initializeTiempoExtraForm',
                    'initializeVacacionForm',
                    'initializeAusentismoForm',
                    'initializeAltaForm',
                    'initializePaseForm'
                ];
                
                initFunctions.forEach(funcName => {
                    if (typeof window[funcName] === 'function') {
                        try {
                            window[funcName]();
                            console.log(`Función ${funcName} ejecutada`);
                        } catch (e) {
                            console.warn(`Error ejecutando ${funcName}:`, e);
                        }
                    }
                });
                
                console.log('Eventos comunes inicializados completamente');
            }
            
            // Initialize AJAX navigation
            setupAjaxNavigation();
            
            // Inicializar eventos comunes en la carga inicial
            initializeCommonEvents();
            
            // Inicializar sistema de notificaciones toast
            setupToastSystem();
        });
        
        // Sistema de Notificaciones Toast
        function setupToastSystem() {
            // Crear función global para mostrar toasts
            window.showToast = function(message, type = 'info', duration = 4000) {
                const toastContainer = document.getElementById('toast-container');
                if (!toastContainer) return;
                
                // Configuración de tipos
                const typeConfig = {
                    'success': {
                        bg: 'bg-green-100 dark:bg-green-900/30 border-green-500 dark:border-green-600',
                        text: 'text-green-800 dark:text-green-200',
                        icon: 'check-circle',
                        iconColor: 'text-green-600 dark:text-green-400'
                    },
                    'error': {
                        bg: 'bg-red-100 dark:bg-red-900/30 border-red-500 dark:border-red-600',
                        text: 'text-red-800 dark:text-red-200',
                        icon: 'alert-circle',
                        iconColor: 'text-red-600 dark:text-red-400'
                    },
                    'warning': {
                        bg: 'bg-yellow-100 dark:bg-yellow-900/30 border-yellow-500 dark:border-yellow-600',
                        text: 'text-yellow-800 dark:text-yellow-200',
                        icon: 'alert-triangle',
                        iconColor: 'text-yellow-600 dark:text-yellow-400'
                    },
                    'info': {
                        bg: 'bg-blue-100 dark:bg-blue-900/30 border-blue-500 dark:border-blue-600',
                        text: 'text-blue-800 dark:text-blue-200',
                        icon: 'info',
                        iconColor: 'text-blue-600 dark:text-blue-400'
                    }
                };
                
                const config = typeConfig[type] || typeConfig['info'];
                const toastId = 'toast-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
                
                // Crear elemento toast
                const toast = document.createElement('div');
                toast.id = toastId;
                toast.className = `${config.bg} ${config.text} border-l-4 rounded-xl p-4 shadow-lg transform translate-x-full transition-all duration-300 ease-in-out max-w-sm`;
                toast.innerHTML = `
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <i data-feather="${config.icon}" class="w-5 h-5 ${config.iconColor}"></i>
                        </div>
                        <div class="ml-3 flex-1">
                            <p class="text-sm font-medium">${message}</p>
                        </div>
                        <div class="ml-4 flex-shrink-0">
                            <button onclick="closeToast('${toastId}')" class="inline-flex ${config.text} hover:opacity-70 focus:outline-none">
                                <i data-feather="x" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                `;
                
                // Insertar toast
                toastContainer.appendChild(toast);
                
                // Reemplazar iconos de feather
                if (typeof feather !== 'undefined') {
                    feather.replace();
                }
                
                // Animar entrada
                setTimeout(() => {
                    toast.classList.remove('translate-x-full');
                }, 10);
                
                // Auto-remove después del duration
                if (duration > 0) {
                    setTimeout(() => {
                        closeToast(toastId);
                    }, duration);
                }
                
                return toastId;
            };
            
            // Función para cerrar toast
            window.closeToast = function(toastId) {
                const toast = document.getElementById(toastId);
                if (toast) {
                    toast.classList.add('translate-x-full', 'opacity-0');
                    setTimeout(() => {
                        if (toast.parentNode) {
                            toast.parentNode.removeChild(toast);
                        }
                    }, 300);
                }
            };
            
            // Detectar parámetros URL para mostrar toasts automáticamente
            const urlParams = new URLSearchParams(window.location.search);
            const status = urlParams.get('status');
            const message = urlParams.get('message');
            
            if (status && message) {
                const decodedMessage = decodeURIComponent(message);
                let toastType = 'info';
                
                if (status === 'success') toastType = 'success';
                else if (status === 'error') toastType = 'error';
                else if (status === 'warning') toastType = 'warning';
                
                showToast(decodedMessage, toastType);
                
                // Limpiar URL después de mostrar el toast
                const newUrl = window.location.origin + window.location.pathname;
                window.history.replaceState({}, document.title, newUrl);
            }
        }
    </script>
</body>
</html>
