// assets/js/scripts.js

document.addEventListener('DOMContentLoaded', function() {
    
    // ----------------------------------------------------
    // 1. VALIDACIÓN DEL FORMULARIO DE REGISTRO
    // ----------------------------------------------------
    const registerForm = document.querySelector('form[action="registro.php"]');
    
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const cedulaInput = document.getElementById('cedula');
            
            // Simulación de una validación simple de formato (sólo números y puntos)
            const cedulaPattern = /^[0-9.]+$/; 

            if (!cedulaPattern.test(cedulaInput.value)) {
                e.preventDefault(); // Detiene el envío del formulario
                alert('La Cédula de Identidad solo puede contener números y puntos (ej. 12.345.678).');
                cedulaInput.focus();
                return false;
            }

            // Opcional: Validación de longitud de contraseña
            const passwordInput = document.getElementById('contrasena');
            if (passwordInput.value.length < 6) {
                e.preventDefault();
                alert('La contraseña debe tener al menos 6 caracteres.');
                passwordInput.focus();
                return false;
            }
        });
    }

    // ----------------------------------------------------
    // 2. OTRAS MEJORAS UX
    // ----------------------------------------------------
    
    // Ejemplo: Alerta temporal para mensajes de éxito/error (si PHP no lo maneja ya)
    const messageBox = document.querySelector('p[style*="red"], p[style*="green"]');
    if (messageBox) {
        setTimeout(() => {
            messageBox.style.display = 'none';
        }, 5000); // Ocultar el mensaje después de 5 segundos
    }
    
});