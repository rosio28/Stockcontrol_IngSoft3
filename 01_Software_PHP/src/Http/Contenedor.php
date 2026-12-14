<?php
declare(strict_types=1);
namespace StockControl\Http;

use PDO;
use StockControl\Config\Database;
use StockControl\Repositorio\{CategoriaRepositorio, MovimientoRepositorio, ProductoRepositorio, UsuarioRepositorio};
use StockControl\Servicio\{AlertaServicio, CategoriaServicio, ConfiguracionServicio, MovimientoServicio, ProductoServicio, ReporteServicio, RespaldoServicio, UsuarioServicio};

/** Ensamblado manual de dependencias (sin framework, principio KISS). */
final class Contenedor
{
    public readonly PDO $pdo;
    public readonly ProductoServicio $productos;
    public readonly MovimientoServicio $movimientos;
    public readonly AlertaServicio $alertas;
    public readonly ReporteServicio $reportes;
    public readonly ConfiguracionServicio $configuracion;
    public readonly RespaldoServicio $respaldos;
    public readonly UsuarioServicio $usuarios;
    public readonly CategoriaServicio $categorias;

    /** @param array<string,mixed> $cfg */
    public function __construct(array $cfg, ?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::conectar($cfg['db']);
        $pr = new ProductoRepositorio($this->pdo);
        $mr = new MovimientoRepositorio($this->pdo);
        $cr = new CategoriaRepositorio($this->pdo);
        $this->productos     = new ProductoServicio($this->pdo, $pr, $mr, $cr);
        $this->movimientos   = new MovimientoServicio($this->pdo, $pr, $mr);
        $this->alertas       = new AlertaServicio($pr);
        $this->reportes      = new ReporteServicio($pr, $mr);
        $this->configuracion = new ConfiguracionServicio($this->pdo);
        $this->usuarios      = new UsuarioServicio(new UsuarioRepositorio($this->pdo));
        $this->categorias    = new CategoriaServicio($cr);
        $this->respaldos     = new RespaldoServicio($this->pdo, $cfg['app']['dir_respaldos']);
    }
}
