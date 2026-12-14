#!/usr/bin/env python3
"""Grafos de flujo de control de los dos módulos Java: definición, verificación de V(G) por 3 métodos
(regiones, aristas-nodos, decisiones) y caminos independientes. Genera cfg_modulos.json."""
import json, math, subprocess, itertools, pathlib, collections
AQUI = pathlib.Path(__file__).resolve().parent

M = {
 "M1": {
  "nombre": "Actualización de stock", "clase": "ActualizacionStock.actualizarStock(int stockActual, String tipo, int cantidad)",
  "nodos": {  # id: (rotulo, tipo, línea de código)
   1: ("if (stockActual < 0)", "decision", "D1"), 2: ("return error(STOCK_ACTUAL_INVALIDO)", "proceso", ""),
   3: ("if (cantidad <= 0)", "decision", "D2"), 4: ("return error(CANTIDAD_INVALIDA)", "proceso", ""),
   5: ("if (TIPO_ENTRADA.equals(tipo))", "decision", "D3"), 6: ("if (cantidad > STOCK_MAXIMO - stockActual)", "decision", "D4"),
   7: ("return error(STOCK_EXCEDIDO)", "proceso", ""), 8: ("nuevoStock = stockActual + cantidad", "proceso", ""),
   9: ("else if (TIPO_SALIDA.equals(tipo))", "decision", "D5"), 10: ("if (cantidad > stockActual)", "decision", "D6"),
   11: ("return error(STOCK_INSUFICIENTE)", "proceso", ""), 12: ("nuevoStock = stockActual - cantidad", "proceso", ""),
   13: ("return error(TIPO_INVALIDO)", "proceso", ""), 14: ("return ok(nuevoStock)", "proceso", ""), 15: ("Fin", "fin", "")},
  "aristas": [(1,2,"V"),(1,3,"F"),(2,15,""),(3,4,"V"),(3,5,"F"),(4,15,""),(5,6,"V"),(5,9,"F"),(6,7,"V"),(6,8,"F"),(7,15,""),(8,14,""),
              (9,10,"V"),(9,13,"F"),(10,11,"V"),(10,12,"F"),(11,15,""),(12,14,""),(13,15,""),(14,15,"")],
  "caminos": [("CP1-1",[1,2,15],"stockActual < 0"),("CP1-2",[1,3,4,15],"stockActual ≥ 0 ∧ cantidad ≤ 0"),("CP1-3",[1,3,5,6,7,15],"ENTRADA ∧ cantidad > MAX − stock"),
              ("CP1-4",[1,3,5,6,8,14,15],"ENTRADA válida"),("CP1-5",[1,3,5,9,10,11,15],"SALIDA ∧ cantidad > stock"),("CP1-6",[1,3,5,9,10,12,14,15],"SALIDA válida"),
              ("CP1-7",[1,3,5,9,13,15],"tipo distinto de ENTRADA y SALIDA")],
  "datos": {"CP1-1":"(-1, ENTRADA, 5)","CP1-2":"(10, ENTRADA, 0)","CP1-3":"(10000000, ENTRADA, 1)","CP1-4":"(10, ENTRADA, 5)","CP1-5":"(10, SALIDA, 11)","CP1-6":"(10, SALIDA, 4)","CP1-7":"(10, AJUSTE, 1)"},
  "esperado": {"CP1-1":"ERROR STOCK_ACTUAL_INVALIDO","CP1-2":"ERROR CANTIDAD_INVALIDA","CP1-3":"ERROR STOCK_EXCEDIDO","CP1-4":"OK nuevoStock=15","CP1-5":"ERROR STOCK_INSUFICIENTE","CP1-6":"OK nuevoStock=6","CP1-7":"ERROR TIPO_INVALIDO"}},
 "M2": {
  "nombre": "Verificación de stock mínimo", "clase": "VerificacionStockMinimo.verificar(int stock, int stockMinimo)",
  "nodos": {1: ("if (stock < 0)", "decision", "D1"), 2: ("return error(STOCK_INVALIDO)", "proceso", ""), 3: ("if (stockMinimo < 0)", "decision", "D2"),
            4: ("return error(MINIMO_INVALIDO)", "proceso", ""), 5: ("if (stock == 0)", "decision", "D3"), 6: ("return AGOTADO", "proceso", ""),
            7: ("if (stock <= stockMinimo)", "decision", "D4"), 8: ("return BAJO", "proceso", ""), 9: ("return NORMAL", "proceso", ""), 10: ("Fin", "fin", "")},
  "aristas": [(1,2,"V"),(1,3,"F"),(2,10,""),(3,4,"V"),(3,5,"F"),(4,10,""),(5,6,"V"),(5,7,"F"),(6,10,""),(7,8,"V"),(7,9,"F"),(8,10,""),(9,10,"")],
  "caminos": [("CP2-1",[1,2,10],"stock < 0"),("CP2-2",[1,3,4,10],"stock ≥ 0 ∧ stockMinimo < 0"),("CP2-3",[1,3,5,6,10],"stock = 0"),
              ("CP2-4",[1,3,5,7,8,10],"0 < stock ≤ stockMinimo"),("CP2-5",[1,3,5,7,9,10],"stock > stockMinimo")],
  "datos": {"CP2-1":"(-1, 5)","CP2-2":"(3, -1)","CP2-3":"(0, 5)","CP2-4":"(1, 5)","CP2-5":"(6, 5)"},
  "esperado": {"CP2-1":"ERROR STOCK_INVALIDO","CP2-2":"ERROR MINIMO_INVALIDO","CP2-3":"AGOTADO","CP2-4":"BAJO","CP2-5":"NORMAL"}},
}

def pos_dot(m):
    """Posiciones con graphviz (solo para obtener coordenadas); los dibujos finales usan matplotlib."""
    g = ["digraph G { rankdir=TB; splines=line; nodesep=0.9; ranksep=0.7; node[shape=circle,width=0.5,fixedsize=true];"]
    for n in m["nodos"]: g.append(f"{n};")
    for a, b, _ in m["aristas"]: g.append(f"{a}->{b};")
    g.append("}")
    out = subprocess.run(["dot", "-Tplain"], input="\n".join(g), capture_output=True, text=True).stdout
    p = {}
    for l in out.splitlines():
        t = l.split()
        if t and t[0] == "node": p[int(t[1])] = (float(t[2]), float(t[3]))
    return p

def analizar(k, m, pos):
    N = len(m["nodos"]); E = len(m["aristas"]); D = sum(1 for v in m["nodos"].values() if v[1] == "decision")
    # grados de salida de decisiones = 2
    sal = collections.Counter(a for a, _, _ in m["aristas"])
    assert all(sal[n] == 2 for n, v in m["nodos"].items() if v[1] == "decision")
    # caras (regiones) a partir de la geometría: sistema de rotación por ángulo
    adj = collections.defaultdict(list)
    for a, b, _ in m["aristas"]: adj[a].append(b); adj[b].append(a)
    ang = lambda u, v: math.atan2(pos[v][1] - pos[u][1], pos[v][0] - pos[u][0])
    rot = {u: sorted(vs, key=lambda v: ang(u, v)) for u, vs in adj.items()}
    vistos, caras = set(), []
    for a, b, _ in m["aristas"]:
        for u, v in ((a, b), (b, a)):
            if (u, v) in vistos: continue
            cara, x, y = [], u, v
            while (x, y) not in vistos:
                vistos.add((x, y)); cara.append(x)
                i = rot[y].index(x); z = rot[y][(i - 1) % len(rot[y])]   # giro consistente
                x, y = y, z
            caras.append(cara)
    return dict(N=N, E=E, D=D, R_geom=len(caras), V_regiones=len(caras), V_aristas_nodos=E - N + 2, V_decisiones=D + 1, caras=caras)

if __name__ == "__main__":
    out = {}
    for k, m in M.items():
        pos = pos_dot(m); r = analizar(k, m, pos)
        print(k, {x: r[x] for x in ("N", "E", "D", "V_regiones", "V_aristas_nodos", "V_decisiones")}, "caminos:", len(m["caminos"]))
        out[k] = {**{x: m[x] for x in ("nombre", "clase", "caminos", "datos", "esperado")}, "nodos": {n: v for n, v in m["nodos"].items()}, "aristas": m["aristas"], **{x: r[x] for x in ("N", "E", "D", "V_regiones", "V_aristas_nodos", "V_decisiones", "caras")}, "pos_dot": pos}
    (AQUI / "cfg_modulos.json").write_text(json.dumps(out, ensure_ascii=False, indent=1), encoding="utf-8")
