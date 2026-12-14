<?php
declare(strict_types=1);
namespace StockControl\Http;

use StockControl\Controlador\{CategoriaControlador, AlertaControlador, AutenticacionControlador, UsuarioControlador, ApiControlador, ConfiguracionControlador, HistorialControlador, MovimientoControlador, PanelControlador, ProductoControlador, ReporteControlador};
use StockControl\Dominio\Rol;
use StockControl\Excepciones\ProductoNoEncontradoException;

/** Enrutador y manejo central de errores. Mide el tiempo de respuesta (REQ-NF02). */
final class Aplicacion
{
    /** Niveles de acceso: PUBLICA sin sesión; AUTENTICADA cualquier rol; ADMIN solo administrador. */
    public const PUBLICA = 'P', AUTENTICADA = 'A', ADMIN = 'ADM';

    /** @var list<array{0:string,1:string,2:class-string,3:string}> */
    private array $rutas;

    /** @param array<string,mixed> $cfg */
    public function __construct(private readonly array $cfg, private readonly ?Contenedor $inyectado = null)
    {
        $this->rutas = [
            ['GET',  '#^/$#',                         PanelControlador::class,         'index', self::AUTENTICADA],
            ['GET',  '#^/productos$#',                ProductoControlador::class,      'listar', self::AUTENTICADA],
            ['GET',  '#^/productos/nuevo$#',          ProductoControlador::class,      'nuevo', self::AUTENTICADA],
            ['POST', '#^/productos$#',                ProductoControlador::class,      'crear', self::AUTENTICADA],
            ['GET',  '#^/productos/(\d+)/editar$#',   ProductoControlador::class,      'editar', self::AUTENTICADA],
            ['POST', '#^/productos/(\d+)$#',          ProductoControlador::class,      'actualizar', self::AUTENTICADA],
            ['POST', '#^/productos/(\d+)/estado$#',   ProductoControlador::class,      'cambiarEstado', self::AUTENTICADA],
            ['GET',  '#^/movimientos/nuevo$#',        MovimientoControlador::class,    'nuevo', self::AUTENTICADA],
            ['POST', '#^/movimientos$#',              MovimientoControlador::class,    'registrar', self::AUTENTICADA],
            ['GET',  '#^/alertas$#',                  AlertaControlador::class,        'index', self::AUTENTICADA],
            ['GET',  '#^/historial$#',                HistorialControlador::class,     'index', self::AUTENTICADA],
            ['GET',  '#^/historial/exportar$#',       HistorialControlador::class,     'exportar', self::AUTENTICADA],
            ['GET',  '#^/reportes$#',                 ReporteControlador::class,       'index', self::AUTENTICADA],
            ['GET',  '#^/reportes/inventario\.csv$#', ReporteControlador::class,       'inventarioCsv', self::AUTENTICADA],
            ['GET',  '#^/configuracion$#',            ConfiguracionControlador::class, 'index', self::ADMIN],
            ['POST', '#^/configuracion/stock-minimo$#', ConfiguracionControlador::class, 'guardarMinimo', self::ADMIN],
            ['POST', '#^/configuracion/categorias$#', ConfiguracionControlador::class, 'crearCategoria', self::ADMIN],
            ['POST', '#^/configuracion/respaldos$#',  ConfiguracionControlador::class, 'crearRespaldo', self::ADMIN],
            ['POST', '#^/configuracion/restaurar$#',  ConfiguracionControlador::class, 'restaurar', self::ADMIN],
            ['GET',  '#^/api/existencias$#',          ApiControlador::class,           'existencias', self::AUTENTICADA],
            ['GET',  '#^/login$#',                    AutenticacionControlador::class, 'formulario', self::PUBLICA],
            ['POST', '#^/login$#',                    AutenticacionControlador::class, 'ingresar', self::PUBLICA],
            ['POST', '#^/logout$#',                   AutenticacionControlador::class, 'salir', self::AUTENTICADA],
            ['GET',  '#^/cuenta$#',                   AutenticacionControlador::class, 'cuenta', self::AUTENTICADA],
            ['POST', '#^/cuenta/clave$#',             AutenticacionControlador::class, 'cambiarClave', self::AUTENTICADA],
            ['GET',  '#^/usuarios$#',                 UsuarioControlador::class,       'listar', self::ADMIN],
            ['GET',  '#^/usuarios/nuevo$#',           UsuarioControlador::class,       'nuevo', self::ADMIN],
            ['POST', '#^/usuarios$#',                 UsuarioControlador::class,       'crear', self::ADMIN],
            ['GET',  '#^/usuarios/(\d+)/editar$#',    UsuarioControlador::class,       'editar', self::ADMIN],
            ['POST', '#^/usuarios/(\d+)$#',           UsuarioControlador::class,       'actualizar', self::ADMIN],
            ['POST', '#^/usuarios/(\d+)/estado$#',    UsuarioControlador::class,       'cambiarEstado', self::ADMIN],
            ['POST', '#^/usuarios/(\d+)/eliminar$#',  UsuarioControlador::class,       'eliminar', self::ADMIN],
            ['POST', '#^/productos/(\d+)/eliminar$#', ProductoControlador::class,      'eliminar', self::ADMIN],
            ['GET',  '#^/categorias$#',               CategoriaControlador::class,     'listar', self::ADMIN],
            ['GET',  '#^/categorias/nuevo$#',         CategoriaControlador::class,     'nuevo', self::ADMIN],
            ['POST', '#^/categorias$#',               CategoriaControlador::class,     'crear', self::ADMIN],
            ['GET',  '#^/categorias/(\d+)/editar$#',  CategoriaControlador::class,     'editar', self::ADMIN],
            ['POST', '#^/categorias/(\d+)$#',         CategoriaControlador::class,     'actualizar', self::ADMIN],
            ['POST', '#^/categorias/(\d+)/eliminar$#', CategoriaControlador::class,    'eliminar', self::ADMIN],
        ];
    }

    public function ejecutar(string $metodo, string $ruta): void
    {
        $t0 = hrtime(true);
        date_default_timezone_set($this->cfg['app']['zona_horaria']);
        Sesion::iniciar();
        $vista = new Vista(dirname(__DIR__, 2) . '/vistas');
        ob_start();
        try {
            $this->despachar($metodo, $ruta, $vista);
        } catch (ProductoNoEncontradoException) {
            ob_clean(); http_response_code(404);
            echo $vista->render('error', ['titulo' => 'No encontrado', 'mensaje' => 'El recurso solicitado no existe.'], '');
        } catch (\Throwable $e) {
            ob_clean(); http_response_code(500);
            error_log('[StockControl] ' . $e);
            echo $vista->render('error', ['titulo' => 'Error del sistema', 'mensaje' => 'Ocurrió un error inesperado. La operación no se completó y los datos no fueron alterados.'], '');
        }
        $ms = (hrtime(true) - $t0) / 1e6;
        if (!headers_sent()) { header(sprintf('X-Response-Time-ms: %.2f', $ms)); }
        ob_end_flush();
    }

    /**
     * Control de acceso (autenticación + autorización por rol). Devuelve false si ya respondió (redirección, 401 o 403).
     * La cuenta se vuelve a leer de la base en cada solicitud: si fue desactivada, la sesión deja de ser válida.
     */
    private function autorizar(string $nivel, Contenedor $cont, Vista $vista, string $ruta): bool
    {
        $u = null;
        if (($id = Sesion::idSesion()) !== null) {
            $u = $cont->usuarios->obtener($id);
            if ($u === null || !$u->activo) { Sesion::salir(); $u = null; }
        }
        Sesion::fijarUsuario($u);
        if ($nivel === self::PUBLICA) { return true; }
        if ($u === null) {
            if (str_starts_with($ruta, '/api/')) {
                http_response_code(401); header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['error' => 'No autenticado']);
            } else {
                header('Location: /login', true, 303);
            }
            return false;
        }
        if ($nivel === self::ADMIN && $u->rol !== Rol::ADMINISTRADOR) {
            http_response_code(403);
            echo $vista->render('error', ['titulo' => 'Acceso denegado', 'mensaje' => 'Su rol (' . $u->rol->etiqueta() . ') no tiene permiso para esta función.'], '');
            return false;
        }
        return true;
    }

    private function despachar(string $metodo, string $ruta, Vista $vista): void
    {
        $ruta = '/' . trim(parse_url($ruta, PHP_URL_PATH) ?: '/', '/');
        $rutaExiste = false;
        foreach ($this->rutas as [$m, $patron, $clase, $accion, $nivel]) {
            if (!preg_match($patron, $ruta, $coinc)) { continue; }
            $rutaExiste = true;
            if ($m !== $metodo) { continue; }
            $cont = $this->inyectado ?? new Contenedor($this->cfg);
            if (!$this->autorizar($nivel, $cont, $vista, $ruta)) { return; }
            $c = new $clase($cont, $vista);
            $c->$accion(...array_map('intval', array_slice($coinc, 1)));
            return;
        }
        http_response_code($rutaExiste ? 405 : 404);
        echo $vista->render('error', ['titulo' => $rutaExiste ? 'Método no permitido' : 'Página no encontrada', 'mensaje' => 'La dirección solicitada no es válida.'], '');
    }
}
