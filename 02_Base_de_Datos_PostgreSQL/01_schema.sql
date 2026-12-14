-- StockControl - Esquema PostgreSQL (INF-382, Proyecto 7)
-- Ejecutar: psql -h HOST -p PUERTO -U USUARIO -d BASE -f 01_schema.sql
BEGIN;

DROP TABLE IF EXISTS movimientos CASCADE;
DROP TABLE IF EXISTS usuarios CASCADE;
DROP TABLE IF EXISTS productos CASCADE;
DROP TABLE IF EXISTS categorias CASCADE;
DROP TABLE IF EXISTS configuracion CASCADE;

CREATE TABLE categorias (
    id_categoria SERIAL       PRIMARY KEY,
    nombre       VARCHAR(60)  NOT NULL,
    descripcion  VARCHAR(200),
    CONSTRAINT uq_categorias_nombre UNIQUE (nombre),
    CONSTRAINT ck_categorias_nombre CHECK (length(btrim(nombre)) > 0)
);

CREATE TABLE productos (
    id_producto     SERIAL        PRIMARY KEY,
    codigo          VARCHAR(30)   NOT NULL,
    nombre          VARCHAR(120)  NOT NULL,
    descripcion     VARCHAR(300),
    id_categoria    INTEGER       REFERENCES categorias(id_categoria) ON UPDATE CASCADE ON DELETE SET NULL,
    precio_unitario NUMERIC(10,2) NOT NULL DEFAULT 0,
    stock           INTEGER       NOT NULL DEFAULT 0,
    stock_minimo    INTEGER       NOT NULL DEFAULT 5,
    activo          BOOLEAN       NOT NULL DEFAULT TRUE,
    creado_en       TIMESTAMP     NOT NULL DEFAULT now(),
    actualizado_en  TIMESTAMP     NOT NULL DEFAULT now(),
    CONSTRAINT uq_productos_codigo UNIQUE (codigo),
    CONSTRAINT ck_productos_codigo CHECK (length(btrim(codigo)) > 0),
    CONSTRAINT ck_productos_nombre CHECK (length(btrim(nombre)) > 0),
    CONSTRAINT ck_productos_precio CHECK (precio_unitario >= 0),
    CONSTRAINT ck_productos_stock  CHECK (stock >= 0 AND stock <= 10000000),
    CONSTRAINT ck_productos_minimo CHECK (stock_minimo >= 0)
);
CREATE INDEX ix_productos_nombre    ON productos (lower(nombre));
CREATE INDEX ix_productos_categoria ON productos (id_categoria);

CREATE TABLE usuarios (
    id_usuario     SERIAL       PRIMARY KEY,
    nombre_usuario VARCHAR(30)  NOT NULL,
    nombre_completo VARCHAR(80) NOT NULL,
    rol            VARCHAR(15)  NOT NULL,
    clave_hash     VARCHAR(255) NOT NULL,
    activo         BOOLEAN      NOT NULL DEFAULT TRUE,
    creado         TIMESTAMP    NOT NULL DEFAULT now(),
    CONSTRAINT ck_usuario_rol    CHECK (rol IN ('ADMINISTRADOR','ENCARGADO')),
    CONSTRAINT ck_usuario_nombre CHECK (nombre_usuario ~ '^[a-z0-9._-]{3,30}$')
);
CREATE UNIQUE INDEX ux_usuarios_nombre ON usuarios (lower(nombre_usuario));

CREATE TABLE movimientos (
    id_movimiento    BIGSERIAL    PRIMARY KEY,
    id_producto      INTEGER      NOT NULL REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE RESTRICT,
    tipo             VARCHAR(10)  NOT NULL,
    cantidad         INTEGER      NOT NULL,
    stock_anterior   INTEGER      NOT NULL,
    stock_resultante INTEGER      NOT NULL,
    motivo           VARCHAR(200),
    fecha            TIMESTAMP    NOT NULL DEFAULT now(),
    id_usuario       INTEGER      REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT ck_mov_tipo      CHECK (tipo IN ('ENTRADA','SALIDA')),
    CONSTRAINT ck_mov_cantidad  CHECK (cantidad > 0),
    CONSTRAINT ck_mov_anterior  CHECK (stock_anterior >= 0),
    CONSTRAINT ck_mov_resultado CHECK (stock_resultante >= 0),
    CONSTRAINT ck_mov_coherencia CHECK (
        (tipo = 'ENTRADA' AND stock_resultante = stock_anterior + cantidad) OR
        (tipo = 'SALIDA'  AND stock_resultante = stock_anterior - cantidad))
);
CREATE INDEX ix_mov_producto ON movimientos (id_producto);
CREATE INDEX ix_mov_fecha    ON movimientos (fecha DESC);

CREATE TABLE configuracion (
    clave VARCHAR(40)  PRIMARY KEY,
    valor VARCHAR(200) NOT NULL,
    descripcion VARCHAR(200)
);
INSERT INTO configuracion (clave, valor, descripcion) VALUES
    ('stock_minimo_defecto', '5', 'Stock mínimo asignado a productos nuevos si no se indica otro');

COMMIT;
