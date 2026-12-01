/**
 * js/script.js
 * ------------------------------------------------------------
 * JavaScript de todo el proyecto. Cuando la página termina de
 * cargar, se ejecutan estas 6 funciones. Cada una revisa si la
 * página actual tiene lo que necesita; si no, no hace nada.
 *
 *  1. confirmarEliminaciones -> pregunta "¿seguro?" antes de borrar
 *  2. ocultarAlertas         -> quita los mensajes de éxito solos
 *  3. dibujarGrafica         -> gráfica de ingresos vs gastos (dashboard)
 *  4. iniciarCalendario      -> muestra los movimientos del día (calendario)
 *  5. validarConfirmacion    -> avisa si las dos contraseñas no coinciden
 *  6. alternarCamposTarjeta  -> oculta corte y pago si la tarjeta es de débito
 * ------------------------------------------------------------
 */

document.addEventListener('DOMContentLoaded', function () {
    confirmarEliminaciones();
    ocultarAlertas();
    dibujarGrafica();
    iniciarCalendario();
    validarConfirmacion();
    alternarCamposTarjeta();
});


/* ------------------------------------------------------------
   1. Confirmar antes de eliminar
   Los formularios de eliminar tienen la clase "form-eliminar" y
   el texto de la pregunta en data-mensaje.
   ------------------------------------------------------------ */
function confirmarEliminaciones() {
    var formularios = document.querySelectorAll('.form-eliminar');

    formularios.forEach(function (formulario) {
        formulario.addEventListener('submit', function (evento) {
            var pregunta = formulario.dataset.mensaje || '¿Seguro que quieres eliminarlo?';

            // Si el usuario pulsa "Cancelar", detenemos el envío del formulario
            if (!confirm(pregunta)) {
                evento.preventDefault();
            }
        });
    });
}


/* ------------------------------------------------------------
   2. Ocultar los mensajes de éxito después de 4 segundos
   (los de error se quedan para que se alcancen a leer)
   ------------------------------------------------------------ */
function ocultarAlertas() {
    var alertas = document.querySelectorAll('.alerta-exito');

    alertas.forEach(function (alerta) {
        setTimeout(function () {
            alerta.style.display = 'none';
        }, 4000);
    });
}


/* ------------------------------------------------------------
   3. Gráfica de ingresos vs gastos (solo en el dashboard)
   PHP le pasa los totales al <canvas> con atributos data-.
   Chart.js dibuja dos barras: una verde y una roja.
   ------------------------------------------------------------ */
function dibujarGrafica() {
    var lienzo = document.getElementById('grafica');
    if (!lienzo) {
        return; // esta página no tiene gráfica
    }

    // Si no hay internet, Chart.js no se descarga: avisamos en vez de fallar
    if (typeof Chart === 'undefined') {
        lienzo.parentNode.textContent = 'No se pudo cargar la gráfica (revisa tu conexión a internet).';
        return;
    }

    var ingresos = Number(lienzo.dataset.ingresos);
    var gastos = Number(lienzo.dataset.gastos);

    new Chart(lienzo, {
        type: 'bar',
        data: {
            labels: ['Ingresos', 'Gastos'],
            datasets: [{
                data: [ingresos, gastos],
                backgroundColor: ['#16a34a', '#dc2626'],
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false } // con 2 barras no hace falta leyenda
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
}


/* ------------------------------------------------------------
   4. Calendario: mostrar los movimientos del día seleccionado
   PHP puso todos los movimientos del mes en data-eventos (JSON).
   Al tocar un día, buscamos esa fecha y armamos la lista.
   Usamos textContent (no innerHTML) para que lo que escribió el
   usuario nunca se interprete como código.
   ------------------------------------------------------------ */
function iniciarCalendario() {
    var calendario = document.getElementById('calendario');
    if (!calendario) {
        return; // esta página no tiene calendario
    }

    var eventos = JSON.parse(calendario.dataset.eventos); // { '2026-11-17': [ {...}, ... ] }
    var botonesDias = calendario.querySelectorAll('.dia');
    var titulo = document.getElementById('detalle-titulo');
    var lista = document.getElementById('detalle-lista');

    var etiquetas = { ingreso: 'Ingreso', gasto: 'Gasto', recurrente: 'Pago recurrente', tarjeta: 'Tarjeta' };

    // Convierte 1500 en "$1,500.00"
    function formatoDinero(numero) {
        return Number(numero).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' });
    }

    // Convierte "2026-11-17" en "17 de noviembre de 2026"
    function formatoFecha(fecha) {
        var d = new Date(fecha + 'T00:00:00');
        return d.toLocaleDateString('es-MX', { day: 'numeric', month: 'long', year: 'numeric' });
    }

    function mostrarDia(boton) {
        var fecha = boton.dataset.fecha;

        // Marcar el día seleccionado
        botonesDias.forEach(function (b) { b.classList.remove('seleccionado'); });
        boton.classList.add('seleccionado');

        titulo.textContent = formatoFecha(fecha);
        lista.textContent = ''; // vaciar la lista anterior

        var movimientos = eventos[fecha] || [];

        if (movimientos.length === 0) {
            var vacio = document.createElement('li');
            vacio.className = 'vacio';
            vacio.textContent = 'No hay movimientos este día.';
            lista.appendChild(vacio);
            return;
        }

        movimientos.forEach(function (m) {
            var li = document.createElement('li');
            li.className = 'mov mov-' + m.tipo;

            var izquierda = document.createElement('div');
            izquierda.textContent = m.nombre;
            if (m.pendiente) {
                var etiqueta = document.createElement('span');
                etiqueta.className = 'mov-pendiente';
                etiqueta.textContent = 'Pendiente';
                izquierda.appendChild(etiqueta);
            }
            var detalle = document.createElement('small');
            detalle.textContent = etiquetas[m.tipo] + ' · ' + m.detalle;
            izquierda.appendChild(detalle);

            var monto = document.createElement('span');
            monto.className = 'mov-monto ' + (m.tipo === 'ingreso' ? 'verde' : 'rojo');
            // Las fechas de corte y de pago de tarjetas no llevan monto
            monto.textContent = m.monto > 0 ? (m.tipo === 'ingreso' ? '+' : '-') + formatoDinero(m.monto) : '';

            li.appendChild(izquierda);
            li.appendChild(monto);
            lista.appendChild(li);
        });
    }

    // Cada día del mes responde al clic
    botonesDias.forEach(function (boton) {
        boton.addEventListener('click', function () {
            mostrarDia(boton);
        });
    });

    // Si el mes mostrado es el actual, dejamos seleccionado el día de hoy
    var hoy = calendario.querySelector('.dia.hoy');
    if (hoy) {
        mostrarDia(hoy);
    }
}


/* ------------------------------------------------------------
   5. Confirmar contraseña (registro y perfil)
   Si el campo "confirmar" no es igual a la contraseña, el navegador
   no deja enviar el formulario y muestra un aviso.
   (El servidor también lo valida: esto es solo una ayuda rápida.)
   ------------------------------------------------------------ */
function validarConfirmacion() {
    var confirmar = document.getElementById('confirmar');
    if (!confirmar) {
        return; // esta página no tiene ese campo
    }

    // La contraseña es "password" en el registro y "nueva" en el perfil
    var password = document.getElementById('password') || document.getElementById('nueva');
    if (!password) {
        return;
    }

    function comparar() {
        confirmar.setCustomValidity(
            confirmar.value !== password.value ? 'Las contraseñas no coinciden.' : ''
        );
    }

    password.addEventListener('input', comparar);
    confirmar.addEventListener('input', comparar);
}


/* ------------------------------------------------------------
   6. Formulario de tarjetas
   Las tarjetas de débito no tienen día de corte ni de pago:
   al elegir "Débito" ocultamos esos dos campos.
   ------------------------------------------------------------ */
function alternarCamposTarjeta() {
    var tipo = document.getElementById('tipo');
    var campos = document.getElementById('campos-credito');
    if (!tipo || !campos) {
        return; // esta página no es la de tarjetas
    }

    function actualizar() {
        campos.style.display = tipo.value === 'Crédito' ? 'block' : 'none';
    }

    tipo.addEventListener('change', actualizar);
    actualizar();
}
