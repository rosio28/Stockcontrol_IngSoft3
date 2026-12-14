<?php
declare(strict_types=1);
namespace StockControl\Http;

/** Renderizador de plantillas PHP con layout común. */
final class Vista
{
    public function __construct(private readonly string $dir) {}

    public static function e(mixed $v): string
    {
        return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string,mixed> $datos */
    public function render(string $plantilla, array $datos = [], string $seccion = ''): string
    {
        $datos['seccion'] = $seccion;
        $contenido = $this->incluir($this->dir . '/' . $plantilla . '.php', $datos);
        return $this->incluir($this->dir . '/layout.php', $datos + ['contenido' => $contenido]);
    }

    /** @param array<string,mixed> $datos */
    private function incluir(string $archivo, array $datos): string
    {
        extract($datos, EXTR_SKIP);
        ob_start();
        try { require $archivo; } catch (\Throwable $e) { ob_end_clean(); throw $e; }
        return (string)ob_get_clean();
    }
}
