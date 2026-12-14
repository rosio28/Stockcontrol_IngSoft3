package bo.umsa.stockcontrol;

import static org.junit.jupiter.api.Assertions.*;

import org.junit.jupiter.api.DisplayName;
import org.junit.jupiter.api.Test;

/** Un caso de prueba por cada camino independiente (V(G) = 7) más valores límite. */
class ActualizacionStockTest {

    private static void esperaError(String codigo, ResultadoActualizacion r) {
        assertFalse(r.isValido());
        assertEquals(codigo, r.getCodigo());
    }

    private static void esperaOk(int nuevo, ResultadoActualizacion r) {
        assertTrue(r.isValido());
        assertEquals(nuevo, r.getNuevoStock());
    }

    @Test @DisplayName("CP1-1 (camino 1): stock actual negativo")
    void camino1() { esperaError("STOCK_ACTUAL_INVALIDO", ActualizacionStock.actualizarStock(-1, "ENTRADA", 5)); }

    @Test @DisplayName("CP1-2 (camino 2): cantidad no positiva")
    void camino2() { esperaError("CANTIDAD_INVALIDA", ActualizacionStock.actualizarStock(10, "ENTRADA", 0)); }

    @Test @DisplayName("CP1-3 (camino 3): entrada que excede el stock máximo")
    void camino3() { esperaError("STOCK_EXCEDIDO", ActualizacionStock.actualizarStock(ActualizacionStock.STOCK_MAXIMO, "ENTRADA", 1)); }

    @Test @DisplayName("CP1-4 (camino 4): entrada válida")
    void camino4() { esperaOk(15, ActualizacionStock.actualizarStock(10, "ENTRADA", 5)); }

    @Test @DisplayName("CP1-5 (camino 5): salida mayor al stock disponible")
    void camino5() { esperaError("STOCK_INSUFICIENTE", ActualizacionStock.actualizarStock(10, "SALIDA", 11)); }

    @Test @DisplayName("CP1-6 (camino 6): salida válida")
    void camino6() { esperaOk(6, ActualizacionStock.actualizarStock(10, "SALIDA", 4)); }

    @Test @DisplayName("CP1-7 (camino 7): tipo de movimiento inválido")
    void camino7() { esperaError("TIPO_INVALIDO", ActualizacionStock.actualizarStock(10, "AJUSTE", 1)); }

    // ---- Valores límite y robustez (complementan la cobertura de condiciones)
    @Test @DisplayName("LIM-1: salida exacta deja stock en cero")
    void salidaExacta() { esperaOk(0, ActualizacionStock.actualizarStock(10, "SALIDA", 10)); }

    @Test @DisplayName("LIM-2: entrada que llega justo al máximo")
    void entradaHastaMaximo() { esperaOk(ActualizacionStock.STOCK_MAXIMO, ActualizacionStock.actualizarStock(ActualizacionStock.STOCK_MAXIMO - 1, "ENTRADA", 1)); }

    @Test @DisplayName("LIM-3: stock actual 0 con entrada de 1")
    void entradaDesdeCero() { esperaOk(1, ActualizacionStock.actualizarStock(0, "ENTRADA", 1)); }

    @Test @DisplayName("LIM-4: stock actual 0 con salida de 1")
    void salidaDesdeCero() { esperaError("STOCK_INSUFICIENTE", ActualizacionStock.actualizarStock(0, "SALIDA", 1)); }

    @Test @DisplayName("ROB-1: tipo nulo se rechaza sin excepción")
    void tipoNulo() { esperaError("TIPO_INVALIDO", ActualizacionStock.actualizarStock(10, null, 1)); }

    @Test @DisplayName("ROB-2: tipo en minúsculas es inválido (coincide con el PHP)")
    void tipoMinusculas() { esperaError("TIPO_INVALIDO", ActualizacionStock.actualizarStock(10, "entrada", 1)); }

    @Test @DisplayName("ROB-3: entrada con stock actual por encima del máximo se rechaza")
    void stockActualSobreMaximo() { esperaError("STOCK_EXCEDIDO", ActualizacionStock.actualizarStock(ActualizacionStock.STOCK_MAXIMO + 5, "ENTRADA", 1)); }
}
