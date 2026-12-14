package bo.umsa.stockcontrol;

/** Ejecución por consola de los caminos independientes de ambos módulos (evidencia de ejecución). */
public final class Demostracion {
    private Demostracion() { }

    public static void main(String[] args) {
        System.out.println("=== MÓDULO 1: actualizarStock(stockActual, tipo, cantidad) ===");
        Object[][] m1 = {
            {"CP1-1", -1, "ENTRADA", 5}, {"CP1-2", 10, "ENTRADA", 0},
            {"CP1-3", ActualizacionStock.STOCK_MAXIMO, "ENTRADA", 1}, {"CP1-4", 10, "ENTRADA", 5},
            {"CP1-5", 10, "SALIDA", 11}, {"CP1-6", 10, "SALIDA", 4}, {"CP1-7", 10, "AJUSTE", 1}
        };
        for (Object[] c : m1) {
            System.out.printf("%s  (%d, %s, %d) -> %s%n", c[0], c[1], c[2], c[3],
                    ActualizacionStock.actualizarStock((Integer) c[1], (String) c[2], (Integer) c[3]));
        }
        System.out.println("\n=== MÓDULO 2: verificar(stock, stockMinimo) ===");
        int[][] m2 = {{-1, 5}, {3, -1}, {0, 5}, {1, 5}, {4, 5}, {5, 5}, {6, 5}};
        String[] ids = {"CP2-1", "CP2-2", "CP2-3", "CP2-4", "-", "-", "CP2-5"};
        for (int i = 0; i < m2.length; i++) {
            System.out.printf("%-6s (%d, %d) -> %s%n", ids[i], m2[i][0], m2[i][1],
                    VerificacionStockMinimo.verificar(m2[i][0], m2[i][1]));
        }
    }
}
