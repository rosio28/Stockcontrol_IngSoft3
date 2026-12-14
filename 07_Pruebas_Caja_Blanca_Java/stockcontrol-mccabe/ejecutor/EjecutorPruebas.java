package bo.umsa.stockcontrol;

import java.util.ArrayList;
import java.util.List;

/**
 * Ejecutor SIN dependencias externas (solo JDK) con los mismos casos que los tests JUnit 5.
 * Permite ejecutar la evidencia cuando Maven Central no está accesible.
 * Uso: javac -d out src/main/java/.../*.java ejecutor/EjecutorPruebas.java && java -cp out bo.umsa.stockcontrol.EjecutorPruebas
 */
public final class EjecutorPruebas {
    private static boolean soloCaminos;
    private static boolean omitir(String id) { return soloCaminos && !id.startsWith("CP"); }
    private static int total, ok;
    private static final List<String> fallos = new ArrayList<>();

    private static void m1(String id, String camino, int stock, String tipo, int cant, boolean valido, String codigo, int nuevo) {
        if (omitir(id)) { return; }
        ResultadoActualizacion r = ActualizacionStock.actualizarStock(stock, tipo, cant);
        boolean pasa = r.isValido() == valido && r.getCodigo().equals(codigo) && r.getNuevoStock() == nuevo;
        registrar(id, camino, "(" + stock + ", " + tipo + ", " + cant + ")", valido ? "OK(" + nuevo + ")" : "ERROR(" + codigo + ")", r.toString(), pasa);
    }

    private static void m2(String id, String camino, int stock, int min, boolean valido, String codigo, EstadoStock est) {
        if (omitir(id)) { return; }
        ResultadoVerificacion r = VerificacionStockMinimo.verificar(stock, min);
        boolean pasa = r.isValido() == valido && r.getCodigo().equals(codigo) && r.getEstado() == est;
        registrar(id, camino, "(" + stock + ", " + min + ")", valido ? "OK(" + est + ")" : "ERROR(" + codigo + ")", r.toString(), pasa);
    }

    private static void registrar(String id, String camino, String entrada, String esperado, String obtenido, boolean pasa) {
        total++;
        if (pasa) { ok++; } else { fallos.add(id); }
        System.out.printf("%-7s %-9s %-26s esperado=%-24s obtenido=%-24s %s%n", id, camino, entrada, esperado, obtenido, pasa ? "APROBADO" : "FALLIDO");
    }

    public static void main(String[] args) {
        soloCaminos = args.length > 0 && args[0].equals("caminos");
        int M = ActualizacionStock.STOCK_MAXIMO;
        System.out.println("=== MÓDULO 1: ActualizacionStock.actualizarStock(stockActual, tipo, cantidad) ===");
        m1("CP1-1", "camino 1", -1, "ENTRADA", 5, false, "STOCK_ACTUAL_INVALIDO", -1);
        m1("CP1-2", "camino 2", 10, "ENTRADA", 0, false, "CANTIDAD_INVALIDA", -1);
        m1("CP1-3", "camino 3", M, "ENTRADA", 1, false, "STOCK_EXCEDIDO", -1);
        m1("CP1-4", "camino 4", 10, "ENTRADA", 5, true, "OK", 15);
        m1("CP1-5", "camino 5", 10, "SALIDA", 11, false, "STOCK_INSUFICIENTE", -1);
        m1("CP1-6", "camino 6", 10, "SALIDA", 4, true, "OK", 6);
        m1("CP1-7", "camino 7", 10, "AJUSTE", 1, false, "TIPO_INVALIDO", -1);
        m1("LIM-1", "límite", 10, "SALIDA", 10, true, "OK", 0);
        m1("LIM-2", "límite", M - 1, "ENTRADA", 1, true, "OK", M);
        m1("LIM-3", "límite", 0, "ENTRADA", 1, true, "OK", 1);
        m1("LIM-4", "límite", 0, "SALIDA", 1, false, "STOCK_INSUFICIENTE", -1);
        m1("ROB-1", "robustez", 10, null, 1, false, "TIPO_INVALIDO", -1);
        m1("ROB-2", "robustez", 10, "entrada", 1, false, "TIPO_INVALIDO", -1);
        m1("ROB-3", "robustez", M + 5, "ENTRADA", 1, false, "STOCK_EXCEDIDO", -1);

        System.out.println("\n=== MÓDULO 2: VerificacionStockMinimo.verificar(stock, stockMinimo) ===");
        m2("CP2-1", "camino 1", -1, 5, false, "STOCK_INVALIDO", null);
        m2("CP2-2", "camino 2", 3, -1, false, "MINIMO_INVALIDO", null);
        m2("CP2-3", "camino 3", 0, 5, true, "OK", EstadoStock.AGOTADO);
        m2("CP2-4", "camino 4", 1, 5, true, "OK", EstadoStock.BAJO);
        m2("CP2-5", "camino 5", 6, 5, true, "OK", EstadoStock.NORMAL);
        m2("LIM-5", "límite", 4, 5, true, "OK", EstadoStock.BAJO);
        m2("LIM-6", "límite", 5, 5, true, "OK", EstadoStock.BAJO);
        m2("LIM-7", "límite", 100, 5, true, "OK", EstadoStock.NORMAL);
        m2("LIM-8", "límite", 0, 0, true, "OK", EstadoStock.AGOTADO);
        m2("LIM-9", "límite", 1, 0, true, "OK", EstadoStock.NORMAL);

        System.out.printf("%nTotal: %d, aprobados: %d, fallidos: %d%n", total, ok, total - ok);
        if (!fallos.isEmpty()) { System.out.println("Fallidos: " + fallos); System.exit(1); }
    }
}
