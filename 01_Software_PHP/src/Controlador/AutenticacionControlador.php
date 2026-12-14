<?php
declare(strict_types=1);
namespace StockControl\Controlador;

use StockControl\Excepciones\StockControlException;
use StockControl\Http\Sesion;

/** Inicio y cierre de sesión, y cambio de la contraseña propia. */
final class AutenticacionControlador extends Controlador
{
    public function formulario(): void
    {
        if (Sesion::usuario() !== null) { $this->redirigir('/'); }
        $this->pantallaLogin('', null);
    }

    public function ingresar(): void
    {
        $this->exigirCsrf();
        $nombre = trim((string)($_POST['nombre_usuario'] ?? ''));
        $u = $this->c->usuarios->autenticar($nombre, (string)($_POST['clave'] ?? ''));
        if ($u === null) {
            http_response_code(401);
            $this->pantallaLogin($nombre, 'Usuario o contraseña incorrectos, o cuenta desactivada.');
            return;
        }
        Sesion::entrar($u);
        Sesion::flash('ok', 'Bienvenido, ' . $u->nombreCompleto . ' (' . $u->rol->etiqueta() . ').');
        $this->redirigir('/');
    }

    public function salir(): void
    {
        $this->exigirCsrf();
        Sesion::salir();
        Sesion::flash('ok', 'Sesión cerrada.');
        $this->redirigir('/login');
    }

    public function cuenta(): void { $this->vistaCuenta([]); }

    public function cambiarClave(): void
    {
        $this->exigirCsrf();
        try {
            $this->c->usuarios->cambiarClavePropia(Sesion::usuario()->id, (string)($_POST['actual'] ?? ''), (string)($_POST['nueva'] ?? ''), (string)($_POST['nueva2'] ?? ''));
            Sesion::flash('ok', 'Contraseña actualizada.');
            $this->redirigir('/cuenta');
        } catch (StockControlException $e) {
            $this->vistaCuenta(self::errores($e) ?: ['_' => $e->getMessage()]);
        }
    }

    /** @param array<string,string> $errores */
    private function vistaCuenta(array $errores): void
    {
        $this->html('cuenta/index', ['errores' => $errores, 'u' => Sesion::usuario()], 'cuenta');
    }

    private function pantallaLogin(string $nombre, ?string $error): void
    {
        header('Content-Type: text/html; charset=UTF-8');
        echo $this->vista->render('login', ['nombre' => $nombre, 'error' => $error, 'sinMenu' => true,
            'demo' => $this->c->usuarios->listar()], '');
    }
}
