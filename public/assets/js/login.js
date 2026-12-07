"use strict";
// Cambia solamente el tipo visual del campo: no altera la contraseña.
const campoClave = document.querySelector('#contrasena');
const botonClave = document.querySelector('#verClave');
if (campoClave && botonClave) {
  botonClave.addEventListener('click', () => {
    const mostrar = campoClave.type === 'password';
    campoClave.type = mostrar ? 'text' : 'password';
    botonClave.textContent = mostrar ? 'Ocultar' : 'Mostrar';
    botonClave.setAttribute('aria-pressed', String(mostrar));
    botonClave.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
  });
}
