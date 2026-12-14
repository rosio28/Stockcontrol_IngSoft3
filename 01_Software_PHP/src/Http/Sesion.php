<?php
declare(strict_types=1);
namespace StockControl\Http;

/** Sesión: mensajes flash y token CSRF. */
final class Sesion
{
    private static ?\StockControl\Dominio\Usuario $actual = null;

    public static function usuario(): ?\StockControl\Dominio\Usuario { return self::$actual; }
    public static function fijarUsuario(?\StockControl\Dominio\Usuario $u): void { self::$actual = $u; }
    public static function idSesion(): ?int { return isset($_SESSION['id_usuario']) ? (int)$_SESSION['id_usuario'] : null; }

    /** Inicia sesión de usuario: regenera el identificador (evita fijación de sesión). */
    public static function entrar(\StockControl\Dominio\Usuario $u): void
    {
        session_regenerate_id(true);
        $_SESSION['id_usuario'] = $u->id;
        self::$actual = $u;
    }

    public static function salir(): void
    {
        self::$actual = null;
        unset($_SESSION['id_usuario']);
        session_regenerate_id(true);
    }

    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
            @session_start();
        }
    }

    public static function flash(string $tipo, string $mensaje): void { $_SESSION['flash'][] = [$tipo, $mensaje]; }

    /** @return list<array{0:string,1:string}> */
    public static function tomarFlash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

    public static function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
    }

    public static function verificarToken(?string $t): bool
    {
        return is_string($t) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
    }
}
