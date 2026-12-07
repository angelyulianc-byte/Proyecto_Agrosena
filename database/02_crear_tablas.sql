-- GUIA 02 / 12 - PROYECTO ADSO VENTAS, INVENTARIO Y FACTURACION
-- Ejecutar como adminadso, conectado a la base crud, UNA SOLA VEZ.
-- IMPORTANTE: las tablas se crean en orden según sus claves foráneas.
-- Ejecutar con psql -v ON_ERROR_STOP=1 -f ... para detenerse ante errores.
BEGIN;

-- 1. USUARIOS: personas autorizadas para utilizar la aplicación.
CREATE TABLE public.usuarios (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    correo VARCHAR(150) NOT NULL UNIQUE,
    contrasena_hash VARCHAR(255) NOT NULL,
    rol VARCHAR(20) NOT NULL DEFAULT 'vendedor',
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_usuarios_rol CHECK (rol IN ('administrador', 'vendedor')),
    CONSTRAINT ck_usuarios_nombre CHECK (btrim(nombre) <> '')
);

-- 2. CLIENTES: compradores a quienes se asocian las facturas.
CREATE TABLE public.clientes (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    documento VARCHAR(30) NOT NULL UNIQUE,
    nombre VARCHAR(120) NOT NULL,
    correo VARCHAR(150),
    telefono VARCHAR(30),
    direccion TEXT,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_clientes_documento CHECK (btrim(documento) <> ''),
    CONSTRAINT ck_clientes_nombre CHECK (btrim(nombre) <> '')
);

-- 3. PRODUCTOS: precio exacto y existencias no negativas.
CREATE TABLE public.productos (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL UNIQUE,
    nombre VARCHAR(120) NOT NULL,
    descripcion TEXT,
    precio NUMERIC(12,2) NOT NULL,
    stock INTEGER NOT NULL DEFAULT 0,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_productos_codigo CHECK (btrim(codigo) <> ''),
    CONSTRAINT ck_productos_nombre CHECK (btrim(nombre) <> ''),
    CONSTRAINT ck_productos_precio CHECK (precio > 0),
    CONSTRAINT ck_productos_stock CHECK (stock >= 0)
);

-- 4. FACTURAS: cada factura pertenece a un cliente y a un usuario.
CREATE TABLE public.facturas (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    numero VARCHAR(30) NOT NULL UNIQUE,
    cliente_id BIGINT NOT NULL,
    usuario_id BIGINT NOT NULL,
    fecha TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado VARCHAR(20) NOT NULL DEFAULT 'borrador',
    subtotal NUMERIC(14,2) NOT NULL DEFAULT 0,
    impuesto NUMERIC(14,2) NOT NULL DEFAULT 0,
    total NUMERIC(14,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_facturas_cliente FOREIGN KEY (cliente_id)
        REFERENCES public.clientes (id) ON DELETE RESTRICT,
    CONSTRAINT fk_facturas_usuario FOREIGN KEY (usuario_id)
        REFERENCES public.usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT ck_facturas_estado CHECK (estado IN ('borrador','emitida','anulada')),
    CONSTRAINT ck_facturas_subtotal CHECK (subtotal >= 0),
    CONSTRAINT ck_facturas_impuesto CHECK (impuesto >= 0),
    CONSTRAINT ck_facturas_total CHECK (total = subtotal + impuesto)
);

-- 5. DETALLE_FACTURA: productos y cantidades de cada factura.
-- La expresión GENERATED siempre calcula cantidad * precio_unitario.
CREATE TABLE public.detalle_factura (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    factura_id BIGINT NOT NULL,
    producto_id BIGINT NOT NULL,
    cantidad INTEGER NOT NULL,
    precio_unitario NUMERIC(12,2) NOT NULL,
    subtotal_linea NUMERIC(14,2) GENERATED ALWAYS AS
        (cantidad * precio_unitario) STORED,
    CONSTRAINT fk_detalle_factura FOREIGN KEY (factura_id)
        REFERENCES public.facturas (id) ON DELETE RESTRICT,
    CONSTRAINT fk_detalle_producto FOREIGN KEY (producto_id)
        REFERENCES public.productos (id) ON DELETE RESTRICT,
    CONSTRAINT uq_detalle_factura_producto UNIQUE (factura_id, producto_id),
    CONSTRAINT ck_detalle_cantidad CHECK (cantidad > 0),
    CONSTRAINT ck_detalle_precio CHECK (precio_unitario > 0)
);

-- 6. MOVIMIENTOS_INVENTARIO: entradas/salidas y su responsable.
CREATE TABLE public.movimientos_inventario (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    producto_id BIGINT NOT NULL,
    usuario_id BIGINT NOT NULL,
    factura_id BIGINT,
    tipo VARCHAR(10) NOT NULL,
    cantidad INTEGER NOT NULL,
    motivo TEXT NOT NULL,
    fecha TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mov_producto FOREIGN KEY (producto_id)
        REFERENCES public.productos (id) ON DELETE RESTRICT,
    CONSTRAINT fk_mov_usuario FOREIGN KEY (usuario_id)
        REFERENCES public.usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT fk_mov_factura FOREIGN KEY (factura_id)
        REFERENCES public.facturas (id) ON DELETE RESTRICT,
    CONSTRAINT ck_mov_tipo CHECK (tipo IN ('entrada','salida')),
    CONSTRAINT ck_mov_cantidad CHECK (cantidad > 0),
    CONSTRAINT ck_mov_motivo CHECK (btrim(motivo) <> '')
);

COMMIT;
