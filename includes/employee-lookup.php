<?php
function renderEmployeeLookup($name = 'num_ficha', $label = 'Empleado', $required = true, $placeholder = 'Ingrese número de ficha...', $base_url = '../../') {
    $requiredAttr = $required ? 'required' : '';
    
    // Se ha reemplazado el HTML por una versión que usa utilidades de Tailwind para el modo oscuro
    echo "
    <div class='employee-lookup-container space-y-2'>
        <div class='relative'>
            <div class='absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none'>
                <i data-feather='search' class='w-5 h-5 text-gray-400'></i>
            </div>
            <input type='text' 
                   name='{$name}' 
                   id='{$name}' 
                   {$requiredAttr}
                   placeholder='{$placeholder}'
                   class='w-full pl-10 pr-10 py-3 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 border-2 border-gray-200 dark:border-gray-600 rounded-xl focus:outline-none focus:border-rh-red dark:focus:border-red-500 focus:ring-4 focus:ring-rh-light dark:focus:ring-red-900/50 transition-all duration-300 ease-in-out shadow-sm'
                   autocomplete='off'>
            
            <div class='absolute inset-y-0 right-0 pr-3 flex items-center'>
                <div id='{$name}_loading' class='hidden'>
                    <i data-feather='loader' class='w-5 h-5 text-rh-red dark:text-red-500 animate-spin'></i>
                </div>
                <div id='{$name}_success' class='hidden'>
                    <i data-feather='check-circle' class='w-5 h-5 text-green-500 dark:text-green-400'></i>
                </div>
                <div id='{$name}_error' class='hidden'>
                    <i data-feather='alert-circle' class='w-5 h-5 text-red-500 dark:text-red-400'></i>
                </div>
            </div>
        </div>
        
        <!-- Employee Info Card -->
        <div id='{$name}_info' class='bg-blue-50 dark:bg-gray-700/50 border border-blue-200 dark:border-gray-600 rounded-xl p-4 hidden animate-fade-in'>
            <div class='flex items-center'>
                <div class='w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-lg'>
                    <i data-feather='user' class='w-6 h-6 text-white'></i>
                </div>
                <div class='ml-4 flex-1'>
                    <h4 class='font-bold text-gray-900 dark:text-white' id='{$name}_nombre'>-</h4>
                    <p class='text-sm text-gray-600 dark:text-gray-300' id='{$name}_puesto'>-</p>
                    <p class='text-xs text-blue-600 dark:text-blue-400 font-medium' id='{$name}_ficha'>Ficha: -</p>
                </div>
            </div>
        </div>
        
        <!-- Error Message -->
        <div id='{$name}_error_msg' class='bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-600 rounded-xl p-3 hidden animate-fade-in'>
            <div class='flex items-center'>
                <i data-feather='alert-triangle' class='w-5 h-5 text-red-500 dark:text-red-400 mr-2'></i>
                <span class='text-sm text-red-700 dark:text-red-300'>Empleado no encontrado</span>
            </div>
        </div>
        
        <!-- Instructions -->
        <div class='text-sm text-gray-500 dark:text-gray-400 flex items-center pt-1'>
            <i data-feather='info' class='w-4 h-4 mr-1.5'></i>
            <span>Escriba la ficha y el sistema buscará automáticamente.</span>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Prevenir reinicialización múltiple si el script se carga varias veces
            const containerId = '{$name}_container_init';
            if (document.getElementById(containerId)) return;
            
            const initMarker = document.createElement('div');
            initMarker.id = containerId;
            initMarker.style.display = 'none';
            document.body.appendChild(initMarker);

            const input = document.getElementById('{$name}');
            const loading = document.getElementById('{$name}_loading');
            const success = document.getElementById('{$name}_success');
            const error = document.getElementById('{$name}_error');
            const infoCard = document.getElementById('{$name}_info');
            const errorMsg = document.getElementById('{$name}_error_msg');
            const nombreEl = document.getElementById('{$name}_nombre');
            const puestoEl = document.getElementById('{$name}_puesto');
            const fichaEl = document.getElementById('{$name}_ficha');
            
            let debounceTimer;
            
            function resetStates() {
                loading.classList.add('hidden');
                success.classList.add('hidden');
                error.classList.add('hidden');
                infoCard.classList.add('hidden');
                errorMsg.classList.add('hidden');
            }
            
            function showLoading() {
                resetStates();
                loading.classList.remove('hidden');
            }
            
            function showSuccess(data) {
                resetStates();
                success.classList.remove('hidden');
                infoCard.classList.remove('hidden');
                
                nombreEl.textContent = data.nombre;
                puestoEl.textContent = data.puesto;
                fichaEl.textContent = 'Ficha: ' + data.num_ficha;
                
                if (typeof feather !== 'undefined') feather.replace();
            }
            
            function showError() {
                resetStates();
                error.classList.remove('hidden');
                errorMsg.classList.remove('hidden');
                if (typeof feather !== 'undefined') feather.replace();
            }
            
            function lookupEmployee(ficha) {
                if (!ficha.trim()) {
                    resetStates();
                    return;
                }
                
                showLoading();
                
                fetch('{$base_url}auth/get_employee.php?num_ficha=' + encodeURIComponent(ficha))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showSuccess({
                                nombre: data.nombre,
                                puesto: data.puesto,
                                num_ficha: ficha
                            });
                        } else {
                            showError();
                        }
                    })
                    .catch(() => {
                        showError();
                    });
            }

            input.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    lookupEmployee(this.value);
                }, 500); // 500ms debounce
            });
        });
    </script>
    ";
}
?>
