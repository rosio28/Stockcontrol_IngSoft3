package bo.umsa.stockcontrol;

/** Resultado de clasificar un stock frente a su mínimo (espejo de ResultadoVerificacion.php). */
public final class ResultadoVerificacion {
    private final boolean valido;
    private final String codigo;
    private final EstadoStock estado;

    private ResultadoVerificacion(boolean valido, String codigo, EstadoStock estado) {
        this.valido = valido;
        this.codigo = codigo;
        this.estado = estado;
    }

    public static ResultadoVerificacion estado(EstadoStock estado) {
        return new ResultadoVerificacion(true, "OK", estado);
    }

    public static ResultadoVerificacion error(String codigo) {
        return new ResultadoVerificacion(false, codigo, null);
    }

    public boolean isValido() { return valido; }
    public String getCodigo() { return codigo; }
    public EstadoStock getEstado() { return estado; }

    @Override
    public String toString() {
        return valido ? "OK(" + estado + ")" : "ERROR(" + codigo + ")";
    }
}
