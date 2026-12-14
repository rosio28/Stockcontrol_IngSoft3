package bo.umsa.stockcontrol;

/**
 * MÓDULO 1 (ENT-07) - Actualización de stock.
 *
 * Réplica académica en Java de CalculadoraStock::actualizarStock() del sistema PHP.
 * Se usa para el análisis de caja blanca y la complejidad ciclomática de McCabe.
 *
 * Reglas: cantidades positivas, sin stock negativo, sin salidas mayores al stock disponible
 * y sin superar el stock máximo permitido.
 */
public final class ActualizacionStock {

    public static final int STOCK_MAXIMO = 10_000_000;
    public static final String TIPO_ENTRADA = "ENTRADA";
    public static final String TIPO_SALIDA = "SALIDA";

    private ActualizacionStock() { }

    public static ResultadoActualizacion actualizarStock(int stockActual, String tipo, int cantidad) {
        if (stockActual < 0) {                                         // D1
            return ResultadoActualizacion.error("STOCK_ACTUAL_INVALIDO");
        }
        if (cantidad <= 0) {                                           // D2
            return ResultadoActualizacion.error("CANTIDAD_INVALIDA");
        }
        int nuevoStock;
        if (TIPO_ENTRADA.equals(tipo)) {                               // D3
            if (cantidad > STOCK_MAXIMO - stockActual) {               // D4
                return ResultadoActualizacion.error("STOCK_EXCEDIDO");
            }
            nuevoStock = stockActual + cantidad;
        } else if (TIPO_SALIDA.equals(tipo)) {                         // D5
            if (cantidad > stockActual) {                              // D6
                return ResultadoActualizacion.error("STOCK_INSUFICIENTE");
            }
            nuevoStock = stockActual - cantidad;
        } else {
            return ResultadoActualizacion.error("TIPO_INVALIDO");
        }
        return ResultadoActualizacion.ok(nuevoStock);
    }
}
