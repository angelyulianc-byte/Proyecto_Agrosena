# Retos, pruebas y evidencias - Guía 09

## Secuencia de laboratorio
1. Buscar un cliente activo por nombre y por documento.
2. Seleccionar el cliente y tomar captura del recuadro de confirmación.
3. Buscar un producto por código y otro por nombre.
4. Agregar 2 productos con stock disponible.
5. Aumentar la cantidad del primero y observar el total.
6. Intentar superar el stock y anotar la validación.
7. Intentar añadir dos veces el mismo producto.
8. Quitar uno y comprobar el nuevo subtotal.
9. Ver el JSON preliminar e identificar cliente_id, producto_id y cantidad.
10. Abrir psql: comprobar que el número de filas de facturas y detalle_factura no cambió.

## Desafíos autónomos
- Cambiar la etiqueta de estado sin alterar la lógica de cálculo.
- Crear un botón opcional que restablezca solo las cantidades a 1.
- Investigar cómo presentar miles y decimales usando Intl.NumberFormat.
- Explicar por qué no deben enviarse precios como valores confiables desde el navegador.
- Describir qué hará la transacción de la Guía 10 cuando se produzca falta de stock.

## Lista de chequeo (logrado / en proceso)
- Inicio de sesión requerido.
- Listas cargadas con fetch() y errores manejados.
- Buscador funcionando sin recarga.
- Datos insertados en el DOM con textContent, sin innerHTML.
- Cantidades enteras válidas y nunca superiores a stock.
- Totales calculados correctamente en centavos.
- JSON preliminar sin contraseña, documento ni valores de precio autoritativos.
- Facturas no guardadas en la base en esta guía.
