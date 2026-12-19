# SIGEC — Cabaña Angus · Carpeta del proyecto

Trabajo práctico de Algoritmos: software de cabaña de cruzamiento genético y clonación (raza de referencia: Angus colorado, énfasis en Genética). Copias en texto al 09/11/2026, alineadas con el DERS 3.2. El original de cada documento está enlazado en esta tabla; los diagramas y el logo se ven ahí.

| N.º | Documento | Versión | Estado | Archivo |
| --- | --- | --- | --- | --- |
| 1 | DERS | 3.2 | Listo | `docs/1-DERS.md` |
| 2 | Diccionario de Datos | 3.4 | Listo | `docs/2-Diccionario-de-Datos.md` |
| 3 | Casos de Uso | 3.3 | Listo, con el CU-23 Registrar animal en el texto y en el diagrama | `docs/3-Casos-de-Uso.md` |
| 4 | Diagrama Entidad-Relación | 3.1 | Listo | `docs/4-Diagrama-Entidad-Relacion.md` |
| 5 | Arquitectura del Software | 3.1 | Listo | `docs/5-Arquitectura.md` |
| 6 | Estrategia de Pruebas | 0.7 | Estrategia y 115 casos; 114 probados (CP-01, 02, 03, 04, 05, 06, 07, 08, 09, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50, 51, 52, 53, 54, 55, 56, 57, 58, 59, 60, 61, 62, 63, 64, 65, 66, 67, 68, 69, 70, 71, 72, 73, 74, 75, 76, 77, 78, 79, 80, 81, 82, 83, 84, 85, 86, 87, 88, 89, 90, 91, 92, 93, 94, 95, 96, 97, 98, 99, 100, 101, 102, 103, 104, 105, 106, 107, 108, 109, 110, 111, 112, 113, 114, 115), el resto se prueba con el software | `docs/6-Estrategia-de-Pruebas.md` |
| 7 | Manual de Usuario | 1.1 | Listo: una sección por rol y la vista del cliente | `docs/7-Manual-de-Usuario.md` |
| 8 | Prototipo | 3.1 | Listo | `docs/8-Prototipo.md` |


Guía de instalación (XAMPP y hosting con cPanel): `docs/Guia-de-instalacion.md`. Configuración: un solo archivo, `public_html/api/configuracion.php`.

## Números que tienen que coincidir
- 99 requisitos funcionales (RF-01 a RF-99) y 39 reglas de negocio (RN-01 a RN-39).
- 21 colecciones JSON.
- 15 roles; el R15 es el Administrador general (auditor, solo lectura).
- 23 casos de uso (CU-01 a CU-23).
- 115 casos de prueba (CP-01 a CP-115).

## Orden de trabajo (según la cátedra)
1. Prototipo (el ideal) → 2. DERS (requisitos) → 3. Diccionario (las colecciones) → 4. Casos de Uso, Entidad-Relación y Arquitectura → 5. Software → 6. Estrategia de Pruebas → 7. Manual de Usuario.

## Para programar
El software usa exactamente los nombres de campo del Diccionario de Datos (2). Base no relacional: 21 colecciones JSON vinculadas por id, fuera de la carpeta pública del hosting; arranca desde index.html.

## Fechas
- Martes 17/11/2026: los documentos.
- Miércoles 18/11/2026: se sube todo en clase con el software andando.
- Semana del 25/11/2026: para quien no llegue.
