"""Genera Hoja_verificacion_pruebas.xlsx a partir del modelo de trazabilidad y de las pruebas PHP (para que el usuario marque Pasa / No pasa)."""
import json, re, glob, pathlib
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.worksheet.datavalidation import DataValidation
R = pathlib.Path(__file__).resolve().parent.parent
m = json.load(open(R / "05_Trazabilidad_ReqView/modelo_trazabilidad.json", encoding="utf-8"))
wb = Workbook(); hf = PatternFill("solid", fgColor="1F3A5F"); th = Side(style="thin", color="999999")
def hoja(nombre, cols, filas, anchos):
    ws = wb.create_sheet(nombre); ws.append(cols)
    for c in ws[1]: c.font = Font(bold=True, color="FFFFFF"); c.fill = hf; c.alignment = Alignment(wrap_text=True, vertical="center")
    for f in filas: ws.append(f)
    for i, a in enumerate(anchos): ws.column_dimensions[chr(65 + i)].width = a
    for r in ws.iter_rows(min_row=2):
        for c in r: c.alignment = Alignment(wrap_text=True, vertical="top"); c.border = Border(top=th, bottom=th, left=th, right=th)
    n = len(cols); dv = DataValidation(type="list", formula1='"Pasa,No pasa,No ejecutado"', allow_blank=True); ws.add_data_validation(dv)
    dv.add(f"{chr(64 + n - 1)}2:{chr(64 + n - 1)}{ws.max_row + 200}"); ws.freeze_panes = "B2"; ws.auto_filter.ref = ws.dimensions
cols = ["ID", "Requerimiento", "Caso de uso", "Técnica", "Objetivo", "Precondición", "Entrada", "Resultado esperado", "Resultado obtenido (mi ejecución)", "Estado en el informe", "Verificado por usted", "Observaciones"]
fila = lambda c: [c["id"], c["rf"], c["cu"], c["tec"], c["obj"], c.get("pre", ""), c.get("ent", ""), c.get("esp", ""), c.get("obtenido", ""), c["estado"].capitalize(), "", ""]
an = [10, 12, 9, 8, 40, 28, 40, 36, 40, 12, 16, 30]; cp = list(m["CP"].values())
hoja("Caja negra", cols, [fila(c) for c in cp if c["tec"] != "CB"], an)
hoja("Caja blanca Java", cols, [fila(c) for c in cp if c["tec"] == "CB"], an)
filas = []
for f in sorted(glob.glob(str(R / "02_Software_PHP/tests/*/*Test.php"))):
    for mm in re.finditer(r"function (test\w+)", open(f, encoding="utf-8").read()): filas.append([pathlib.Path(f).stem, mm.group(1), "Automática (php tests/ejecutar.php)", "", "", ""])
hoja("Pruebas PHP automáticas", ["Clase de prueba", "Método", "Cómo se ejecuta", "Resultado en mi ejecución", "Verificado por usted", "Observaciones"], filas, [38, 60, 34, 24, 18, 30])
del wb["Sheet"]; wb.save(R / "06_Pruebas_Caja_Negra/Hoja_verificacion_pruebas.xlsx"); print(len([c for c in cp if c["tec"] != "CB"]), "casos de caja negra;", len(filas), "pruebas PHP")
