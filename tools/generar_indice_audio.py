#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
generar_indice_audio.py — arma public/audio/gn_indice.json
=========================================================
El indice une el TEXTO en guarani (como se ve en pantalla) con su audio. El script
public/js/audio-gn.js lo usa para poner el boton 🔊 junto a cada frase que tiene audio.

Uso (desde la carpeta del proyecto; necesita:  pip install openpyxl):
    python tools/generar_indice_audio.py Planilla_Guarani_Final.xlsx

Lee la planilla (columna «Texto en guaraní para grabar» + «Nombre del archivo»), mira que el MP3 exista en
public/audio/... y escribe:
  • public/audio/gn_indice.json  — frases completas (texto -> MP3).
  • public/audio/gn_frases.json  — frases con parte variable, armadas con pedacitos (ver RECETAS):
        frase grabada + audio del viaje / de la figurita / del número (0 a 9).
Las demás frases con variable ({nombre} dentro de un problema, {fruta}, números de dos cifras…) no tienen audio:
el texto se lee en pantalla.
Vuelvalo a correr cada vez que cambie un texto o se agregue un audio.
"""
import json, re, sys, unicodedata
from pathlib import Path

# Textos de pantalla que difieren del texto grabado (clave = texto de pantalla, valor = archivo sin extension)
ALIAS = {
    "Tape mbo'ehaópe": 'camino_nombre',
}

# Frases con parte variable que SÍ suenan. Clave = nombre del archivo de la planilla («A decidir»).
# Valor = pedacitos en orden: un archivo (sin .mp3) o «@variable» (viaje, figurita, n).
# Se grabaron SIN la variable, así que:
#   • si la variable va al final o al medio sin audio propio, se reproduce la frase tal cual (nombre, número o fruta
#     se leen en pantalla);
#   • si la variable tiene audio propio (viaje, figurita, número 0-9), se intercala.
# numeros_ui_intro se cortó en dos (…_a / …_b) en la pausa donde iba el nombre del viaje.
RECETAS = {
    'com_ingreso_bienvenida':   ['com_ingreso_bienvenida'],
    'com_cumple_saludo':        ['com_cumple_saludo'],
    'com_ingreso_burbujaSigue': ['com_ingreso_burbujaSigue'],
    'suma_frase_suma':          ['suma_frase_suma'],
    'suma_frase_resta':         ['suma_frase_resta'],      # el audio es más corto que el texto (decisión de la autora)
    'numeros_ui_hoy1':          ['numeros_ui_hoy1'],       # idem
    'numeros_ui_ciclo':         ['numeros_ui_ciclo'],      # idem
    # Problemas del camino (llevan {nombre}, {n1}, {n2}, {n3}): suena el audio grabado, que es más corto que el texto.
    'camino_prob_suma_mandioca': ['camino_prob_suma_mandioca'],
    'camino_prob_resta_pesca': ['camino_prob_resta_pesca'],
    'camino_prob_suma_corral': ['camino_prob_suma_corral'],
    'camino_prob_resta_corral': ['camino_prob_resta_corral'],
    'camino_prob_falta_corral': ['camino_prob_falta_corral'],
    'camino_prob_dos_pasos_vende_hornea': ['camino_prob_dos_pasos_vende_hornea'],
    'camino_prob_dos_pasos_hornea_vende': ['camino_prob_dos_pasos_hornea_vende'],
    'camino_prob_dos_pasos_falta': ['camino_prob_dos_pasos_falta'],
    'com_descanso_minutos':     ['@n', 'com_descanso_minutos'],
    'numeros_ui_viajeN':        ['numeros_ui_viajeN', '@n'],
    'numeros_ui_finTexto':      ['numeros_ui_finTexto', '@figurita'],
    'numeros_ui_intro':         ['numeros_ui_intro_a', '@viaje', 'numeros_ui_intro_b'],
}

def clave(s):
    """Nombre de archivo sin tildes y en minúsculas: «suma_fruta_limón» y «suma_fruta_limon» son el mismo audio."""
    s = unicodedata.normalize('NFD', str(s))
    return ''.join(c for c in s if not unicodedata.category(c).startswith('M')).lower()

def norm(s):
    s = unicodedata.normalize('NFD', s or '')
    s = ''.join(c for c in s if not unicodedata.category(c).startswith('M')).lower()
    return ''.join(c for c in s if c.isalnum())

def main():
    if len(sys.argv) < 2:
        print(__doc__); sys.exit(1)
    import openpyxl
    raiz = Path('public/audio')
    mp3 = {clave(p.stem): p.relative_to(raiz).as_posix() for p in raiz.rglob('*.mp3')}
    wb = openpyxl.load_workbook(sys.argv[1], read_only=True, data_only=True)
    idx, sin_audio, con_variable, repetidos = {}, [], [], []
    plantillas = {}                      # nombre de archivo (minúsculas) -> texto con {variables}
    variables = {'viaje': {}, 'figurita': {}, 'n': {}}
    for ws in wb.worksheets:
        filas = list(ws.iter_rows(values_only=True))
        if not filas: continue
        cab = [str(c or '').strip().lower() for c in filas[0]]
        if 'texto en guaraní para grabar' in cab:
            ct, cn = cab.index('texto en guaraní para grabar'), cab.index('nombre del archivo')
        elif any(c.startswith('texto en guaraní del sistema') for c in cab):
            ct = next(i for i, c in enumerate(cab) if c.startswith('texto en guaraní del sistema'))
            cn = cab.index('nombre propuesto')
        else:
            continue
        for f in filas[1:]:
            texto, nombre = f[ct], f[cn]
            if not texto or not nombre: continue
            stem = clave(Path(str(nombre)).stem)
            etiqueta = str(f[1] or '')
            ruta_var = mp3.get(stem)
            if ruta_var and etiqueta.startswith('Nombre del viaje'):
                variables['viaje'][norm(str(texto))] = ruta_var
            elif ruta_var and etiqueta.startswith('Nombre de la figurita'):
                variables['figurita'][norm(str(texto))] = ruta_var
            elif ruta_var and etiqueta.startswith('Numeral de la tarjeta '):
                variables['n'][etiqueta.rsplit(' ', 1)[1]] = ruta_var
            if re.search(r'\{[^}]+\}', str(texto)):
                con_variable.append(stem); plantillas[stem] = str(texto).strip(); continue
            ruta = mp3.get(stem)
            if not ruta:
                sin_audio.append(stem); continue
            k = norm(str(texto))
            if k in idx and idx[k] != ruta: repetidos.append(stem)
            idx.setdefault(k, ruta)
    for texto, stem in ALIAS.items():
        if clave(stem) in mp3: idx[norm(texto)] = mp3[clave(stem)]
    salida = raiz / 'gn_indice.json'
    salida.write_text(json.dumps(idx, ensure_ascii=False, separators=(',', ':'), sort_keys=True), encoding='utf-8')
    print(f'{len(idx)} frases con audio -> {salida}')

    frases, avisos = [], []
    for archivo, partes in RECETAS.items():
        plantilla = plantillas.get(clave(archivo))
        if not plantilla:
            avisos.append(f'{archivo}: no está en la hoja «A decidir» de la planilla'); continue
        rutas = []
        for p in partes:
            if p.startswith('@'): rutas.append(p)
            elif clave(p) in mp3: rutas.append(mp3[clave(p)])
            else: avisos.append(f'{archivo}: falta el MP3 «{p}»')
        if len(rutas) == len(partes):
            frases.append({'plantilla': plantilla, 'partes': rutas})
    usadas = {p[1:] for fr in frases for p in fr['partes'] if p.startswith('@')}
    tablas = {k: v for k, v in variables.items() if k in usadas}
    for k in usadas:
        if not tablas.get(k): avisos.append(f'no hay audios para la variable «{k}» en la planilla')
    (raiz / 'gn_frases.json').write_text(json.dumps({'frases': frases, 'variables': tablas}, ensure_ascii=False,
                                                    separators=(',', ':'), sort_keys=True), encoding='utf-8')
    print(f'{len(frases)} frases armadas con pedacitos -> {raiz / "gn_frases.json"}')
    for a in avisos: print('AVISO:', a)
    if sin_audio:    print('Frases SIN archivo MP3:', ', '.join(sin_audio))
    if con_variable: print(f'{len(con_variable)} frases con variable en la planilla ({len(frases)} suenan armadas; el resto sin audio)')
    if repetidos:    print('Mismo texto en dos archivos (se usa el primero):', ', '.join(repetidos))

if __name__ == '__main__':
    main()
