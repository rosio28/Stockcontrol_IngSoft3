#!/usr/bin/env python3
"""Genera los diagramas de flujo, grafos de flujo de control y grafos con regiones (PNG+SVG) de los dos módulos Java
y verifica que las regiones definidas cumplan: cada arista limita exactamente 2 regiones y R = E - N + 2."""
import json, pathlib, subprocess, collections, sys
import matplotlib; matplotlib.use("Agg")
import matplotlib.pyplot as plt
from matplotlib.patches import Circle, FancyArrowPatch, Ellipse
sys.path.insert(0, str(pathlib.Path(__file__).parent)); from grafos_control import M
AQUI = pathlib.Path(__file__).resolve().parent; OUT = AQUI.parent.parent / "04_Diagramas"

# --- disposición manual (x, y con y hacia abajo) y rutas de aristas con puntos intermedios
L = {
 "M1": dict(
  pos={1:(0,0),2:(4.5,0),3:(0,1.6),4:(4.5,1.6),5:(0,3.2),6:(-3,4.8),7:(-6.5,4.8),8:(-3,6.6),9:(2,4.8),10:(2,6.6),11:(4.2,8.2),12:(2,8.2),13:(5,4.8),14:(0,9.6)},
  barra=(-7.2, 9.2, 12.6),  # x0, x1, y
  rutas={(2,15):[(8.5,0),(8.5,12.6)], (4,15):[(7.4,1.6),(7.4,12.6)], (13,15):[(6.3,4.8),(6.3,12.6)], (11,15):[(4.2,12.6)], (7,15):[(-6.5,12.6)], (14,15):[(0,12.6)]},
  regiones={"R1":(-4.7,8.6,[7,6,8,14,15]),"R2":(-0.3,6.7,[6,5,9,10,12,14,8]),"R3":(2.4,10.6,[10,11,15,14,12]),"R4":(5.3,10.4,[9,13,15,11,10]),"R5":(3.4,3.1,[3,4,15,13,9,5]),"R6":(3.0,0.8,[1,2,15,4,3]),"R7":(-8.2,2.0,[1,2,15,7,6,5,3])}),
 "M2": dict(
  pos={1:(0,0),2:(4,0),3:(0,1.6),4:(4,1.6),5:(0,3.2),6:(4,3.2),7:(0,4.8),8:(3,6.4),9:(0,6.4)},
  barra=(-1.2, 8.8, 9.0),
  rutas={(2,10):[(8,0),(8,9.0)], (4,10):[(7,1.6),(7,9.0)], (6,10):[(6,3.2),(6,9.0)], (8,10):[(3,9.0)], (9,10):[(0,9.0)]},
  regiones={"R1":(1.5,7.7,[7,8,10,9]),"R2":(2.3,4.0,[5,6,10,8,7]),"R3":(2.2,2.4,[3,4,10,6,5]),"R4":(3.4,0.8,[1,2,10,4,3]),"R5":(-1.8,3.0,[1,2,10,9,7,5,3])}),
}
FIN = {"M1": 15, "M2": 10}
COL = dict(dec="#fbe3b0", proc="#d6ecf5", fin="#e3e3e3", borde="#26435a")

def puerto(L1, a, b):
    """Punto de llegada al nodo Fin (barra) para la arista a→b."""
    return None

def geometria(k):
    l = L[k]; fin = FIN[k]; x0, x1, yb = l["barra"]; pos = dict(l["pos"]); pos[fin] = ((x0 + x1) / 2, yb + 0.35)
    return pos, (x0, x1, yb)

def poli(k, a, b, pos):
    l = L[k]; fin = FIN[k]
    if b == fin:
        pts = [pos[a]] + l["rutas"][(a, b)]
        return pts
    return [pos[a], pos[b]]

def recorta(p, q, r=0.42):  # acortar al borde del círculo
    dx, dy = q[0] - p[0], q[1] - p[1]; d = (dx * dx + dy * dy) ** .5
    return (p[0] + dx / d * r, p[1] + dy / d * r)

def verificar_regiones(k):
    m = M[k]; l = L[k]; c = collections.Counter()
    ar = {frozenset((a, b)) for a, b, _ in m["aristas"]}
    for nombre, (_, _, ciclo) in l["regiones"].items():
        for i in range(len(ciclo)):
            e = frozenset((ciclo[i], ciclo[(i + 1) % len(ciclo)]))
            assert e in ar, f"{k} {nombre}: {sorted(e)} no es arista"
            c[e] += 1
    malas = [sorted(e) for e in ar if c[e] != 2]
    N, E = len(m["nodos"]), len(m["aristas"])
    assert not malas, f"{k}: aristas que no limitan exactamente 2 regiones: {malas}"
    assert len(l["regiones"]) == E - N + 2, f"{k}: R={len(l['regiones'])} ≠ {E-N+2}"
    return len(l["regiones"])

def dibujar_grafo(k, regiones, destino):
    m = M[k]; pos, (x0, x1, yb) = geometria(k); fin = FIN[k]
    fig, ax = plt.subplots(figsize=(11.5, 12.5 if k == "M1" else 8.5)); ax.set_aspect("equal"); ax.axis("off")
    for a, b, et in m["aristas"]:
        pts = poli(k, a, b, pos); pts = [recorta(pts[0], pts[1])] + pts[1:]
        if b != fin: pts[-1] = recorta(pts[-1], pts[0] if len(pts) == 2 else pts[-2]) if False else pts[-1]
        if b != fin:
            p, q = pts[0], pos[b]; dx, dy = q[0] - p[0], q[1] - p[1]; d = (dx * dx + dy * dy) ** .5; pts = [p, (q[0] - dx / d * .42, q[1] - dy / d * .42)]
        xs, ys = [p[0] for p in pts], [p[1] for p in pts]
        ax.plot(xs[:-1], ys[:-1], color=COL["borde"], lw=1.6, zorder=1, solid_capstyle="round")
        ax.add_patch(FancyArrowPatch((xs[-2], ys[-2]), (xs[-1], ys[-1]), arrowstyle="-|>", mutation_scale=14, color=COL["borde"], lw=1.6, zorder=1))
        if et:
            mx, my = (pts[0][0] + pts[1][0]) / 2, (pts[0][1] + pts[1][1]) / 2
            ax.text(mx + (0.22 if pts[1][0] >= pts[0][0] else -0.22), my - 0.1, "Sí" if et == "V" else "No", fontsize=9, color="#7a3b00", ha="center", va="bottom", fontweight="bold", zorder=4)
    ax.add_patch(plt.Rectangle((x0, yb), x1 - x0, 0.7, fc=COL["fin"], ec=COL["borde"], lw=1.6, zorder=2))
    ax.text((x0 + x1) / 2, yb + 0.35, f"{fin}  Fin", ha="center", va="center", fontsize=11, fontweight="bold", zorder=3)
    for n, (rot, tipo, d) in m["nodos"].items():
        if n == fin: continue
        x, y = pos[n]; ax.add_patch(Circle((x, y), 0.42, fc=COL["dec"] if tipo == "decision" else COL["proc"], ec=COL["borde"], lw=2.4 if tipo == "decision" else 1.4, zorder=3))
        ax.text(x, y, str(n), ha="center", va="center", fontsize=11, fontweight="bold", zorder=4)
    if regiones:
        for nombre, (rx, ry, _) in L[k]["regiones"].items():
            ax.add_patch(Ellipse((rx, ry), 1.7, 0.8, fc="#fff8e1" if nombre != "R" + str(len(L[k]["regiones"])) else "#eef2ff", ec="#b8860b", lw=1.4, ls="--", zorder=2))
            ax.text(rx, ry, nombre, ha="center", va="center", fontsize=11, color="#7a5b00", fontweight="bold", zorder=3)
    xs_all = [p[0] for p in pos.values()] + [x0, x1] + [pt[0] for r in L[k]["rutas"].values() for pt in r] + [L[k]["regiones"][r][0] for r in L[k]["regiones"]]
    ys_all = [p[1] for p in pos.values()] + [yb + .7]
    ax.set_xlim(min(xs_all) - 1.6, max(xs_all) + 1.6); ax.set_ylim(max(ys_all) + 1.2, min(ys_all) - 1.8)
    tit = f"Grafo de flujo de control con regiones — {m['nombre']}" if regiones else f"Grafo de flujo de control — {m['nombre']}"
    ax.set_title(tit + f"\nN = {len(m['nodos'])}, E = {len(m['aristas'])}, D = {sum(1 for v in m['nodos'].values() if v[1]=='decision')}" + (f", regiones = {len(L[k]['regiones'])} (R{len(L[k]['regiones'])} = exterior)" if regiones else ""), fontsize=12, fontweight="bold", color="#1c2733")
    leyenda = [plt.Line2D([0], [0], marker="o", color="w", mfc=COL["dec"], mec=COL["borde"], mew=2, ms=11, label="Nodo de decisión"), plt.Line2D([0], [0], marker="o", color="w", mfc=COL["proc"], mec=COL["borde"], ms=11, label="Nodo de proceso / retorno")]
    ax.legend(handles=leyenda, loc="lower left", frameon=False, fontsize=9)
    fig.tight_layout(); fig.savefig(str(destino) + ".png", dpi=200); fig.savefig(str(destino) + ".svg"); plt.close(fig)

def dibujar_flujo(k, destino):
    m = M[k]; fin = FIN[k]; g = ['digraph F { rankdir=TB; fontname="Helvetica"; nodesep=0.45; ranksep=0.42; node [fontname="Helvetica", fontsize=11, style=filled, fillcolor="#d6ecf5", color="#26435a"]; edge [fontname="Helvetica", fontsize=10, color="#26435a"];']
    g.append('inicio [label="Inicio", shape=oval, fillcolor="#c9e8d3"];')
    for n, (rot, tipo, d) in m["nodos"].items():
        if n == fin: g.append(f'n{n} [label="Fin", shape=oval, fillcolor="#e3e3e3"];'); continue
        lab = f"({n}) {rot}" + (f"\\n[{d}]" if d else "")
        if tipo == "decision": g.append(f'n{n} [label="{lab}", shape=diamond, fillcolor="#fbe3b0", margin="0.05,0.02"];')
        else: g.append(f'n{n} [label="({n}) {rot}", shape=box, style="rounded,filled"];')
    g.append(f"inicio -> n1;")
    for a, b, et in m["aristas"]:
        g.append(f'n{a} -> n{b}' + (f' [label="{"Sí" if et=="V" else "No"}"]' if et else "") + ";")
    g.append('labelloc=t; label=<<B>Diagrama de flujo — %s</B>>; }' % m["nombre"])
    src = "\n".join(g); pathlib.Path(str(destino) + ".dot").write_text(src, encoding="utf-8")
    for fmt in ("png", "svg"):
        subprocess.run(["dot", f"-T{fmt}", "-Gdpi=200", str(destino) + ".dot", "-o", str(destino) + "." + fmt], check=True)

if __name__ == "__main__":
    nombres = {"M1": ("24_flujo_java_actualizacion_stock", "25_grafo_java_actualizacion_stock", "26_regiones_java_actualizacion_stock"),
               "M2": ("27_flujo_java_verificacion_stock_minimo", "28_grafo_java_verificacion_stock_minimo", "29_regiones_java_verificacion_stock_minimo")}
    for k, (f, g, r) in nombres.items():
        n = verificar_regiones(k); print(k, "regiones verificadas:", n)
        dibujar_flujo(k, OUT / f); dibujar_grafo(k, False, OUT / g); dibujar_grafo(k, True, OUT / r)
