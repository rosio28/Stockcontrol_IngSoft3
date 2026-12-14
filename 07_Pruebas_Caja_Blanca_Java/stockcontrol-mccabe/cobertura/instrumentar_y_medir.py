#!/usr/bin/env python3
"""Mide cobertura de sentencias y decisiones de los dos módulos Java mediante sondas.
Alternativa a JaCoCo (no disponible en este entorno por red). Instrumenta COPIAS de las fuentes:
 - cada sentencia ejecutable del cuerpo del método -> Cob.s("M.n");
 - cada condición de `if` -> Cob.d("M.Dn", cond)  (se exige resultado verdadero y falso).
Uso: python3 instrumentar_y_medir.py [todas|caminos]
"""
import re, subprocess, sys, shutil, pathlib, json
RAIZ = pathlib.Path(__file__).resolve().parents[1]
SRC = RAIZ / "src/main/java/bo/umsa/stockcontrol"
OUT = pathlib.Path("/var/tmp/sc_cob"); shutil.rmtree(OUT, ignore_errors=True); (OUT/"src").mkdir(parents=True); (OUT/"cls").mkdir()
modo = sys.argv[1] if len(sys.argv) > 1 else "todas"
MODULOS = {"M1": ("ActualizacionStock.java", "actualizarStock"), "M2": ("VerificacionStockMinimo.java", "verificar")}
total_s, total_d = {}, {}
for mod, (archivo, metodo) in MODULOS.items():
    lineas = (SRC/archivo).read_text(encoding="utf-8").splitlines()
    dentro, nivel, n_s, n_d, nuevo = False, 0, 0, 0, []
    for ln in lineas:
        t = ln.strip()
        if not dentro and re.search(r"public static \w+ " + metodo + r"\(", t):
            dentro = True; nivel = ln.count("{") - ln.count("}"); nuevo.append(ln); continue
        if dentro:
            nivel += ln.count("{") - ln.count("}")
            m = re.match(r"^(\s*)(\} else )?if \((.*)\) \{(\s*//.*)?$", ln)
            if m:
                n_d += 1; ident = f"{mod}.D{n_d}"; total_d[ident] = 1
                ln = f'{m.group(1)}{m.group(2) or ""}if (Cob.d("{ident}", {m.group(3)})) {{{m.group(4) or ""}'
            elif t.endswith(";") and not re.match(r"^(int|String|boolean)\s+\w+;$", t) and not t.startswith("//"):
                n_s += 1; ident = f"{mod}.S{n_s}"; total_s[ident] = 1
                ind = re.match(r"^(\s*)", ln).group(1)
                ln = f'{ind}Cob.s("{ident}"); {t}'
            if nivel <= 0: dentro = False
        nuevo.append(ln)
    (OUT/"src"/archivo).write_text("\n".join(nuevo) + "\n", encoding="utf-8")
mod_arch = {a for a, _ in MODULOS.values()}
fuentes = [str(p) for p in OUT.glob("src/*.java")] + [str(p) for p in SRC.glob("*.java") if p.name not in mod_arch and p.name != "Demostracion.java"]
fuentes += [str(RAIZ/"cobertura/Cob.java"), str(RAIZ/"ejecutor/EjecutorPruebas.java")]
subprocess.run(["javac", "-encoding", "UTF-8", "-d", str(OUT/"cls")] + fuentes, check=True, capture_output=True)
r = subprocess.run(["java", "-Dstdout.encoding=UTF-8", "-cp", str(OUT/"cls"), "bo.umsa.stockcontrol.EjecutorPruebas", modo], capture_output=True, text=True, encoding="utf-8")
sal = r.stdout
sent = set((re.search(r"COB_SENT=(.*)", sal).group(1)).split(",")) - {""}
dec = set((re.search(r"COB_DEC=(.*)", sal).group(1)).split(",")) - {""}
res = {"modo": modo, "pruebas": re.search(r"Total: .*", sal).group(0)}
for mod in MODULOS:
    ts = [k for k in total_s if k.startswith(mod+".")]; td = [k for k in total_d if k.startswith(mod+".")]
    cs = [k for k in ts if k in sent]
    outcomes = [f"{k}:{v}" for k in td for v in "TF"]; cd = [o for o in outcomes if o in dec]
    res[mod] = {"sentencias_total": len(ts), "sentencias_cubiertas": len(cs), "cobertura_sentencias_%": round(100*len(cs)/len(ts), 1),
                "resultados_decision_total": len(outcomes), "resultados_decision_cubiertos": len(cd), "cobertura_decisiones_%": round(100*len(cd)/len(outcomes), 1),
                "decisiones": len(td), "sin_cubrir": [k for k in ts if k not in sent] + [o for o in outcomes if o not in dec]}
print(json.dumps(res, indent=2, ensure_ascii=False))
