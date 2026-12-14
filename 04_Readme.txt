
# StockControl

Sistema de control de inventario desarrollado como proyecto académico para la asignatura Ingeniería de Software III.

## Descripción

StockControl es un sistema orientado a la gestión y control de existencias de un almacén. Permite trabajar con el stock de los productos y registrar operaciones de entrada y salida, aplicando validaciones sobre las cantidades ingresadas.

El sistema contempla el uso por parte del encargado de almacén.

## Tecnologías utilizadas

- **PHP 8.2.12:** desarrollo del software.
- **PostgreSQL:** sistema gestor de base de datos.
- **HTML, CSS y JavaScript:** tecnologías utilizadas en la interfaz, según los archivos del proyecto.

## Estructura del proyecto

El proyecto está organizado en las siguientes carpetas principales:

```text
StockControl/
├── 01_Software_PHP/
│   ├── public/
│   └── config/
│
├── 02_Base_de_Datos_PostgreSQL/
│   ├── 01_schema.sql
│   └── 02_datos_demo.sql
│
└── StockControl_Documento_Proyecto_INF382_actualizado.docx
```

## Funcionalidades conocidas

- Consulta del stock de los productos.
- Registro de entradas de productos.
- Registro de salidas de productos.
- Validación de cantidades ingresadas.
- Validación para evitar salidas superiores al stock disponible.
- Manejo de cantidades enteras positivas.

## Requisitos para ejecutar el proyecto

- PHP 8.2 o superior.
- PostgreSQL.
- Git (opcional, para clonar el repositorio).

## Instalación y ejecución

### 1. Clonar el repositorio

```bash
git clone https://github.com/rosio28/Stockcontrol_IngSoft3.git
```

### 2. Ingresar a la carpeta

```bash
cd Stockcontrol_IngSoft3
```

### 3. Configurar la base de datos

Crear la base de datos PostgreSQL y configurar los datos de conexión en:

```text
01_Software_PHP/config/config.php
```

### 4. Ejecutar el esquema de la base de datos

Desde la carpeta principal del proyecto:

```bash
psql -h 127.0.0.1 -p 5432 -U stockcontrol -d stockcontrol -f "02_Base_de_Datos_PostgreSQL/01_schema.sql"
```

### 5. Cargar los datos de demostración

```bash
psql -h 127.0.0.1 -p 5432 -U stockcontrol -d stockcontrol -f "02_Base_de_Datos_PostgreSQL/02_datos_demo.sql"
```

### 6. Iniciar el servidor PHP

```bash
php -S 127.0.0.1:8088 -t 01_Software_PHP/public 01_Software_PHP/public/index.php
```

### 7. Abrir el sistema

Ingresar desde el navegador a:

```text
http://127.0.0.1:8088
```

## Base de datos

El proyecto utiliza PostgreSQL. Los archivos SQL se encuentran en:

```text
02_Base_de_Datos_PostgreSQL/
```

- `01_schema.sql`: estructura de la base de datos.
- `02_datos_demo.sql`: datos de demostración.

## Repositorio

[StockControl - GitHub](https://github.com/rosio28/Stockcontrol_IngSoft3)

---

**Proyecto académico — Ingeniería de Software III**
