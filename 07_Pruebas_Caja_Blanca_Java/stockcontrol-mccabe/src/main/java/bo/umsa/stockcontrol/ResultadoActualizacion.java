package bo.umsa.stockcontrol;

/** Resultado de aplicar una entrada o salida sobre un stock (espejo de ResultadoActualizacion.php). */
public final class ResultadoActualizacion {
    private final boolean valido;
    private final String codigo;
    private final int nuevoStock;

    private ResultadoActualizacion(boolean valido, String codigo, int nuevoStock) {
        this.valido = valido;
        this.codigo = codigo;
        this.nuevoStock = nuevoStock;
    }

    public static ResultadoActualizacion ok(int nuevoStock) {
        return new ResultadoActualizacion(true, "OK", nuevoStock);
    }

    public static ResultadoActualizacion error(String codigo) {
        return new ResultadoActualizacion(false, codigo, -1);
    }

    public boolean isValido() { return valido; }
    public String getCodigo() { return codigo; }
    public int getNuevoStock() { return nuevoStock; }

    @Override
    public String toString() {
        return valido ? "OK(nuevoStock=" + nuevoStock + ")" : "ERROR(" + codigo + ")";
    }
}
