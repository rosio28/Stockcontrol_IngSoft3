<?php
declare(strict_types=1);
namespace StockControl\Servicio;

use StockControl\Dominio\{Rol, Usuario};
use StockControl\Excepciones\{StockControlException, ValidacionException};
use StockControl\Repositorio\UsuarioRepositorio;

/** Autenticación, gestión de usuarios y cambio de contraseña (control de acceso por rol). */
final class UsuarioServicio
{
    public const CLAVE_MINIMA = 6;

    public function __construct(private readonly UsuarioRepositorio $usuarios) {}

    /** Devuelve el usuario si las credenciales son correctas y la cuenta está activa; null en otro caso (mensaje único: no revela cuál dato falló). */
    public function autenticar(string $nombre, string $clave): ?Usuario
    {
        $u = $this->usuarios->buscarPorNombre(trim($nombre));
        // Se verifica siempre contra un hash para no distinguir por tiempo entre usuario inexistente y clave errónea.
        $hash = $u?->claveHash ?? '$2y$10$abcdefghijklmnopqrstuuAbCdEfGhIjKlMnOpQrStUvWxYzAbCdE';
        $ok = password_verify($clave, $hash);
        return ($u !== null && $ok && $u->activo) ? $u : null;
    }

    public function obtener(int $id): ?Usuario { return $this->usuarios->buscarPorId($id); }

    /** @return list<Usuario> */
    public function listar(): array { return $this->usuarios->listar(); }

    /** @param array<string,mixed> $d nombre_usuario, nombre_completo, rol, clave, clave2 */
    public function crear(array $d): int
    {
        $e = [];
        $nombre = trim((string)($d['nombre_usuario'] ?? ''));
        $completo = trim((string)($d['nombre_completo'] ?? ''));
        $rol = (string)($d['rol'] ?? '');
        $clave = (string)($d['clave'] ?? '');
        if (!preg_match('/^[a-z0-9._-]{3,30}$/', $nombre)) { $e['nombre_usuario'] = 'Use de 3 a 30 caracteres: minúsculas, números, punto, guion o guion bajo.'; }
        if ($completo === '' || mb_strlen($completo) > 80) { $e['nombre_completo'] = 'Ingrese el nombre completo (máximo 80 caracteres).'; }
        if (Rol::tryFrom($rol) === null) { $e['rol'] = 'Seleccione un rol válido.'; }
        $e += $this->validarClave($clave, (string)($d['clave2'] ?? ''));
        if (!isset($e['nombre_usuario']) && $this->usuarios->buscarPorNombre($nombre) !== null) { $e['nombre_usuario'] = 'Ya existe un usuario con ese nombre.'; }
        if ($e) { throw new ValidacionException($e); }
        return $this->usuarios->insertar($nombre, $completo, $rol, password_hash($clave, PASSWORD_DEFAULT));
    }

    /**
     * Edita nombre, rol, estado y (opcional) restablece la contraseña.
     * Reglas: nadie puede quitarse a sí mismo el rol de administrador ni desactivarse; siempre debe quedar un administrador activo.
     * @param array<string,mixed> $d
     */
    public function editar(int $id, array $d, int $idActor): void
    {
        $u = $this->usuarios->buscarPorId($id) ?? throw new StockControlException('El usuario no existe.');
        $e = [];
        $completo = trim((string)($d['nombre_completo'] ?? ''));
        $rol = Rol::tryFrom((string)($d['rol'] ?? ''));
        $activo = !empty($d['activo']);
        $clave = (string)($d['clave'] ?? '');
        if ($completo === '' || mb_strlen($completo) > 80) { $e['nombre_completo'] = 'Ingrese el nombre completo (máximo 80 caracteres).'; }
        if ($rol === null) { $e['rol'] = 'Seleccione un rol válido.'; }
        if ($clave !== '') { $e += $this->validarClave($clave, (string)($d['clave2'] ?? '')); }
        if ($e) { throw new ValidacionException($e); }
        $this->protegerAdministradores($u, $rol, $activo, $idActor);
        $this->usuarios->actualizar($id, $completo, $rol->value, $activo);
        if ($clave !== '') { $this->usuarios->cambiarClave($id, password_hash($clave, PASSWORD_DEFAULT)); }
    }

    public function cambiarEstado(int $id, bool $activo, int $idActor): void
    {
        $u = $this->usuarios->buscarPorId($id) ?? throw new StockControlException('El usuario no existe.');
        $this->protegerAdministradores($u, $u->rol, $activo, $idActor);
        $this->usuarios->actualizar($id, $u->nombreCompleto, $u->rol->value, $activo);
    }

    /** Elimina un usuario sin historial; si ya operó, debe desactivarse. */
    public function eliminar(int $id, int $idActor): void
    {
        $u = $this->usuarios->buscarPorId($id) ?? throw new StockControlException('El usuario no existe.');
        if ($id === $idActor) { throw new StockControlException('No puede eliminar su propia cuenta.'); }
        if ($u->rol === Rol::ADMINISTRADOR && $u->activo && $this->usuarios->contarAdministradoresActivos() <= 1) {
            throw new StockControlException('Debe existir al menos un administrador activo.');
        }
        if ($this->usuarios->contarMovimientos($id) > 0) {
            throw new StockControlException('No se puede eliminar: el usuario registró movimientos. Desactívelo para conservar el historial.');
        }
        $this->usuarios->eliminar($id);
    }

    /** Cambio de contraseña por el propio usuario. */
    public function cambiarClavePropia(int $id, string $actual, string $nueva, string $nueva2): void
    {
        $u = $this->usuarios->buscarPorId($id) ?? throw new StockControlException('El usuario no existe.');
        $e = [];
        if (!password_verify($actual, (string)$u->claveHash)) { $e['actual'] = 'La contraseña actual no es correcta.'; }
        $e += $this->validarClave($nueva, $nueva2, 'nueva', 'nueva2');
        if ($e) { throw new ValidacionException($e); }
        $this->usuarios->cambiarClave($id, password_hash($nueva, PASSWORD_DEFAULT));
    }

    /** @return array<string,string> */
    private function validarClave(string $c, string $c2, string $campo = 'clave', string $campo2 = 'clave2'): array
    {
        $e = [];
        if (mb_strlen($c) < self::CLAVE_MINIMA || mb_strlen($c) > 72) { $e[$campo] = 'La contraseña debe tener entre ' . self::CLAVE_MINIMA . ' y 72 caracteres.'; }
        elseif ($c !== $c2) { $e[$campo2] = 'La confirmación no coincide con la contraseña.'; }
        return $e;
    }

    private function protegerAdministradores(Usuario $u, ?Rol $nuevoRol, bool $nuevoActivo, int $idActor): void
    {
        if ($u->id === $idActor && (!$nuevoActivo || $nuevoRol !== Rol::ADMINISTRADOR)) {
            throw new StockControlException('No puede desactivar su propia cuenta ni quitarse el rol de administrador.');
        }
        $dejaDeSerAdminActivo = $u->rol === Rol::ADMINISTRADOR && $u->activo && (!$nuevoActivo || $nuevoRol !== Rol::ADMINISTRADOR);
        if ($dejaDeSerAdminActivo && $this->usuarios->contarAdministradoresActivos() <= 1) {
            throw new StockControlException('Debe existir al menos un administrador activo.');
        }
    }
}
