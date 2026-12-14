<?php
declare(strict_types=1);
namespace StockControl\Servicio;

use PDO;
use StockControl\Excepciones\ValidacionException;

final class ConfiguracionServicio
{
    public function __construct(private readonly PDO $pdo) {}

    public function stockMinimoDefecto(): int
    {
        $v = $this->pdo->query("SELECT valor FROM configuracion WHERE clave = 'stock_minimo_defecto'")->fetchColumn();
        return $v !== false && ctype_digit((string)$v) ? (int)$v : 5;
    }

    public function guardarStockMinimoDefecto(string $valor): void
    {
        $valor = trim($valor);
        if ($valor === '' || !ctype_digit($valor) || (int)$valor > CalculadoraStock::STOCK_MAXIMO) {
            throw new ValidacionException(['stock_minimo_defecto' => 'Ingrese un entero ≥ 0.']);
        }
        $st = $this->pdo->prepare("UPDATE configuracion SET valor = :v WHERE clave = 'stock_minimo_defecto'");
        $st->execute([':v' => (string)(int)$valor]);
    }
}
