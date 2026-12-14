<?php
declare(strict_types=1);
namespace StockControl\Tests\Soporte;

/** TestCase mínimo con nombres de aserción compatibles con PHPUnit (uso sin Composer). */
class CasoMinimo
{
    public ?string $esperada = null;
    public int $aserciones = 0;

    protected function setUp(): void {}
    protected function tearDown(): void {}
    public function __ejecutarSetUp(): void { $this->setUp(); }
    public function __ejecutarTearDown(): void { $this->tearDown(); }

    private function falla(string $m): never { throw new \AssertionError($m); }
    private function v(mixed $x): string { return var_export($x, true); }

    public function assertSame(mixed $e, mixed $a, string $m = ''): void { $this->aserciones++; if ($e !== $a) { $this->falla("$m esperado {$this->v($e)} pero fue {$this->v($a)}"); } }
    public function assertEquals(mixed $e, mixed $a, string $m = ''): void { $this->aserciones++; if ($e != $a) { $this->falla("$m esperado {$this->v($e)} pero fue {$this->v($a)}"); } }
    public function assertTrue(mixed $a, string $m = ''): void { $this->assertSame(true, $a, $m); }
    public function assertFalse(mixed $a, string $m = ''): void { $this->assertSame(false, $a, $m); }
    public function assertNull(mixed $a, string $m = ''): void { $this->assertSame(null, $a, $m); }
    public function assertNotNull(mixed $a, string $m = ''): void { $this->aserciones++; if ($a === null) { $this->falla("$m no debía ser null"); } }
    public function assertCount(int $n, array|\Countable $a, string $m = ''): void { $this->assertSame($n, count($a), $m); }
    public function assertGreaterThan(int|float $e, int|float $a, string $m = ''): void { $this->aserciones++; if (!($a > $e)) { $this->falla("$m $a no es mayor que $e"); } }
    public function assertLessThan(int|float $e, int|float $a, string $m = ''): void { $this->aserciones++; if (!($a < $e)) { $this->falla("$m $a no es menor que $e"); } }
    public function assertStringContainsString(string $n, string $h, string $m = ''): void { $this->aserciones++; if (!str_contains($h, $n)) { $this->falla("$m no contiene '$n'"); } }
    public function assertStringStartsWith(string $n, string $h, string $m = ''): void { $this->aserciones++; if (!str_starts_with($h, $n)) { $this->falla("$m no empieza con '$n'"); } }
    public function expectException(string $clase): void { $this->esperada = $clase; }
}
