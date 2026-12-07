"use strict";
// Guía 09: lógica pura que puede probarse también con Node.js.
// Nunca usamos decimales de coma flotante para sumar dinero: usamos centavos.
(function (raiz) {
  const MAX_LINEAS = 20;
  const MAX_CANTIDAD = 99;

  function centavos(valor) {
    const texto = String(valor);
    if (!/^\d{1,10}(?:\.\d{1,2})?$/.test(texto)) {
      throw new RangeError('El precio debe tener como máximo dos decimales.');
    }
    const [entero, decimales = ''] = texto.split('.');
    const resultado = Number(entero) * 100 + Number(decimales.padEnd(2, '0'));
    if (!Number.isSafeInteger(resultado) || resultado <= 0) {
      throw new RangeError('El precio debe ser positivo y seguro.');
    }
    return resultado;
  }

  function cantidadValida(valor, stock) {
    const texto = String(valor);
    const unidades = Number(texto);
    if (!/^[1-9]\d*$/.test(texto) || !Number.isSafeInteger(unidades) ||
        !Number.isSafeInteger(stock) || stock < 1 ||
        unidades > stock || unidades > MAX_CANTIDAD) {
      throw new RangeError('La cantidad debe estar entre 1 y el stock, con máximo 99.');
    }
    return unidades;
  }

  function calcular(lineas) {
    if (!Array.isArray(lineas) || lineas.length > MAX_LINEAS) {
      throw new RangeError('Superaste el máximo de 20 productos diferentes.');
    }
    let subtotal = 0;
    const detalles = lineas.map((linea) => {
      const cantidad = cantidadValida(linea.cantidad, linea.stock);
      const valor = centavos(linea.precio);
      const importe = valor * cantidad;
      if (!Number.isSafeInteger(importe)) throw new RangeError('Importe fuera de rango.');
      subtotal += importe;
      if (!Number.isSafeInteger(subtotal)) throw new RangeError('Total fuera de rango.');
      return { id: linea.id, cantidad, subtotalCentavos: importe };
    });
    return { detalles, subtotalCentavos: subtotal, impuestoCentavos: 0, totalCentavos: subtotal };
  }

  function formatoPesos(cantidadCentavos) {
    if (!Number.isSafeInteger(cantidadCentavos) || cantidadCentavos < 0) {
      throw new RangeError('Importe inválido.');
    }
    return new Intl.NumberFormat('es-CO', {
      style: 'currency', currency: 'COP', minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }).format(cantidadCentavos / 100);
  }

  const api = Object.freeze({ centavos, cantidadValida, calcular, formatoPesos, MAX_LINEAS, MAX_CANTIDAD });
  raiz.ADSOFacturacion = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
})(typeof window !== 'undefined' ? window : globalThis);
