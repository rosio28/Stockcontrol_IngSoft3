<?php
declare(strict_types=1);
namespace StockControl\Controlador;

use StockControl\Excepciones\StockControlException;
use StockControl\Excepciones\ValidacionException;
use StockControl\Http\Contenedor;
use StockControl\Http\Sesion;
use StockControl\Http\Vista;

/** Base de controladores: respuesta, redirecciones y protección CSRF. */
abstract class Controlador
{
    public function __construct(protected readonly Contenedor $c, protected readonly Vista $vista) {}

    /** @param array<string,mixed> $datos */
    protected function html(string $plantilla, array $datos, string $seccion): void
    {
        header('Content-Type: text/html; charset=UTF-8');
        echo $this->vista->render($plantilla, $datos, $seccion);
    }

    protected function redirigir(string $ruta): never
    {
        header('Location: ' . $ruta, true, 303);
        exit;
    }

    protected function exigirCsrf(): void
    {
        if (!Sesion::verificarToken($_POST['_token'] ?? null)) {
            http_response_code(419);
            echo $this->vista->render('error', ['titulo' => 'Solicitud no válida', 'mensaje' => 'El formulario expiró. Vuelva a intentarlo.'], '');
            exit;
        }
    }

    protected function csv(string $nombre, string $contenido): never
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        echo $contenido;
        exit;
    }

    /** @param array<string,mixed> $in @return array<string,string> */
    protected static function errores(\Throwable $e): array
    {
        return $e instanceof ValidacionException ? $e->errores : [];
    }

    protected static function esNegocio(\Throwable $e): bool { return $e instanceof StockControlException; }
}
