package bo.umsa.stockcontrol;

import static org.junit.jupiter.api.Assertions.*;

import org.junit.jupiter.api.DisplayName;
import org.junit.jupiter.api.Test;
import org.junit.jupiter.params.ParameterizedTest;
import org.junit.jupiter.params.provider.CsvSource;

/** Un caso por camino independiente (V(G) = 5) más la tabla de valores límite para mínimo = 5. */
class VerificacionStockMinimoTest {

    private static void esperaEstado(EstadoStock e, ResultadoVerificacion r) {
        assertTrue(r.isValido());
        assertEquals(e, r.getEstado());
    }

    @Test @DisplayName("CP2-1 (camino 1): stock negativo")
    void camino1() {
        ResultadoVerificacion r = VerificacionStockMinimo.verificar(-1, 5);
        assertFalse(r.isValido());
        assertEquals("STOCK_INVALIDO", r.getCodigo());
        assertNull(r.getEstado());
    }

    @Test @DisplayName("CP2-2 (camino 2): stock mínimo negativo")
    void camino2() {
        ResultadoVerificacion r = VerificacionStockMinimo.verificar(3, -1);
        assertFalse(r.isValido());
        assertEquals("MINIMO_INVALIDO", r.getCodigo());
    }

    @Test @DisplayName("CP2-3 (camino 3): stock cero es AGOTADO")
    void camino3() { esperaEstado(EstadoStock.AGOTADO, VerificacionStockMinimo.verificar(0, 5)); }

    @Test @DisplayName("CP2-4 (camino 4): stock entre 1 y el mínimo es BAJO")
    void camino4() { esperaEstado(EstadoStock.BAJO, VerificacionStockMinimo.verificar(1, 5)); }

    @Test @DisplayName("CP2-5 (camino 5): stock mayor al mínimo es NORMAL")
    void camino5() { esperaEstado(EstadoStock.NORMAL, VerificacionStockMinimo.verificar(6, 5)); }

    @ParameterizedTest(name = "stock={0}, minimo=5 -> {1}")
    @DisplayName("Valores límite con mínimo = 5")
    @CsvSource({"0,AGOTADO", "1,BAJO", "4,BAJO", "5,BAJO", "6,NORMAL", "100,NORMAL"})
    void valoresLimite(int stock, EstadoStock esperado) {
        esperaEstado(esperado, VerificacionStockMinimo.verificar(stock, 5));
    }

    @Test @DisplayName("LIM: mínimo 0 con stock 0 es AGOTADO y con stock 1 es NORMAL")
    void minimoCero() {
        esperaEstado(EstadoStock.AGOTADO, VerificacionStockMinimo.verificar(0, 0));
        esperaEstado(EstadoStock.NORMAL, VerificacionStockMinimo.verificar(1, 0));
    }
}
