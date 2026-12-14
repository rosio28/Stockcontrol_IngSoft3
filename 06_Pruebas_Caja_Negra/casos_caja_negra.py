#!/usr/bin/env python3
"""Casos de prueba de CAJA NEGRA de StockControl, ejecutados contra la aplicación PHP real (HTTP) y PostgreSQL.
Técnicas: PE = partición de equivalencia, VL = análisis de valores límite, TD = tabla de decisión, SIS = prueba de sistema.
Uso: python3 casos_caja_negra.py   (requiere PostgreSQL en SC_BN_PORT y PHP; levanta su propio servidor PHP en :8089)
"""
import http.cookiejar, json, os, re, subprocess, sys, time, urllib.parse, urllib.request, urllib.error, pathlib, html as _html

AQUI = pathlib.Path(__file__).resolve().parent
RAIZ = AQUI.parent
PG = dict(host="127.0.0.1", port=os.environ.get("SC_BN_PORT", "5433"), user="stockcontrol", db="stockcontrol_bn")
BASE = "http://127.0.0.1:8089"
ENV = dict(os.environ, PGPASSWORD="stockcontrol")
MAXS = 10_000_000
CLAVES = {"admin": "admin123", "encargado": "encargado123", "inactivo": "inactivo123"}

def sql(q, db=None):
    r = subprocess.run(["psql", "-h", PG["host"], "-p", PG["port"], "-U", PG["user"], "-d", db or PG["db"], "-At", "-F", "|", "-c", q],
                       capture_output=True, text=True, env=ENV)
    if r.returncode: raise RuntimeError(r.stderr)
    return [l for l in r.stdout.strip().split("\n") if l != ""]

def reset():
    for f in ("01_schema.sql",):
        subprocess.run(["psql", "-q", "-h", PG["host"], "-p", PG["port"], "-U", PG["user"], "-d", PG["db"], "-f", str(RAIZ / "03_Base_de_Datos_PostgreSQL" / f)],
                       capture_output=True, env=ENV, check=True)
    sql("""INSERT INTO usuarios (nombre_usuario,nombre_completo,rol,clave_hash,activo) VALUES
     ('admin','Administrador de prueba','ADMINISTRADOR','$2y$10$Q.C0iArSPHFyzNFBxGqqheF53c.OLEcamN9w.spAp1cX8Qm3bQUBK',true),('encargado','Encargado de prueba','ENCARGADO','$2y$10$2H6I35uo7EqXFZZcUHDoZOq8ZOL4c9lm.cs4pMalf7f14mXDw7CXu',true),
     ('inactivo','Usuario inactivo','ENCARGADO','$2y$10$.0PzI0TxX8XUZFl2f.ZzD.GbXcYJSLuE0mZFm/IGUGLYn9k6Q6C0G',false);
    INSERT INTO categorias (nombre) VALUES ('Papelería'),('Escritura');
    INSERT INTO productos (codigo,nombre,id_categoria,precio_unitario,stock,stock_minimo) VALUES
     ('BN-001','Resma carta',1,40,10,5),('BN-002','Cuaderno',1,8,5,5),('BN-003','Marcador negro',2,6,0,5),
     ('BN-004','Lápiz HB',2,1,3,5),('BN-005','Folder manila',1,2,100,20);
    INSERT INTO movimientos (id_producto,tipo,cantidad,stock_anterior,stock_resultante,motivo)
     SELECT id_producto,'ENTRADA',stock,0,stock,'Carga inicial de prueba' FROM productos WHERE stock>0;""")

class Cliente:
    def __init__(self):
        self.cj = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cj), _NoRedirect)
    def _req(self, req, seguir=True):
        t0 = time.perf_counter()
        try: r = self.op.open(req, timeout=15); code, body, hdr = r.status, r.read().decode("utf-8", "replace"), r.headers
        except urllib.error.HTTPError as e: code, body, hdr = e.code, e.read().decode("utf-8", "replace"), e.headers
        self.ms = (time.perf_counter() - t0) * 1000
        self.location = hdr.get("Location")
        if seguir and code in (301, 302, 303):  # seguir redirección con GET
            return self.get(hdr["Location"])
        return code, body
    def get(self, path, seguir=True): return self._req(urllib.request.Request(BASE + path), seguir)
    def login(self, usuario="admin", clave=None, seguir=True):
        clave = clave if clave is not None else CLAVES.get(usuario, "x")
        _, b = self.get("/login")
        t = re.search(r'name="_token" value="([0-9a-f]+)"', b).group(1)
        return self._req(urllib.request.Request(BASE + "/login", urllib.parse.urlencode({"nombre_usuario": usuario, "clave": clave, "_token": t}).encode(), method="POST"), seguir)
    def cookie(self): return {k.name: k.value for k in self.cj}.get("PHPSESSID")
    def token(self, path="/movimientos/nuevo"):
        _, b = self.get(path); return re.search(r'name="_token" value="([0-9a-f]+)"', b).group(1)
    def post(self, path, datos, token=True, seguir=True):
        d = dict(datos)
        if token: d["_token"] = self.token()
        return self._req(urllib.request.Request(BASE + path, urllib.parse.urlencode(d).encode(), method="POST"), seguir)
class _NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None
_NoRedirect = _NR()

def txt(body):  # texto visible aproximado
    return _html.unescape(re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", body)))
def avisos(body): return " | ".join(re.findall(r'class="(?:aviso aviso-\w+|error)"[^>]*>([^<]*)<', body))
def stock_de(cod): r = sql(f"SELECT stock FROM productos WHERE codigo='{cod}'"); return int(r[0]) if r else None
def n_mov(): return int(sql("SELECT count(*) FROM movimientos")[0])
def id_de(cod): return sql(f"SELECT id_producto FROM productos WHERE codigo='{cod}'")[0]

def nuevo(c, codigo, nombre="Producto X", stock="5", minimo="5", precio="1.00", cat="", desc=""):
    return c.post("/productos", dict(codigo=codigo, nombre=nombre, stock=stock, stock_minimo=minimo, precio_unitario=precio, id_categoria=cat, descripcion=desc))
def mover(c, cod, tipo, cant, motivo=""):
    return c.post("/movimientos", dict(id_producto=id_de(cod) if isinstance(cod, str) else cod, tipo=tipo, cantidad=cant, motivo=motivo))

CASOS = []
def caso(id, rf, cu, tec, obj, pre, ent, esp, metodos, anonimo=False):
    def dec(fn):
        CASOS.append(dict(id=id, rf=rf, cu=cu, tec=tec, obj=obj, pre=pre, ent=ent, esp=esp, met=metodos, fn=fn, anonimo=anonimo)); return fn
    return dec

OK = lambda cond, obt: (obt, bool(cond))
M_REG = ["MET-05", "MET-03", "MET-23"]; M_MOV = ["MET-11", "MET-01", "MET-04"]; M_CON = ["MET-08", "MET-28"]; M_ALE = ["MET-14", "MET-02"]

# ---------------------------------------------------------------- RF-01 REGISTRO DE PRODUCTOS
@caso("CP-001", "RF-01", "CU-01", "PE", "Registrar producto con datos válidos (clase válida)", "BD con productos de prueba", "codigo=NUEVO-1, nombre=Tijera, stock=8, mínimo=3, precio=12.50, categoría=Papelería", "Producto registrado; stock 8; movimiento inicial de ENTRADA", M_REG)
def _(c):
    s, b = nuevo(c, "nuevo-1", "Tijera", "8", "3", "12.50", "1"); m = sql("SELECT tipo||':'||cantidad FROM movimientos WHERE id_producto=(SELECT id_producto FROM productos WHERE codigo='NUEVO-1')")
    return OK(stock_de("NUEVO-1") == 8 and m == ["ENTRADA:8"], f"HTTP {s}; stock={stock_de('NUEVO-1')}; movimiento inicial={m}")
@caso("CP-002", "RF-01", "CU-01", "PE", "Rechazar código vacío (clase inválida)", "—", "codigo=''", "Rechazo con mensaje de código; no se inserta", M_REG)
def _(c):
    a = sql("SELECT count(*) FROM productos")[0]; s, b = nuevo(c, ""); return OK(sql("SELECT count(*) FROM productos")[0] == a and "código es obligatorio" in txt(b), f"HTTP {s}; {avisos(b)}")
@caso("CP-003", "RF-01", "CU-01", "PE", "Rechazar código con caracteres no permitidos", "—", "codigo='AB 12$'", "Rechazo; no se inserta", M_REG)
def _(c):
    s, b = nuevo(c, "AB 12$"); return OK(sql("SELECT count(*) FROM productos WHERE codigo LIKE 'AB%'") == ["0"] and "código" in txt(b), f"HTTP {s}; {avisos(b)}")
@caso("CP-004", "RF-01", "CU-01", "PE", "Rechazar código duplicado (sin distinguir mayúsculas)", "Existe BN-001", "codigo='bn-001'", "Rechazo 'Ya existe un producto con ese código'; sigue habiendo un solo BN-001", M_REG)
def _(c):
    s, b = nuevo(c, "bn-001"); return OK(sql("SELECT count(*) FROM productos WHERE codigo='BN-001'") == ["1"] and "Ya existe" in txt(b), f"HTTP {s}; {avisos(b)}")
@caso("CP-005", "RF-01", "CU-01", "PE", "Rechazar nombre vacío", "—", "nombre='   '", "Rechazo con mensaje de nombre", M_REG)
def _(c):
    s, b = nuevo(c, "NV-1", "   "); return OK(stock_de("NV-1") is None and "nombre es obligatorio" in txt(b), f"HTTP {s}; {avisos(b)}")
@caso("CP-006", "RF-01", "CU-01", "PE", "Rechazar stock inicial negativo", "—", "stock=-4", "Rechazo", M_REG)
def _(c):
    s, b = nuevo(c, "NS-1", stock="-4"); return OK(stock_de("NS-1") is None and "stock inicial" in txt(b), f"HTTP {s}; {avisos(b)}")
@caso("CP-007", "RF-01", "CU-01", "PE", "Rechazar stock inicial decimal o no numérico", "—", "stock=2.5 y stock=abc", "Rechazo en ambos", M_REG)
def _(c):
    r = [nuevo(c, "ND-1", stock="2.5"), nuevo(c, "ND-2", stock="abc")]
    return OK(stock_de("ND-1") is None and stock_de("ND-2") is None and all("stock inicial" in txt(b) for _, b in r), "ambos rechazados con mensaje de stock inicial")
@caso("CP-008", "RF-01", "CU-01", "PE", "Rechazar stock mínimo vacío o negativo", "—", "stock_minimo='' y stock_minimo=-2", "Rechazo en ambos", M_REG)
def _(c):
    r = [nuevo(c, "NM-1", minimo=""), nuevo(c, "NM-2", minimo="-2")]
    return OK(stock_de("NM-1") is None and stock_de("NM-2") is None and all("stock mínimo" in txt(b) for _, b in r), "ambos rechazados con mensaje de stock mínimo")
@caso("CP-009", "RF-01", "CU-01", "PE", "Rechazar precio negativo o con 3 decimales", "—", "precio=-1 y precio=1.234", "Rechazo en ambos", M_REG)
def _(c):
    r = [nuevo(c, "NP-1", precio="-1"), nuevo(c, "NP-2", precio="1.234")]
    return OK(stock_de("NP-1") is None and stock_de("NP-2") is None and all("Precio no válido" in txt(b) for _, b in r), "ambos rechazados con mensaje de precio")
@caso("CP-010", "RF-01", "CU-01", "VL", "Código de longitud máxima (30) aceptado", "—", "codigo de 30 caracteres", "Registrado", M_REG)
def _(c):
    cod = "A" * 30; s, b = nuevo(c, cod); return OK(stock_de(cod) == 5, f"HTTP {s}; stock={stock_de(cod)}")
@caso("CP-011", "RF-01", "CU-01", "VL", "Código de 31 caracteres rechazado", "—", "codigo de 31 caracteres", "Rechazo", M_REG)
def _(c):
    cod = "B" * 31; s, b = nuevo(c, cod); return OK(sql(f"SELECT count(*) FROM productos WHERE codigo LIKE 'BBBB%'") == ["0"] and "código" in txt(b), f"HTTP {s}; {avisos(b)}")
@caso("CP-012", "RF-01", "CU-01", "VL", "Stock inicial = 0 (límite inferior) aceptado y sin movimiento", "—", "stock=0", "Registrado; ningún movimiento inicial", M_REG)
def _(c):
    m0 = n_mov(); s, b = nuevo(c, "L0-1", stock="0"); return OK(stock_de("L0-1") == 0 and n_mov() == m0, f"HTTP {s}; stock=0; movimientos nuevos={n_mov()-m0}")
@caso("CP-013", "RF-01", "CU-01", "VL", "Stock inicial = 10 000 000 (límite superior) aceptado", "—", f"stock={MAXS}", "Registrado", M_REG)
def _(c):
    s, b = nuevo(c, "LM-1", stock=str(MAXS)); return OK(stock_de("LM-1") == MAXS, f"HTTP {s}; stock={stock_de('LM-1')}")
@caso("CP-014", "RF-01", "CU-01", "VL", "Stock inicial = 10 000 001 rechazado", "—", f"stock={MAXS+1}", "Rechazo", M_REG)
def _(c):
    s, b = nuevo(c, "LM-2", stock=str(MAXS + 1)); return OK(stock_de("LM-2") is None and "stock inicial" in txt(b), f"HTTP {s}; {avisos(b)}")
@caso("CP-015", "RF-01", "CU-01", "VL", "Stock mínimo = 0 (límite inferior) aceptado", "—", "stock_minimo=0", "Registrado", M_REG)
def _(c):
    s, b = nuevo(c, "LMIN-0", stock="3", minimo="0"); return OK(sql("SELECT stock_minimo FROM productos WHERE codigo='LMIN-0'") == ["0"], f"HTTP {s}")
@caso("CP-016", "RF-01", "CU-01", "TD", "Tabla de decisión de registro R1: datos válidos + código nuevo → registrar", "—", "C1 datos válidos=S, C2 código único=S", "Producto registrado", M_REG)
def _(c):
    s, b = nuevo(c, "TD-1"); return OK(stock_de("TD-1") == 5, "registrado")
@caso("CP-017", "RF-01", "CU-01", "TD", "Tabla de decisión de registro R2: datos válidos + código duplicado → rechazar", "Existe BN-002", "C1=S, C2=N", "Rechazo por duplicado", M_REG)
def _(c):
    s, b = nuevo(c, "BN-002"); return OK("Ya existe" in txt(b) and sql("SELECT count(*) FROM productos WHERE codigo='BN-002'") == ["1"], avisos(b))
@caso("CP-018", "RF-01", "CU-01", "TD", "Tabla de decisión de registro R3: datos inválidos + código nuevo → rechazar", "—", "C1=N, C2=S", "Rechazo por validación", M_REG)
def _(c):
    s, b = nuevo(c, "TD-3", nombre=""); return OK(stock_de("TD-3") is None and "nombre" in txt(b), avisos(b))
@caso("CP-019", "RF-01", "CU-01", "TD", "Tabla de decisión de registro R4: datos inválidos + código duplicado → rechazar", "Existe BN-003", "C1=N, C2=N", "Rechazo (sin alterar el existente)", M_REG)
def _(c):
    s, b = nuevo(c, "BN-003", nombre=""); return OK(sql("SELECT nombre FROM productos WHERE codigo='BN-003'") == ["Marcador negro"] and "nombre" in txt(b), avisos(b))

# ---------------------------------------------------------------- RF-02 ACTUALIZACIÓN DE STOCK
@caso("CP-020", "RF-02", "CU-03", "PE", "Entrada válida incrementa el stock", "BN-001 stock 10", "ENTRADA, cantidad=5", "stock 15", M_MOV)
def _(c):
    s, b = mover(c, "BN-001", "ENTRADA", "5"); return OK(stock_de("BN-001") == 15, f"HTTP {s}; stock={stock_de('BN-001')}")
@caso("CP-021", "RF-02", "CU-04", "PE", "Salida válida decrementa el stock", "BN-001 stock 10", "SALIDA, cantidad=4", "stock 6", M_MOV)
def _(c):
    s, b = mover(c, "BN-001", "SALIDA", "4"); return OK(stock_de("BN-001") == 6, f"HTTP {s}; stock={stock_de('BN-001')}")
@caso("CP-022", "RF-02", "CU-04", "VL", "Salida igual al stock deja stock = 0", "BN-001 stock 10", "SALIDA, cantidad=10", "stock 0 (AGOTADO)", M_MOV)
def _(c):
    s, b = mover(c, "BN-001", "SALIDA", "10"); return OK(stock_de("BN-001") == 0, f"stock={stock_de('BN-001')}")
@caso("CP-023", "RF-02", "CU-04", "VL", "Salida de stock+1 se rechaza (no stock negativo)", "BN-001 stock 10", "SALIDA, cantidad=11", "Rechazo 'Stock insuficiente'; stock 10; sin movimiento nuevo", M_MOV)
def _(c):
    m0 = n_mov(); s, b = mover(c, "BN-001", "SALIDA", "11"); return OK(stock_de("BN-001") == 10 and n_mov() == m0 and "Stock insuficiente" in txt(b), f"HTTP {s}; {avisos(b)}; stock={stock_de('BN-001')}")
@caso("CP-024", "RF-02", "CU-03", "VL", "Cantidad 0 rechazada (límite inferior inválido)", "—", "cantidad=0", "Rechazo", M_MOV)
def _(c):
    m0 = n_mov(); s, b = mover(c, "BN-001", "ENTRADA", "0"); return OK(stock_de("BN-001") == 10 and n_mov() == m0 and "cantidad" in txt(b), avisos(b))
@caso("CP-025", "RF-02", "CU-03", "PE", "Cantidad negativa rechazada", "—", "cantidad=-1", "Rechazo", M_MOV)
def _(c):
    m0 = n_mov(); s, b = mover(c, "BN-001", "ENTRADA", "-1"); return OK(stock_de("BN-001") == 10 and n_mov() == m0, avisos(b))
@caso("CP-026", "RF-02", "CU-03", "PE", "Cantidad decimal o texto rechazada", "—", "cantidad=1.5 y cantidad=abc", "Rechazo en ambos", M_MOV)
def _(c):
    r = [mover(c, "BN-001", "ENTRADA", "1.5"), mover(c, "BN-001", "ENTRADA", "abc")]; return OK(stock_de("BN-001") == 10 and all("cantidad" in txt(b) for _, b in r), "ambos rechazados")
@caso("CP-027", "RF-02", "CU-03", "VL", "Cantidad = 1 (mínimo válido) aceptada", "BN-001 stock 10", "ENTRADA, cantidad=1", "stock 11", M_MOV)
def _(c):
    mover(c, "BN-001", "ENTRADA", "1"); return OK(stock_de("BN-001") == 11, f"stock={stock_de('BN-001')}")
@caso("CP-028", "RF-02", "CU-03", "VL", "Cantidad = 1 000 000 (máximo por movimiento) aceptada", "BN-001 stock 10", "ENTRADA, cantidad=1000000", "stock 1 000 010", M_MOV)
def _(c):
    mover(c, "BN-001", "ENTRADA", "1000000"); return OK(stock_de("BN-001") == 1000010, f"stock={stock_de('BN-001')}")
@caso("CP-029", "RF-02", "CU-03", "VL", "Cantidad = 1 000 001 rechazada", "—", "cantidad=1000001", "Rechazo", M_MOV)
def _(c):
    s, b = mover(c, "BN-001", "ENTRADA", "1000001"); return OK(stock_de("BN-001") == 10 and "cantidad" in txt(b), avisos(b))
@caso("CP-030", "RF-02", "CU-03", "PE", "Movimiento sobre producto inexistente", "—", "id_producto=99999", "Rechazo con mensaje 'Producto no encontrado' en el formulario; sin movimiento", M_MOV)
def _(c):
    m0 = n_mov(); s, b = mover(c, 99999, "ENTRADA", "1"); return OK("Producto no encontrado" in txt(b) and n_mov() == m0, f"HTTP {s}; {avisos(b)}")
@caso("CP-031", "RF-02", "CU-03", "VL", "Entrada que supera el stock máximo (10 000 000) rechazada", "BN-005 puesto en 9 999 999 por SQL", "ENTRADA, cantidad=2", "Rechazo 'excede el stock máximo'", M_MOV)
def _(c):
    sql("UPDATE productos SET stock=9999999 WHERE codigo='BN-005'"); s, b = mover(c, "BN-005", "ENTRADA", "2"); return OK(stock_de("BN-005") == 9999999 and "excede" in txt(b), avisos(b))
@caso("CP-032", "RF-02", "CU-03", "VL", "Entrada que llega exactamente al máximo aceptada", "BN-005 en 9 999 999", "ENTRADA, cantidad=1", "stock 10 000 000", M_MOV)
def _(c):
    sql("UPDATE productos SET stock=9999999 WHERE codigo='BN-005'"); mover(c, "BN-005", "ENTRADA", "1"); return OK(stock_de("BN-005") == MAXS, f"stock={stock_de('BN-005')}")
@caso("CP-033", "RF-02", "CU-03", "PE", "Tipo de movimiento inválido rechazado", "—", "tipo=AJUSTE", "Rechazo", M_MOV)
def _(c):
    m0 = n_mov(); s, b = mover(c, "BN-001", "AJUSTE", "1"); return OK(stock_de("BN-001") == 10 and n_mov() == m0 and "ENTRADA o SALIDA" in txt(b), avisos(b))
@caso("CP-034", "RF-02", "CU-03", "SIS", "Cada movimiento exitoso queda en el historial con stock anterior y resultante", "BN-001 stock 10", "ENTRADA 5 con motivo 'compra'", "1 fila nueva: ENTRADA, 5, 10→15, 'compra'", M_MOV)
def _(c):
    mover(c, "BN-001", "ENTRADA", "5", "compra"); f = sql("SELECT tipo||','||cantidad||','||stock_anterior||','||stock_resultante||','||motivo FROM movimientos ORDER BY id_movimiento DESC LIMIT 1")
    return OK(f == ["ENTRADA,5,10,15,compra"], f"última fila={f}")
@caso("CP-035", "RF-02", "CU-04", "TD", "Tabla de decisión salida R1: cantidad válida y ≤ stock → ejecutar", "BN-001 stock 10", "C1 cantidad válida=S, C2 ≤ stock=S", "Stock actualizado + movimiento", M_MOV)
def _(c):
    m0 = n_mov(); mover(c, "BN-001", "SALIDA", "3"); return OK(stock_de("BN-001") == 7 and n_mov() == m0 + 1, f"stock={stock_de('BN-001')}; mov+{n_mov()-m0}")
@caso("CP-036", "RF-02", "CU-04", "TD", "Tabla de decisión salida R2: cantidad válida pero > stock → rechazar", "BN-001 stock 10", "C1=S, C2=N", "Sin cambios", M_MOV)
def _(c):
    m0 = n_mov(); mover(c, "BN-001", "SALIDA", "30"); return OK(stock_de("BN-001") == 10 and n_mov() == m0, "sin cambios")
@caso("CP-037", "RF-02", "CU-04", "TD", "Tabla de decisión salida R3: cantidad inválida (≤0) → rechazar", "BN-001 stock 10", "C1=N", "Sin cambios", M_MOV)
def _(c):
    m0 = n_mov(); mover(c, "BN-001", "SALIDA", "0"); return OK(stock_de("BN-001") == 10 and n_mov() == m0, "sin cambios")
@caso("CP-038", "RF-02", "CU-04", "TD", "Tabla de decisión salida R4: producto sin stock → rechazar", "BN-003 stock 0", "SALIDA 1", "Rechazo 'Stock insuficiente'", M_MOV)
def _(c):
    s, b = mover(c, "BN-003", "SALIDA", "1"); return OK(stock_de("BN-003") == 0 and "Stock insuficiente" in txt(b), avisos(b))
@caso("CP-039", "RF-02", "CU-04", "SIS", "Secuencia de salidas agota el stock sin llegar a negativo", "BN-004 stock 3", "SALIDA 1 ×3, luego SALIDA 1", "Stock 3→2→1→0 y el cuarto intento se rechaza", M_MOV)
def _(c):
    for _i in range(3): mover(c, "BN-004", "SALIDA", "1")
    s, b = mover(c, "BN-004", "SALIDA", "1"); return OK(stock_de("BN-004") == 0 and "Stock insuficiente" in txt(b), f"stock final={stock_de('BN-004')}")

# ---------------------------------------------------------------- RF-03 CONSULTA DE EXISTENCIAS (+ RF-08)
def lista(c, q=""): return c.get("/productos?" + urllib.parse.urlencode(q))
@caso("CP-040", "RF-03", "CU-05", "PE", "Listar existencias sin filtros", "5 productos de prueba", "GET /productos", "Se muestran los 5 productos con su stock", M_CON)
def _(c):
    s, b = lista(c); return OK(s == 200 and all(x in b for x in ("BN-001", "BN-002", "BN-003", "BN-004", "BN-005")), f"HTTP {s}; {len(re.findall('BN-00', b))} apariciones")
@caso("CP-041", "RF-03", "CU-05", "PE", "Búsqueda por nombre parcial (sin distinguir mayúsculas)", "—", "q='cuader'", "Solo BN-002", M_CON)
def _(c):
    s, b = lista(c, {"q": "CUADER"}); return OK("BN-002" in b and "BN-001" not in b, "solo BN-002")
@caso("CP-042", "RF-03", "CU-05", "PE", "Búsqueda por código", "—", "q='bn-005'", "Solo BN-005", M_CON)
def _(c):
    s, b = lista(c, {"q": "bn-005"}); return OK("BN-005" in b and "BN-004" not in b, "solo BN-005")
@caso("CP-043", "RF-03", "CU-05", "PE", "Búsqueda sin resultados muestra mensaje", "—", "q='zzzz'", "Mensaje 'No se encontraron productos'", M_CON)
def _(c):
    s, b = lista(c, {"q": "zzzz"}); return OK("No se encontraron productos" in b, "mensaje mostrado")
@caso("CP-044", "RF-08", "CU-05", "PE", "Filtrar por categoría", "BN-003 y BN-004 en 'Escritura'", "categoria=2", "Solo productos de Escritura", M_CON)
def _(c):
    s, b = lista(c, {"categoria": "2"}); return OK("BN-003" in b and "BN-004" in b and "BN-001" not in b, "BN-003 y BN-004")
@caso("CP-045", "RF-03", "CU-05", "PE", "Filtrar por estado BAJO", "BN-002 (5/5) y BN-004 (3/5) están BAJO", "estado=BAJO", "Solo BN-002 y BN-004", M_CON)
def _(c):
    s, b = lista(c, {"estado": "BAJO"}); return OK("BN-002" in b and "BN-004" in b and "BN-001" not in b and "BN-003" not in b, "BN-002 y BN-004")
@caso("CP-046", "RF-03", "CU-05", "PE", "Filtrar por estado AGOTADO y NORMAL", "—", "estado=AGOTADO / estado=NORMAL", "AGOTADO: BN-003; NORMAL: BN-001 y BN-005", M_CON)
def _(c):
    _s, a = lista(c, {"estado": "AGOTADO"}); _s, n = lista(c, {"estado": "NORMAL"})
    return OK("BN-003" in a and "BN-001" not in a and "BN-001" in n and "BN-005" in n and "BN-002" not in n, "correcto")
@caso("CP-047", "RF-03", "CU-05", "SIS", "El estado mostrado coincide con la regla de negocio", "5 productos", "GET /productos", "BN-001 NORMAL, BN-002 BAJO, BN-003 AGOTADO, BN-004 BAJO, BN-005 NORMAL", M_CON)
def _(c):
    _s, b = lista(c); filas = re.findall(r"<b>(BN-00\d)</b>.*?chip chip-(\w+)", b, re.S); d = dict(filas)
    esp = {"BN-001": "normal", "BN-002": "bajo", "BN-003": "agotado", "BN-004": "bajo", "BN-005": "normal"}; return OK(d == esp, str(d))
@caso("CP-048", "RF-03", "CU-05", "PE", "Búsqueda con comodín SQL '%' no devuelve todo el inventario", "—", "q='%'", "Sin resultados (el comodín se escapa)", M_CON)
def _(c):
    s, b = lista(c, {"q": "%"}); return OK("No se encontraron productos" in b, "comodín tratado como texto")
@caso("CP-049", "RF-03", "CU-05", "PE", "Intento de inyección SQL en la búsqueda no altera la BD", "—", "q=\"'; DROP TABLE productos;--\"", "Sin error; la tabla sigue existiendo", M_CON)
def _(c):
    s, b = lista(c, {"q": "'; DROP TABLE productos;--"}); return OK(s == 200 and sql("SELECT count(*) FROM productos") == ["5"], f"HTTP {s}; productos={sql('SELECT count(*) FROM productos')[0]}")

# ---------------------------------------------------------------- RF-04 ALERTAS / VERIFICACIÓN DE STOCK MÍNIMO (mínimo = 5)
def estado_de(c, stock, minimo="5"):
    cod = f"ST{stock}M{minimo}".replace("-", "N")
    s, b = nuevo(c, cod, stock=str(stock), minimo=minimo)
    if stock_de(cod) is None: return "RECHAZADO"
    _s, l = lista(c, {"q": cod}); m = re.search(r"chip chip-(\w+)", l); return m.group(1).upper()
for _id, _stock, _esp in [("CP-050", -1, "RECHAZADO"), ("CP-051", 0, "AGOTADO"), ("CP-052", 1, "BAJO"), ("CP-053", 4, "BAJO"), ("CP-054", 5, "BAJO"), ("CP-055", 6, "NORMAL")]:
    def _mk(st, es, _id=_id):
        @caso(_id, "RF-04", "CU-06", "VL", f"Clasificación con stock={st} y mínimo=5 → {es}", "Mínimo = 5", f"stock={st}", "Entrada inválida; rechazar" if es == "RECHAZADO" else f"Estado {es}", M_ALE)
        def _(c):
            r = estado_de(c, st); return OK(r == es, f"estado obtenido={r}")
    _mk(_stock, _esp)
@caso("CP-056", "RF-04", "CU-06", "VL", "Con mínimo=0: stock 0 es AGOTADO y stock 1 es NORMAL", "—", "stock=0/min=0 y stock=1/min=0", "AGOTADO y NORMAL", M_ALE)
def _(c):
    a, b2 = estado_de(c, 0, "0"), estado_de(c, 1, "0"); return OK((a, b2) == ("AGOTADO", "NORMAL"), f"{a}, {b2}")
@caso("CP-057", "RF-04", "CU-06", "PE", "La pantalla de alertas lista solo AGOTADO y BAJO, AGOTADO primero", "5 productos", "GET /alertas", "BN-003, luego BN-004 y BN-002; sin BN-001/BN-005", M_ALE)
def _(c):
    s, b = c.get("/alertas"); orden = re.findall(r"<b>(BN-00\d)</b>", b); return OK(orden == ["BN-003", "BN-004", "BN-002"], f"orden={orden}")
@caso("CP-058", "RF-04", "CU-06", "SIS", "Una salida que lleva el stock al mínimo genera la alerta", "BN-001 stock 10, mín 5", "SALIDA 5", "BN-001 aparece en alertas como BAJO", M_ALE)
def _(c):
    mover(c, "BN-001", "SALIDA", "5"); _s, b = c.get("/alertas"); return OK("BN-001" in b and "chip-bajo" in b, "BN-001 en alertas")
@caso("CP-059", "RF-04", "CU-06", "SIS", "Una entrada que supera el mínimo retira la alerta", "BN-002 stock 5, mín 5", "ENTRADA 1", "BN-002 ya no aparece en alertas", M_ALE)
def _(c):
    mover(c, "BN-002", "ENTRADA", "1"); _s, b = c.get("/alertas"); return OK("BN-002" not in b, "BN-002 retirado")
@caso("CP-060", "RF-04", "CU-06", "TD", "Tabla de decisión de estado R1: stock=0 → AGOTADO con alerta", "—", "C1 stock=0: S", "AGOTADO, alerta", M_ALE)
def _(c):
    _s, b = c.get("/alertas"); return OK("BN-003" in b and "chip-agotado" in b, "alerta AGOTADO")
@caso("CP-061", "RF-04", "CU-06", "TD", "Tabla de decisión de estado R2: 0<stock≤mínimo → BAJO con alerta", "—", "C1: N, C2 stock≤mín: S", "BAJO, alerta", M_ALE)
def _(c):
    _s, b = c.get("/alertas"); return OK("BN-004" in b and "chip-bajo" in b, "alerta BAJO")
@caso("CP-062", "RF-04", "CU-06", "TD", "Tabla de decisión de estado R3: stock>mínimo → NORMAL sin alerta", "—", "C1: N, C2: N", "NORMAL, sin alerta", M_ALE)
def _(c):
    _s, b = c.get("/alertas"); return OK("BN-005" not in b, "sin alerta")
@caso("CP-063", "RF-04", "CU-06", "SIS", "Producto desactivado no genera alertas", "BN-003 desactivado", "POST estado=0", "BN-003 desaparece de alertas", M_ALE)
def _(c):
    c.post(f"/productos/{id_de('BN-003')}/estado", {"activo": "0"}); _s, b = c.get("/alertas"); return OK("BN-003" not in b, "BN-003 fuera de alertas")

# ---------------------------------------------------------------- RF-07 HISTORIAL
M_HIS = ["MET-12", "MET-31"]
@caso("CP-070", "RF-07", "CU-07", "PE", "Historial muestra movimientos en orden descendente", "Movimientos iniciales + 2 nuevos", "ENTRADA 1 y SALIDA 1 sobre BN-001; GET /historial", "Los más recientes primero", M_HIS)
def _(c):
    mover(c, "BN-001", "ENTRADA", "1", "primero"); mover(c, "BN-001", "SALIDA", "1", "segundo"); _s, b = c.get("/historial"); return OK(b.find("segundo") != -1 and b.find("segundo") < b.find("primero"), "orden correcto")
@caso("CP-071", "RF-07", "CU-07", "PE", "Filtrar historial por tipo", "—", "tipo=SALIDA", "Solo salidas", M_HIS)
def _(c):
    mover(c, "BN-001", "SALIDA", "1"); _s, b = c.get("/historial?tipo=SALIDA"); return OK("chip-salida" in b and "chip-entrada" not in b, "solo SALIDA")
@caso("CP-072", "RF-07", "CU-07", "PE", "Filtrar historial por producto", "—", "producto=BN-005", "Solo movimientos de BN-005", M_HIS)
def _(c):
    _s, b = c.get(f"/historial?producto={id_de('BN-005')}"); filas = re.findall(r"<td><b>(BN-00\d)</b>", b); return OK(filas == ["BN-005"], f"filas del historial={filas}")
@caso("CP-073", "RF-07", "CU-07", "VL", "Filtrar por rango de fechas (hoy incluido; mañana excluido)", "—", "desde=hoy, hasta=hoy / desde=mañana", "Con hoy: movimientos; con mañana: ninguno", M_HIS)
def _(c):
    hoy = sql("SELECT current_date")[0]; man = sql("SELECT current_date+1")[0]
    _s, a = c.get(f"/historial?desde={hoy}&hasta={hoy}"); _s, b2 = c.get(f"/historial?desde={man}")
    return OK("BN-001" in a and "No hay movimientos" in b2, "hoy incluye; mañana vacío")
@caso("CP-074", "RF-07", "CU-07", "PE", "Exportar historial a CSV", "—", "GET /historial/exportar", "CSV con encabezado y filas", ["MET-17", "MET-18"])
def _(c):
    s, b = c.get("/historial/exportar"); return OK(s == 200 and "Fecha,Código,Producto,Tipo" in b and "BN-001" in b, f"HTTP {s}; {len(b.splitlines())} líneas")

# ---------------------------------------------------------------- COMPLEMENTARIAS
@caso("CP-080", "RF-05", "CU-02", "PE", "Editar producto y configurar stock mínimo sin alterar el stock", "BN-001 stock 10 mín 5", "stock_minimo=12, nombre nuevo", "Mínimo 12, stock 10 → estado BAJO", ["MET-06", "MET-24"])
def _(c):
    d = dict(codigo="BN-001", nombre="Resma editada", descripcion="", id_categoria="1", precio_unitario="40", stock_minimo="12"); c.post(f"/productos/{id_de('BN-001')}", d)
    return OK(stock_de("BN-001") == 10 and sql("SELECT stock_minimo||','||nombre FROM productos WHERE codigo='BN-001'") == ["12,Resma editada"], "mínimo 12; stock 10")
@caso("CP-081", "RF-06", "CU-02", "PE", "Editar con código ajeno (duplicado) es rechazado", "—", "BN-001 con código BN-002", "Rechazo", ["MET-06"])
def _(c):
    d = dict(codigo="BN-002", nombre="x", descripcion="", id_categoria="1", precio_unitario="1", stock_minimo="1"); s, b = c.post(f"/productos/{id_de('BN-001')}", d)
    return OK(sql("SELECT codigo FROM productos WHERE nombre='Resma carta'") == ["BN-001"] and "Ya existe" in txt(b), avisos(b))
@caso("CP-082", "RF-12", "CU-02", "PE", "Desactivar y reactivar conserva el historial", "—", "POST estado=0 y luego 1", "No aparece en la lista; su historial persiste; luego reaparece", ["MET-07", "MET-40"])
def _(c):
    i = id_de("BN-005"); c.post(f"/productos/{i}/estado", {"activo": "0"}); _s, a = lista(c); h = sql(f"SELECT count(*) FROM movimientos WHERE id_producto={i}")[0]
    c.post(f"/productos/{i}/estado", {"activo": "1"}); _s, b = lista(c); return OK("BN-005" not in a and h == "1" and "BN-005" in b, f"historial={h}")
@caso("CP-083", "RF-09", "CU-08", "PE", "Panel de indicadores coincide con la BD", "5 productos", "GET /", "Productos activos 5; bajos 2; agotados 1", ["MET-15", "MET-29", "MET-35"])
def _(c):
    s, b = c.get("/"); t = txt(b); return OK(s == 200 and re.search(r"Productos activos 5", t) and re.search(r"Stock bajo 2", t) and re.search(r"Agotados 1", t), re.search(r"Productos activos.*?Agotados \d+", t).group(0) if re.search(r"Productos activos.*?Agotados \d+", t) else t[:120])
@caso("CP-084", "RF-10", "CU-09", "PE", "Exportar inventario a CSV", "—", "GET /reportes/inventario.csv", "CSV con encabezado, estado y valor", ["MET-16", "MET-18", "MET-38"])
def _(c):
    s, b = c.get("/reportes/inventario.csv"); return OK(s == 200 and "Código,Producto" in b and "AGOTADO" in b and "BN-005" in b, f"HTTP {s}; {len(b.splitlines())} líneas")
@caso("CP-085", "RF-10", "CU-09", "PE", "Nombre de producto con '=' no se exporta como fórmula", "—", "Producto con nombre '=1+1'", "El CSV lo neutraliza con comilla simple", ["MET-18"])
def _(c):
    nuevo(c, "CSV-1", nombre="=1+1"); s, b = c.get("/reportes/inventario.csv"); return OK("'=1+1" in b, "neutralizado")
@caso("CP-086", "RF-11", "CU-10", "SIS", "Crear respaldo y restaurar recupera el estado", "BN-001 stock 10", "Respaldo; SALIDA 4; restaurar", "Stock vuelve a 10", ["MET-21", "MET-22", "MET-44"])
def _(c):
    c.post("/configuracion/respaldos", {}); _s, b = c.get("/configuracion"); arch = re.search(r'name="archivo" value="(respaldo_[^"]+)"', b).group(1)
    mover(c, "BN-001", "SALIDA", "4"); antes = stock_de("BN-001"); c.post("/configuracion/restaurar", {"archivo": arch})
    try: os.remove(RAIZ / "02_Software_PHP/storage/respaldos" / arch)
    except OSError: pass
    return OK(antes == 6 and stock_de("BN-001") == 10, f"antes de restaurar={antes}; después={stock_de('BN-001')}")
@caso("CP-087", "RF-11", "CU-10", "PE", "Restaurar rechaza nombres de archivo manipulados", "—", "archivo='../../etc/passwd'", "Mensaje de error; sin cambios", ["MET-22"])
def _(c):
    s, b = c.post("/configuracion/restaurar", {"archivo": "../../etc/passwd"}); return OK("Nombre de respaldo no válido" in txt(b) and stock_de("BN-001") == 10, "rechazado")
@caso("CP-088", "RF-08", "CU-11", "PE", "Crear categoría válida y rechazar duplicada", "Existe 'Papelería'", "nombre='Limpieza' y 'Limpieza'", "Primera creada; segunda rechazada", ["MET-10"])
def _(c):
    c.post("/configuracion/categorias", {"nombre": "Limpieza"}); s, b = c.post("/configuracion/categorias", {"nombre": "Limpieza"})
    return OK(sql("SELECT count(*) FROM categorias WHERE nombre='Limpieza'") == ["1"], "una sola categoría")
@caso("CP-089", "RF-05", "CU-11", "VL", "Stock mínimo por defecto: 0 aceptado, -1 rechazado", "—", "valor=0 y valor=-1", "0 se guarda; -1 se rechaza", ["MET-19", "MET-20"])
def _(c):
    c.post("/configuracion/stock-minimo", {"stock_minimo_defecto": "0"}); a = sql("SELECT valor FROM configuracion WHERE clave='stock_minimo_defecto'")[0]
    c.post("/configuracion/stock-minimo", {"stock_minimo_defecto": "-1"}); b2 = sql("SELECT valor FROM configuracion WHERE clave='stock_minimo_defecto'")[0]; return OK(a == "0" and b2 == "0", f"valor tras 0={a}; tras -1={b2}")

# ---------------------------------------------------------------- NO FUNCIONALES Y SEGURIDAD
@caso("CP-090", "RNF-03", "CU-03", "SIS", "POST sin token CSRF es rechazado (HTTP 419)", "—", "POST /movimientos sin _token", "HTTP 419 y sin cambios", ["MET-39"])
def _(c):
    s, b = c.post("/movimientos", dict(id_producto=id_de("BN-001"), tipo="ENTRADA", cantidad="1"), token=False); return OK(s == 419 and stock_de("BN-001") == 10, f"HTTP {s}")
@caso("CP-091", "RNF-03", "CU-01", "SIS", "El texto con HTML se escapa al mostrarse (XSS)", "—", "nombre='<script>alert(1)</script>'", "Se muestra escapado", ["MET-36"])
def _(c):
    nuevo(c, "XSS-1", nombre="<script>alert(1)</script>"); _s, b = lista(c, {"q": "xss"}); return OK("<script>alert(1)</script>" not in b and "&lt;script&gt;" in b, "escapado")
@caso("CP-092", "RNF-01", "CU-03", "SIS", "Persistencia: los datos sobreviven al reinicio del servidor de aplicación", "—", "Entrada 7; reiniciar PHP; consultar", "El stock se conserva", ["MET-25", "MET-30"])
def _(c):
    mover(c, "BN-001", "ENTRADA", "7"); reiniciar_servidor(); c2 = Cliente(); c2.login("admin"); _s, b = lista(c2, {"q": "BN-001"}); return OK(stock_de("BN-001") == 17 and ">17<" in b.replace(" ", ""), f"stock tras reinicio={stock_de('BN-001')}")
@caso("CP-093", "RNF-01", "CU-04", "SIS", "Integridad: la BD rechaza stock negativo aun por acceso directo", "—", "UPDATE productos SET stock=-1", "Error de restricción CHECK", ["MET-25"])
def _(c):
    r = subprocess.run(["psql", "-h", PG["host"], "-p", PG["port"], "-U", PG["user"], "-d", PG["db"], "-c", "UPDATE productos SET stock=-1 WHERE codigo='BN-001'"], capture_output=True, text=True, env=ENV)
    return OK("ck_productos_stock" in r.stderr and stock_de("BN-001") == 10, r.stderr.strip().split("\n")[0])
@caso("CP-094", "RNF-01", "CU-04", "SIS", "Integridad: stock del producto = último movimiento para todos los productos tras operar", "—", "Varios movimientos", "Sin inconsistencias", ["MET-11"])
def _(c):
    for i in range(4): mover(c, "BN-005", "SALIDA", "3"); mover(c, "BN-004", "ENTRADA", "2")
    bad = sql("SELECT count(*) FROM productos p WHERE p.stock <> COALESCE((SELECT m.stock_resultante FROM movimientos m WHERE m.id_producto=p.id_producto ORDER BY m.id_movimiento DESC LIMIT 1),0)")[0]
    return OK(bad == "0", f"productos inconsistentes={bad}")
@caso("CP-095", "RNF-02", "CU-05", "SIS", "Tiempo de respuesta de las pantallas principales < 3 s (BD de prueba)", "5 productos", "GET /, /productos, /alertas, /historial, /reportes, /movimientos/nuevo", "Todas < 3000 ms", ["MET-41"])
def _(c):
    t = {}
    for p in ["/", "/productos", "/alertas", "/historial", "/reportes", "/movimientos/nuevo"]:
        c.get(p); t[p] = round(c.ms, 1)
    return OK(max(t.values()) < 3000, "ms: " + json.dumps(t))
@caso("CP-096", "RNF-07", "CU-05", "SIS", "Ruta inexistente responde 404 y ruta con método incorrecto 405", "—", "GET /nada; GET /movimientos", "404 y 405", ["MET-41"])
def _(c):
    a, _b = c.get("/nada"); b2, _c = c.get("/movimientos"); return OK((a, b2) == (404, 405), f"{a}, {b2}")

_srv = None

# ---------------------------------------------------------------- RF-13 AUTENTICACIÓN Y CONTROL DE ACCESO POR ROL / RF-14 GESTIÓN DE USUARIOS
M_AUT = ["MET-45", "MET-51", "MET-55"]; M_PER = ["MET-50"]; M_USR = ["MET-46", "MET-47", "MET-48", "MET-53"]
def sin_sesion(c, rutas):
    return {r: (c.get(r, seguir=False)[0], c.location) for r in rutas}
RUTAS_ENC = ["/", "/productos", "/productos/nuevo", "/movimientos/nuevo", "/alertas", "/historial", "/reportes", "/cuenta"]
RUTAS_ADM = ["/configuracion", "/usuarios", "/usuarios/nuevo"]
def usuario_nuevo(c, nombre, completo="Usuario Nuevo", rol="ENCARGADO", clave="clave123", clave2=None):
    return c.post("/usuarios", dict(nombre_usuario=nombre, nombre_completo=completo, rol=rol, clave=clave, clave2=clave if clave2 is None else clave2))
def n_usuarios(): return int(sql("SELECT count(*) FROM usuarios")[0])

@caso("CP-110", "RF-13", "CU-14", "PE", "Inicio de sesión del administrador con credenciales válidas", "Usuario admin activo", "usuario=admin, contraseña=admin123", "Redirección al panel (HTTP 303) y mensaje de bienvenida con el rol", M_AUT, anonimo=True)
def _(c):
    s, b = c.login("admin", seguir=False); loc = c.location; _s2, panel = c.get("/")
    return OK(s == 303 and loc == "/" and "Bienvenido" in txt(panel) and "Administrador" in txt(panel), f"HTTP {s}; Location={loc}; panel con bienvenida={'Bienvenido' in txt(panel)}")
@caso("CP-111", "RF-13", "CU-14", "PE", "Inicio de sesión del encargado con credenciales válidas", "Usuario encargado activo", "usuario=encargado, contraseña=encargado123", "Redirección al panel y rol Encargado de almacén visible", M_AUT, anonimo=True)
def _(c):
    s, _b = c.login("encargado", seguir=False); _s2, panel = c.get("/")
    return OK(s == 303 and "Encargado de almacén" in txt(panel), f"HTTP {s}; rol visible={'Encargado de almacén' in txt(panel)}")
@caso("CP-112", "RF-13", "CU-14", "PE", "Contraseña incorrecta es rechazada", "Usuario admin activo", "usuario=admin, contraseña=mala", "HTTP 401, mensaje de error y sin sesión iniciada", M_AUT, anonimo=True)
def _(c):
    s, b = c.login("admin", "mala"); r = c.get("/productos", seguir=False)
    return OK(s == 401 and "incorrectos" in txt(b) and r[0] == 303, f"HTTP {s}; /productos sin sesión → HTTP {r[0]}")
@caso("CP-113", "RF-13", "CU-14", "PE", "Usuario inexistente recibe el mismo mensaje (no revela si la cuenta existe)", "—", "usuario=fantasma", "HTTP 401 con el mismo mensaje que una contraseña errónea", M_AUT, anonimo=True)
def _(c):
    s1, b1 = c.login("fantasma", "loquesea"); c2 = Cliente(); s2, b2 = c2.login("admin", "mala")
    m = lambda b: re.search(r'role="alert">([^<]*)<', b).group(1)
    return OK(s1 == 401 and m(b1) == m(b2), f"HTTP {s1}; mensaje igual al de clave errónea={m(b1) == m(b2)}")
@caso("CP-114", "RF-13", "CU-14", "VL", "Credenciales vacías son rechazadas", "—", "usuario='', contraseña=''", "HTTP 401 y sin sesión", M_AUT, anonimo=True)
def _(c):
    s, b = c.login("", ""); return OK(s == 401 and c.get("/", seguir=False)[0] == 303, f"HTTP {s}")
@caso("CP-115", "RF-13", "CU-14", "PE", "Cuenta desactivada no puede iniciar sesión", "Usuario 'inactivo' con activo=false", "usuario=inactivo, contraseña correcta", "HTTP 401 y sin sesión", M_AUT, anonimo=True)
def _(c):
    s, b = c.login("inactivo"); return OK(s == 401 and c.get("/", seguir=False)[0] == 303, f"HTTP {s}")
@caso("CP-116", "RF-13", "CU-14", "SIS", "Sin sesión, las pantallas protegidas redirigen al inicio de sesión", "Sin iniciar sesión", "GET de /, /productos, /movimientos/nuevo, /historial, /configuracion, /usuarios", "Todas responden HTTP 303 hacia /login", M_PER, anonimo=True)
def _(c):
    r = sin_sesion(c, ["/", "/productos", "/movimientos/nuevo", "/historial", "/reportes", "/configuracion", "/usuarios"])
    return OK(all(v == (303, "/login") for v in r.values()), "; ".join(f"{k}→{v[0]}" for k, v in r.items()))
@caso("CP-117", "RF-13", "CU-14", "SIS", "Sin sesión, la API responde HTTP 401 en JSON", "Sin iniciar sesión", "GET /api/existencias", "HTTP 401 y cuerpo con error", M_PER, anonimo=True)
def _(c):
    s, b = c.get("/api/existencias", seguir=False); return OK(s == 401 and "No autenticado" in b, f"HTTP {s}; {b.strip()[:40]}")
@caso("CP-118", "RF-13", "CU-14", "SIS", "Cerrar sesión invalida el acceso", "Sesión iniciada", "POST /logout", "Después, /productos redirige a /login", ["MET-52", "MET-50"])
def _(c):
    antes = c.get("/productos", seguir=False)[0]; c.post("/logout", {}); despues = c.get("/productos", seguir=False)
    return OK(antes == 200 and despues[0] == 303 and c.location == "/login", f"antes HTTP {antes}; después HTTP {despues[0]}")
@caso("CP-119", "RF-13", "CU-14", "TD", "Matriz de permisos del Encargado: funciones de almacén sí; configuración y usuarios no", "Sesión de encargado", "GET de 8 pantallas permitidas y 3 de administración", "Permitidas HTTP 200; administración HTTP 403", M_PER, anonimo=True)
def _(c):
    c.login("encargado"); ok_ = {r: c.get(r, seguir=False)[0] for r in RUTAS_ENC}; no_ = {r: c.get(r, seguir=False)[0] for r in RUTAS_ADM}
    return OK(all(v == 200 for v in ok_.values()) and all(v == 403 for v in no_.values()), f"permitidas={sorted(set(ok_.values()))}; administración={no_}")
@caso("CP-120", "RF-13", "CU-14", "TD", "Matriz de permisos del Administrador: acceso a todas las pantallas", "Sesión de administrador", "GET de las 11 pantallas", "Todas HTTP 200", M_PER)
def _(c):
    r = {x: c.get(x, seguir=False)[0] for x in RUTAS_ENC + RUTAS_ADM}; return OK(all(v == 200 for v in r.values()), f"códigos={sorted(set(r.values()))} ({len(r)} pantallas)")
@caso("CP-121", "RF-13", "CU-11", "SIS", "El Encargado no puede crear categorías ni restaurar respaldos (HTTP 403 y sin cambios)", "Sesión de encargado", "POST /configuracion/categorias; POST /configuracion/restaurar", "HTTP 403; sin categoría nueva", M_PER, anonimo=True)
def _(c):
    c.login("encargado"); n0 = sql("SELECT count(*) FROM categorias")[0]
    s1, _b = c.post("/configuracion/categorias", dict(nombre="Intrusa"), seguir=False); s2, _b = c.post("/configuracion/restaurar", dict(archivo="respaldo_20260101_000000_abcd.json"), seguir=False)
    return OK(s1 == 403 and s2 == 403 and sql("SELECT count(*) FROM categorias")[0] == n0, f"HTTP {s1} y {s2}")
@caso("CP-122", "RF-14", "CU-15", "SIS", "El Encargado no puede crear ni modificar usuarios (HTTP 403 y sin cambios)", "Sesión de encargado", "POST /usuarios; POST /usuarios/1/estado", "HTTP 403; sin usuario nuevo; admin sigue activo", M_PER, anonimo=True)
def _(c):
    c.login("encargado"); n0 = n_usuarios()
    s1, _b = usuario_nuevo(c, "intruso"); s2, _b = c.post("/usuarios/1/estado", dict(activo="0"))
    return OK(s1 == 403 and s2 == 403 and n_usuarios() == n0 and sql("SELECT activo FROM usuarios WHERE nombre_usuario='admin'")[0] == "t", f"HTTP {s1} y {s2}")
@caso("CP-123", "RF-13", "CU-04", "PE", "El Encargado registra producto y salida; el historial identifica al usuario", "Sesión de encargado", "Registrar AUD-1 (stock 6) y salida de 2", "Movimientos con usuario=encargado visibles en el historial", ["MET-05", "MET-11", "MET-30"], anonimo=True)
def _(c):
    c.login("encargado"); nuevo(c, "AUD-1", stock="6"); mover(c, "AUD-1", "SALIDA", "2"); _s, b = c.get("/historial?producto=" + id_de("AUD-1"))
    u = sql("SELECT string_agg(u.nombre_usuario, ',') FROM movimientos m JOIN usuarios u USING(id_usuario) WHERE m.id_producto=" + id_de("AUD-1"))[0]
    return OK(stock_de("AUD-1") == 4 and u == "encargado,encargado" and "encargado" in txt(b), f"stock={stock_de('AUD-1')}; usuarios en BD={u}")
@caso("CP-124", "RF-14", "CU-15", "PE", "El Administrador crea un usuario válido y este puede iniciar sesión", "Sesión de administrador", "usuario=maria, nombre='María Pérez', rol=ENCARGADO, contraseña=clave123", "Usuario en la lista; inicia sesión con su rol", M_USR)
def _(c):
    n0 = n_usuarios(); s, _b = usuario_nuevo(c, "maria", "María Pérez"); _s, lista_ = c.get("/usuarios"); c2 = Cliente(); s2, _b = c2.login("maria", "clave123", seguir=False)
    return OK(n_usuarios() == n0 + 1 and "maria" in lista_ and s2 == 303 and c2.get("/usuarios", seguir=False)[0] == 403, f"usuarios {n0}→{n_usuarios()}; login HTTP {s2}")
@caso("CP-125", "RF-14", "CU-15", "PE", "Se rechazan usuario duplicado, contraseña corta, confirmación distinta y rol inválido", "Sesión de administrador", "4 formularios inválidos", "Sin usuarios nuevos; mensajes de error", M_USR)
def _(c):
    n0 = n_usuarios(); r = [usuario_nuevo(c, "ADMIN"), usuario_nuevo(c, "corta", clave="123"), usuario_nuevo(c, "difiere", clave="clave123", clave2="otra123"), usuario_nuevo(c, "rolmal", rol="SUPER")]
    return OK(n_usuarios() == n0 and all(x[0] == 200 and ("error" in x[1]) for x in r), f"HTTP {[x[0] for x in r]}; usuarios={n_usuarios()}")
@caso("CP-126", "RF-14", "CU-15", "PE", "El Administrador cambia el rol de un usuario y el permiso cambia", "Sesión de administrador; encargado con sesión", "POST /usuarios/{encargado} rol=ADMINISTRADOR", "El encargado accede a /usuarios (antes 403)", M_USR)
def _(c):
    ide = sql("SELECT id_usuario FROM usuarios WHERE nombre_usuario='encargado'")[0]; c2 = Cliente(); c2.login("encargado"); antes = c2.get("/usuarios", seguir=False)[0]
    c.post(f"/usuarios/{ide}", dict(nombre_completo="Encargado de prueba", rol="ADMINISTRADOR", activo="1")); despues = c2.get("/usuarios", seguir=False)[0]
    return OK(antes == 403 and despues == 200, f"antes HTTP {antes}; después HTTP {despues}")
@caso("CP-127", "RF-14", "CU-15", "SIS", "Desactivar un usuario invalida su sesión abierta", "Encargado con sesión activa", "POST /usuarios/{encargado}/estado activo=0", "La siguiente solicitud del encargado redirige a /login", M_USR)
def _(c):
    ide = sql("SELECT id_usuario FROM usuarios WHERE nombre_usuario='encargado'")[0]; c2 = Cliente(); c2.login("encargado"); antes = c2.get("/productos", seguir=False)[0]
    c.post(f"/usuarios/{ide}/estado", dict(activo="0")); r = c2.get("/productos", seguir=False)
    return OK(antes == 200 and r[0] == 303 and c2.location == "/login", f"antes HTTP {antes}; después HTTP {r[0]} → {c2.location}")
@caso("CP-128", "RF-14", "CU-15", "SIS", "El administrador no puede desactivarse ni quitarse el rol a sí mismo", "Sesión de administrador", "POST /usuarios/{admin}/estado activo=0; editar rol=ENCARGADO", "Rechazado con mensaje; admin sigue activo y administrador", M_USR)
def _(c):
    ida = sql("SELECT id_usuario FROM usuarios WHERE nombre_usuario='admin'")[0]
    s1, b1 = c.post(f"/usuarios/{ida}/estado", dict(activo="0")); s2, b2 = c.post(f"/usuarios/{ida}", dict(nombre_completo="Admin", rol="ENCARGADO", activo="1"))
    return OK(sql("SELECT activo, rol FROM usuarios WHERE nombre_usuario='admin'")[0] == "t|ADMINISTRADOR" and "No puede desactivar" in txt(b1 + b2), "cuenta conservada")
@caso("CP-129", "RF-13", "CU-16", "PE", "Cambio de contraseña propia: exige la actual y permite ingresar con la nueva", "Sesión de encargado", "actual=mala (rechazo); actual=encargado123, nueva=nueva456", "Primero rechazado; después login con nueva OK y con la anterior falla", ["MET-49"], anonimo=True)
def _(c):
    c.login("encargado"); s1, b1 = c.post("/cuenta/clave", dict(actual="mala", nueva="nueva456", nueva2="nueva456")); c.post("/cuenta/clave", dict(actual="encargado123", nueva="nueva456", nueva2="nueva456"))
    c2 = Cliente(); viejo, _b = c2.login("encargado", "encargado123"); c3 = Cliente(); nuevo_, _b = c3.login("encargado", "nueva456", seguir=False)
    return OK("no es correcta" in txt(b1) and viejo == 401 and nuevo_ == 303, f"rechazo actual errónea={'no es correcta' in txt(b1)}; login anterior HTTP {viejo}; nueva HTTP {nuevo_}")
@caso("CP-130", "RNF-03", "CU-14", "SIS", "POST /login sin token CSRF es rechazado (HTTP 419)", "—", "POST /login sin _token", "HTTP 419", ["MET-39"], anonimo=True)
def _(c):
    s, _b = c.post("/login", dict(nombre_usuario="admin", clave="admin123"), token=False); return OK(s == 419, f"HTTP {s}")
@caso("CP-131", "RF-13", "CU-14", "SIS", "El menú muestra Usuarios y Configuración solo al Administrador", "Sesiones de ambos roles", "GET / con cada rol", "Administrador ve ambos enlaces; encargado ninguno", M_PER, anonimo=True)
def _(c):
    c.login("admin"); _s, a = c.get("/"); c2 = Cliente(); c2.login("encargado"); _s, e_ = c2.get("/")
    ver = lambda b: ('href="/usuarios"' in b, 'href="/configuracion"' in b)
    return OK(ver(a) == (True, True) and ver(e_) == (False, False), f"admin={ver(a)}; encargado={ver(e_)}")
@caso("CP-132", "RNF-01", "CU-10", "SIS", "El respaldo incluye a los usuarios y la restauración los recupera", "Sesión de administrador", "Respaldo; crear usuario 'temporal'; restaurar", "'temporal' desaparece; admin y encargado siguen pudiendo ingresar", ["MET-21", "MET-22"])
def _(c):
    c.post("/configuracion/respaldos", {}); nom = re.search(r'name="archivo" value="([^"]+)"', c.get("/configuracion")[1]).group(1)
    usuario_nuevo(c, "temporal"); antes = n_usuarios(); c.post("/configuracion/restaurar", dict(archivo=nom)); c2 = Cliente(); s, _b = c2.login("encargado", seguir=False)
    return OK(antes == 4 and n_usuarios() == 3 and s == 303, f"usuarios antes={antes}; después={n_usuarios()}; login encargado HTTP {s}")
@caso("CP-133", "RNF-03", "CU-14", "SIS", "Al iniciar sesión se renueva el identificador de sesión (previene fijación de sesión)", "—", "Cookie antes y después del login", "El identificador cambia", ["MET-55"], anonimo=True)
def _(c):
    c.get("/login"); antes = c.cookie(); c.login("admin"); despues = c.cookie(); return OK(antes and despues and antes != despues, "identificador renovado")
@caso("CP-134", "RNF-03", "CU-15", "SIS", "La contraseña no se guarda en texto plano", "Usuarios creados", "SELECT clave_hash FROM usuarios", "Hash bcrypt distinto de la contraseña", ["MET-46"])
def _(c):
    usuario_nuevo(c, "hashchk", clave="clave123"); h = sql("SELECT clave_hash FROM usuarios WHERE nombre_usuario='hashchk'")[0]
    return OK(h.startswith("$2y$") and "clave123" not in h, f"hash={h[:7]}… ({len(h)} caracteres)")

def iniciar_servidor():
    global _srv
    env = dict(os.environ, SC_DB_HOST=PG["host"], SC_DB_PORT=PG["port"], SC_DB_NAME=PG["db"], SC_DB_USER=PG["user"], SC_DB_PASS="stockcontrol")
    _srv = subprocess.Popen(["php", "-S", "127.0.0.1:8089", "-t", "public", "public/index.php"], cwd=RAIZ / "02_Software_PHP", env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    for _ in range(50):
        try: urllib.request.urlopen(BASE + "/api/existencias", timeout=1); return
        except urllib.error.HTTPError: return
        except Exception: time.sleep(0.1)
    raise RuntimeError("no inició el servidor PHP")
def reiniciar_servidor():
    _srv.terminate(); _srv.wait(); iniciar_servidor()

def main():
    subprocess.run(["psql", "-h", PG["host"], "-p", PG["port"], "-U", "postgres", "-c", f"CREATE DATABASE {PG['db']} OWNER {PG['user']}"], capture_output=True, env=ENV)
    iniciar_servidor(); res = []
    try:
        for k in CASOS:
            reset(); c = Cliente()
            if not k.get("anonimo"): c.login("admin")
            try: obt, ok = k["fn"](c)
            except Exception as e: obt, ok = f"EXCEPCIÓN {type(e).__name__}: {e}", False
            res.append({**{x: k[x] for x in ("id", "rf", "cu", "tec", "obj", "pre", "ent", "esp", "met")}, "obtenido": obt, "estado": "APROBADO" if ok else "FALLIDO"})
            print(f"{k['id']} {k['tec']:3} {'APROBADO' if ok else 'FALLIDO ':8} {k['obj'][:70]}")
    finally:
        _srv.terminate()
    ap = sum(r["estado"] == "APROBADO" for r in res)
    out = {"fecha": time.strftime("%Y-%m-%dT%H:%M:%S%z"), "total": len(res), "aprobados": ap, "fallidos": len(res) - ap, "casos": res}
    (AQUI / "resultados_caja_negra.json").write_text(json.dumps(out, indent=1, ensure_ascii=False), encoding="utf-8")
    print(f"\nTotal {len(res)}  aprobados {ap}  fallidos {len(res)-ap}")
    return 0 if ap == len(res) else 1

if __name__ == "__main__":
    sys.exit(main())
