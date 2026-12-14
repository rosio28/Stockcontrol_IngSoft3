package bo.umsa.stockcontrol;

/**
 * MÓDULO 2 (ENT-08) - Verificación de stock mínimo.
 *
 * Réplica académica en Java de VerificadorStockMinimo::verificar() del sistema PHP.
 *
 *   stock = 0                  -> AGOTADO
 *   0 < stock <= stock_minimo  -> BAJO     (el valor igual al mínimo es BAJO)
 *   stock > stock_minimo       -> NORMAL
 */
public final class VerificacionStockMinimo {

    private VerificacionStockMinimo() { }

    public static ResultadoVerificacion verificar(int stock, int stockMinimo) {
        if (stock < 0) {                                               // D1
            return ResultadoVerificacion.error("STOCK_INVALIDO");
        }
        if (stockMinimo < 0) {                                         // D2
            return ResultadoVerificacion.error("MINIMO_INVALIDO");
        }
        if (stock == 0) {                                              // D3
            return ResultadoVerificacion.estado(EstadoStock.AGOTADO);
        }
        if (stock <= stockMinimo) {                                    // D4
            return ResultadoVerificacion.estado(EstadoStock.BAJO);
        }
        return ResultadoVerificacion.estado(EstadoStock.NORMAL);
    }
}
