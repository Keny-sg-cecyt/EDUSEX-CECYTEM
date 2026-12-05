
// ==========================================
// EduSex - JavaScript principal
// CECyTEM Plantel Villa Victoria
// ==========================================

// Cambiar entre las pestañas de acceso
function tab(id) {

    const formularios = ['register', 'user', 'admin'];

    formularios.forEach(function(nombre) {

        const formulario = document.getElementById(nombre);
        const boton = document.getElementById('btn-' + nombre);

        if (formulario) {
            formulario.classList.toggle('hidden', nombre !== id);
        }

        if (boton) {
            boton.classList.toggle('activo', nombre === id);
        }
    });
}

// Función para cerrar ventanas de acceso antiguas
function cerrarAcceso() {

    const modal = document.getElementById('acceso');

    if (modal) {
        modal.classList.add('oculto');
    }
}

// Función para abrir ventanas de acceso antiguas
function mostrarAcceso(tipo) {

    const modal = document.getElementById('acceso');

    if (!modal) {
        return;
    }

    const titulo = document.getElementById('titulo-acceso');
    const descripcion = document.getElementById('descripcion-acceso');
    const continuar = document.getElementById('continuar');

    modal.classList.remove('oculto');

    if (tipo === 'usuario') {

        titulo.textContent = 'Acceso de usuario';

        descripcion.textContent =
            'Inicia sesión o crea tu cuenta para ingresar a EduSex.';

        continuar.onclick = function() {
            window.location.href = 'index.php';
        };

    } else {

        titulo.textContent = 'Acceso de administradora';

        descripcion.textContent =
            'Ingresa con tu cuenta autorizada para administrar EduSex.';

        continuar.onclick = function() {
            window.location.href = 'index.php';
        };
    }
}

// Inicializar funciones al cargar la página
document.addEventListener('DOMContentLoaded', function() {

    // Evitar enviar varias veces el mismo formulario
    document.querySelectorAll('form').forEach(function(formulario) {

        formulario.addEventListener('submit', function() {

            const boton = formulario.querySelector(
                'button[type="submit"], button:not([type])'
            );

            if (boton) {
                boton.disabled = true;
                boton.textContent = 'Procesando...';
            }
        });
    });

});