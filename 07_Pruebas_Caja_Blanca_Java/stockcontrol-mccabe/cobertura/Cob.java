package bo.umsa.stockcontrol;

import java.util.TreeSet;

/** Sondas de cobertura (solo para la medición con instrumentar_y_medir.py). */
public final class Cob {
    public static final TreeSet<String> sentencias = new TreeSet<>();
    public static final TreeSet<String> decisiones = new TreeSet<>();
    private Cob() { }
    public static void s(String id) { sentencias.add(id); }
    public static boolean d(String id, boolean valor) { decisiones.add(id + (valor ? ":T" : ":F")); return valor; }
    static { Runtime.getRuntime().addShutdownHook(new Thread(() -> {
        System.out.println("COB_SENT=" + String.join(",", sentencias));
        System.out.println("COB_DEC=" + String.join(",", decisiones));
    })); }
}
