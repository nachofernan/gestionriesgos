# Decisiones — Módulo de Auditoría

Bitácora **append-only** de decisiones de diseño y arquitectura, con el motivo y lo que se descartó.
Es la respuesta al *por qué* de cómo está armado el sistema. El *qué* está en
[`modulo-auditoria.md`](modulo-auditoria.md); el *cuándo* cambió, en [`CHANGELOG.md`](CHANGELOG.md).

**Regla:** no se reescribe el pasado. Una decisión que se revierte no se edita ni se borra: se agrega
una entrada nueva que la reemplaza, referenciando la que cae. Cada entrada lleva un id `D-NNN`
estable.

Esta bitácora arranca el 2026-07-22 al reorganizar el proyecto. Las decisiones anteriores a esa fecha
se reconstruyeron desde `docs/updates/` y el historial de git; el detalle completo de cada una está
en su entrada de changelog enlazada. De acá en más, toda decisión de diseño se anota primero acá.

---

## D-001 — Marco de trabajo de tres roles + estructura de documentación (2026-07-22)

**Decisión.** El proyecto adopta el marco de trabajo del proyecto "Consultorio": tres roles
(`auditoria-mentor` asesor de solo lectura, `auditoria-senior`, `auditoria-junior`), con la sesión
principal trabajando por defecto en stance de mentor (se conversa antes de codear). El `CLAUDE.md`
se reescribe con principio cero, axiomas de arquitectura numerados y una sección de "cómo se
pregunta". El testing pasa a dosificarse por zona (núcleo sagrado vs periferia) y checkpoint. La
documentación de decisiones vive en este archivo; `CHANGELOG.md` se mueve a `docs/`.

**Motivo.** Es una forma de trabajo que al usuario le viene rindiendo en otro proyecto, sobre todo en
gestión de tokens (testear y reportar dosificado) y en separar "pensar" de "ejecutar".

**Descartado.** Migrar los `docs/updates/` a un `BITACORA.md` único: se dejan como archivo histórico
y siguen funcionando como el detalle por fecha que indexa el changelog.

---

## D-002 — La mitigación del residual sólo cuenta lo aprobado (2026-07-21)

**Decisión.** El `valor_residual` de un riesgo descuenta sólo la mitigación de los controles en
estado `aprobado` y de los planes de acción al 100% de avance; el avance de un plan promedia sólo sus
tareas aprobadas. Un control en borrador/validado no baja el valor; un plan incompleto no descuenta.

**Motivo.** El residual tiene que reflejar mitigación real y vigente, no intención. Un control sin
aprobar todavía no protege de nada.

Fuente: [changelog 2026-07-21 (ter)](updates/2026-07-21c.md).

---

## D-003 — Doble validación entre gerencias; se aplana el acceso por gerencia (2026-07-21)

**Decisión.** Se descarta la distinción propia/ajena (`gerencia_ajena`): todas las gerencias de un
riesgo pesan igual. Un borrador es siempre mono-gerencia; compartir un riesgo con otra gerencia sólo
se permite tras validarlo y sólo a un gerente. Un riesgo compartido entre dos o más gerencias exige
que cada propuesta de cambio la validen todas (`validacion_gerencia`); un solo rechazo la tumba. La
regla vive centralizada en `Riesgo::cambioRequiereDobleValidacion()`. El comité queda afuera de la
doble validación.

**Motivo.** Un riesgo que afecta a varias gerencias no puede cambiarse por decisión de una sola. La
regla anterior (propia/ajena) agregaba complejidad sin reflejar esa realidad.

**Descartado.** El flag `gerencia_ajena` y la asimetría de permisos entre la gerencia de origen y las
demás.

Fuente: [changelog 2026-07-21](updates/2026-07-21.md).

---

## D-004 — La actualización de un riesgo es sólo mensaje + adjunto (2026-07-21)

**Decisión.** `camposEditables()` devuelve `[]` para un riesgo: el modal "Nueva Actualización" queda
sólo con Mensaje + Adjuntos. Impacto y probabilidad no se editan desde ahí.

**Motivo.** Impacto y probabilidad los calcula el wizard; dejarlos editar a mano en el modal los
desincronizaba del cálculo. Nombre/descripción se resolverán con otro mecanismo.

Fuente: [changelog 2026-07-21 (bis)](updates/2026-07-21b.md).

---

## D-005 — Impacto y probabilidad se calculan por wizard, no a mano (2026-07-03)

**Decisión.** Impacto y probabilidad salen de 5 preguntas guiadas por dimensión, no de carga libre.
En la edición son de solo lectura; para cambiarlos hay que "Recalcular" repitiendo el wizard. Objetivo
y plan de acción (si la respuesta es mitigar) pasan a ser requisito de validación, no de creación.

**Motivo.** La calificación de un riesgo tiene que ser reproducible y fundamentada, no un número
puesto a criterio de quien carga.

Fuente: [changelog 2026-07-03](updates/2026-07-03.md) y [2026-07-03 (tris)](updates/2026-07-03c.md).

---

## D-006 — El comité no debería poder crear elementos (pendiente, 2026-07-17)

**Decisión (diferida).** Hoy el comité puede crear un elemento y al redirigir al show del borrador
recién creado se come un 403 (el `create()` de las policies da `true` porque el comité cuelga del área
raíz, pero `view()` le corta el borrador ajeno). Se decidió **no** arreglarlo por separado: se resuelve
junto con los permisos particulares cuando el módulo migre al sistema real.

**Motivo.** Un parche aislado ahora se pisaría con el rediseño de permisos que viene con la migración.

Fuente: [ROADMAP.md](ROADMAP.md), ítem de próximos pasos.

---

## D-007 — Panel de Riesgos: dashboard de lectura con sesgo gerencial (2026-07-23)

**Decisión.** El dashboard de situación (`PanelRiesgos`) es de **lectura**: resume y linkea a
Pendientes y Vencimientos, no las reimplementa ni actúa sobre ellas. Su recorte de visibilidad usa un
scope nuevo y reusable, `Riesgo::scopeDeCascadaArea` (gerente = su gerencia y sub-áreas; comité = todo),
que **no** trata lo aprobado/validado como público a toda la organización. El panel **nunca** muestra
borradores (ni de la propia gerencia) ni borrados; un toggle "ver solo aprobados" —**encendido por
defecto**— alterna entre sólo aprobados y aprobados + validados. El mapa de calor grafica el riesgo
**inherente** (impacto × probabilidad); el corrimiento por mitigación se muestra aparte, en dos rieles
de cubitos 0-20 (inherente vs residual), no en el mapa. La landing (`/`, `/dashboard`) pasa a redirigir
al panel.

**Motivo.** (1) El sesgo gerencial ya era el criterio acordado en Vencimientos; extraerlo a un scope
sobre `Riesgo` era el segundo consumidor que lo justificaba. (2) El residual no tiene coordenadas
propias en la grilla 2D —sólo baja la suma—, así que la comparación antes/después va sobre un eje 0-20,
no sobre el mapa (idea del propio usuario). (3) "Solo aprobados" por defecto porque la foto de gestión
por defecto es la matriz consolidada; ver los validados es un paso opcional. (4) Se descartó reusar el
`Dashboard` viejo (scaffolding que escribe sin `authorize()` ni `Auth::id()`): es inseguro y de otra
naturaleza; queda para retirar aparte.

Fuente: [changelog 2026-07-23](updates/2026-07-23.md).

---

## D-008 — Los agentes son fases del trabajo, no rangos; el núcleo no se delega (2026-08-04)

**Decisión.** Reemplaza a [D-001](#d-001--marco-de-trabajo-de-tres-roles--estructura-de-documentación-2026-07-22)
en lo que hace a los agentes. Los tres roles jerárquicos (mentor / senior / junior) se descartan y se
adopta el esquema de **fases**: `explorador` (Haiku, solo lectura — fan-out de búsqueda, devuelve la
conclusión con rutas, no el volcado), `ejecutor` (Sonnet — periferia con decisión ya tomada,
ex-`auditoria-junior`), `testeador` (Haiku — corre la suite y devuelve el veredicto destilado) y
`mentor` (Opus, solo lectura — la decisión pesada puntual, no el camino habitual). **Se elimina
`auditoria-senior`**: el trabajo que toca estructura o el núcleo sagrado vuelve al hilo principal, con
el usuario presente. Los nombres pierden el prefijo `auditoria-`.

De D-001 **sigue en pie** todo lo demás: principio cero, axiomas numerados, "cómo se pregunta",
testing dosificado por zona y checkpoint, y `DECISIONES.md` como bitácora append-only.

**Motivo.** Un subagente aislado arranca en frío: tiene que releer `CLAUDE.md`, los docs y mapear el
código antes de tocar nada, y no puede preguntar en vivo — cada ambigüedad es otra invocación que paga
el arranque de nuevo. Para trabajo de juicio eso cuesta el doble de contexto y produce menos que el
hilo principal, que ya lo tiene todo caliente. El subagente rinde donde el valor está en *filtrar
material crudo*: un `php artisan test` completo son miles de tokens de volcado verde que quedan en
contexto para siempre, y el fan-out de búsqueda otro tanto. De ahí que las dos incorporaciones sean
Haiku y de una sola función.

**Descartado.** (1) Dejar el senior como opción para tareas largas y mecánicas: si es mecánica la hace
el ejecutor, y si no lo es, se quiere al usuario presente. (2) Volver `DECISIONES.md` una referencia
viva reescribible, como en "Consultorio": el dominio de este proyecto *es* auditoría y el append-only
tiene sentido semántico; con 124 líneas todavía no pesa.

**Efecto en cascada anotado.** `CLAUDE.md`: se reescribe "Los modos de trabajo", el núcleo sagrado se
define una sola vez y ahí, `docs/updates/` deja de ser por sesión y pasa a ser sólo para el cambio que
mueve la arquitectura (el CHANGELOG queda como registro por defecto), los docblocks del núcleo pasan a
nombrar el test que los cubre, y se agrega una sección "Estado" para no tener que abrir ROADMAP y
`modulo-auditoria.md` en cada arranque.

---

## D-009 — El plan de acción es prerequisito del riesgo para mitigar, no al revés (2026-08-06)

**Decisión.** Un riesgo con respuesta "Reducir/Mitigar" no se valida con que **exista** un plan de
acción asociado: al menos uno de sus planes tiene que estar **validado** para poder validar el riesgo,
y al menos uno **aprobado** para poder aprobarlo (`Riesgo::motivosBloqueoValidacion()` /
`motivosBloqueoAprobacion()`, nuevo). Con varios planes asociados alcanza con que **uno** cumpla el
estado requerido — no exige que todos avancen juntos, igual que el residual descuenta la mitigación
plan por plan, no todo-o-nada. La cascada de validación (`ValidacionMasivaService`) reflejaba la
dirección opuesta: al validar/aprobar un Plan ofrecía sus Riesgos asociados como bloqueantes. Se
invierte: ahora es `analizarRiesgo()` quien ofrece el Plan como bloqueante (mismo trato que Objetivo,
no opcional como los Controles), y `analizarPlanAccion()` deja de depender del estado del Riesgo.

**Motivo.** No tiene sentido dar por válida la mitigación de un riesgo si el plan que la sostiene
sigue en borrador — un plan sin validar no es una mitigación creíble, es una promesa. La dirección
vieja de la cascada (Plan → exige Riesgo validado) no correspondía a ninguna regla de negocio
documentada; fue un bug de causalidad invertida (posible copy-paste del patrón objetivo→riesgo)
reportado por el usuario al notar que la pantalla de un plan le ofrecía aprobar riesgos.

**Descartado.** Exigir que **todos** los planes asociados estén en el estado requerido (no sólo uno):
más estricto, pero inconsistente con cómo ya se trata la mitigación real (aditiva por plan) y con el
mismo criterio ya usado para Objetivo (alcanza con uno válido).

**Efecto en cascada anotado.** `Riesgo.php`, `RiesgoController.php`, `ValidacionMasivaService.php`
(afecta también a Control/Objetivo/Tarea, que comparten el mismo servicio). Mismo criterio aplicado al
cálculo real del residual: `Riesgo::getValorResidualAttribute()` contaba un plan como mitigante con
sólo estar al 100% de avance (`estaCompleto()`), sin chequear su estado — un plan `validado` pero no
`aprobado` ya descontaba del residual, inconsistente con la regla nueva de arriba. Ahora exige también
`estado = aprobado`, igual que los controles. 13 tests nuevos en `PlanRequeridoParaMitigarTest`; se
actualizó un test de `RiesgoWizardTest` que codificaba la regla vieja.

**Adenda (mismo día).** Al probar el modal, el usuario detectó que la leyenda "Seleccioná al menos
uno" quedaba ambigua con dos familias de bloqueantes mezcladas (Objetivo y Plan), y que en los hechos
alcanzaba con dejar tildado el Plan para aprobar el riesgo sin tocar el Objetivo — el modal trataba
todos los bloqueantes como un pool único donde "cualquiera" cumplía el prerequisito, en vez de exigir
selección **por grupo**. Se corrigieron dos cosas: (1) `Riesgo::motivosBloqueoValidacion()` /
`motivosBloqueoAprobacion()` pasan a exigir también que el Objetivo esté validado/aprobado —no sólo
que exista—, simétrico a como ya quedó el Plan (cierra el hueco en la capa que de verdad protege, no
sólo en la UI); (2) `ValidacionCascadaModal::toggleSeleccion()` y `confirmar()` exigen al menos un
item seleccionado **por grupo** (`tipo`), y la vista separa la leyenda por grupo ("Objetivo: seleccioná
al menos uno" / "Plan de acción: seleccioná al menos uno"). 6 tests nuevos en
`CascadaGruposIndependientesTest`; 2 tests de `RiesgoWizardTest` actualizados (el objetivo de prueba
ahora necesita estado validado, no sólo existir).

Fuente: [changelog 2026-08-06](updates/2026-08-06.md).

---

## D-010 — El flag "Anticorrupción" de Objetivo pasa a ser "PEIS", con ítems obligatorios (2026-08-11)

**Decisión.** El boolean `anticorrupcion` de `Objetivo` se renombra a `peis` (Plan Estratégico de
Integridad Sostenible) — columna, modelo, controlador, Livewire y vistas, todo en el mismo golpe (sin
migración de rename aparte: se editó directo la migración original porque el proyecto está en etapa de
desarrollo verde, sin datos productivos que preservar). Cuando `peis` es true, el formulario de
creación/edición despliega un checklist obligatorio (mínimo 1) de un catálogo nuevo `PeisItem`
(tabla `peis_items` + pivot `objetivo_peis_item`, many-to-many con `Objetivo`), sembrado por
`PeisItemSeeder` con 5 ítems fijos (PEIS 1..5) y su descripción. La selección de ítems sólo es
editable mientras el objetivo está en borrador (create/edit); el flujo de "propuesta de cambio"
post-validación (`ActualizacionController::storeObjetivo`) sigue el campo escalar `peis` pero no
`peis_items`, porque ese controlador no maneja relaciones many-to-many para ningún campo todavía.

**Motivo.** Pedido directo del usuario: el concepto de negocio cambia de "anticorrupción" a PEIS, y
la nueva semántica exige que un objetivo PEIS declare qué ítems del plan cubre, no sólo el flag.

**Descartado.** (1) Dejar el nombre de columna/código como `anticorrupcion` y sólo cambiar la etiqueta
visible — se descartó por romper el axioma de nombrar el dominio en castellano de forma consistente
(el código quedaría hablando de un concepto que ya no existe). (2) Guardar los 5 ítems como lista
hardcodeada en PHP en vez de tabla catálogo — se descartó a favor de reusar el mismo patrón que
`Estado`/`TipoRiesgo` (catálogo con soft deletes), que permite editar la descripción de un ítem sin
deploy. (3) Extender ya mismo `ActualizacionController` para soportar sync de relaciones many-to-many
y así poder proponer cambios de `peis_items` post-validación — se dejó fuera de alcance porque sería el
primer caso de ese tipo en ese controlador y no estaba pedido; queda anotado como hueco conocido.

**Efecto en cascada anotado.** Migración `2024_01_01_000000_create_modulo_auditoria.php` (columna
renombrada + 2 tablas nuevas), `Objetivo.php` (fillable/casts/relación nueva), `PeisItem.php` (modelo
nuevo), `PeisItemSeeder` (nuevo, registrado en `DatabaseSeeder`), `ObjetivoController` (validación
condicional `required_if:peis,1` + sync del pivot en store/update, eager load en show/edit),
`ActualizacionController`, `GestionObjetivos.php` (Livewire), y las vistas
`objetivo/create|edit|show.blade.php`, `modal/detalle-objetivo.blade.php`,
`objetivo/index/search.blade.php`. Sin tests nuevos: no existía suite de `ObjetivoController` previa y
la regla de validación no es núcleo sagrado (no toca autorización, cálculo de riesgo ni ciclo de
estados) — la suite completa se corrió como checkpoint por tocar el modelo y el esquema base: 296
passed, 1 failed, y se confirmó (corriendo el mismo test contra el código previo al cambio) que la
falla es preexistente y no la causó este trabajo — ver nota en el changelog.

---

## D-011 — El vencimiento de un plan es la fecha pendiente más próxima, no la más lejana (2026-08-20)

**Decisión.** `PlanAccion` gana dos accessors: `vencimiento` (la fecha más próxima entre las tareas
todavía pendientes — `porcentaje_avance` < 100 — vigentes del plan, o `null` si no hay ninguna con
fecha) y `esta_vencido` (`true` si esa fecha ya pasó). Una tarea que llega al 100% deja de contar para
el vencimiento del plan aunque su fecha haya quedado en el pasado; una tarea en estado "borrado" nunca
cuenta. Los 5 lugares que mostraban esta información (show del plan, los dos listados de Planes y
Riesgos, y el modal de gestión de planes de un riesgo) pasan a consumir estos accessors en vez de
recalcular a mano.

**Motivo.** El cálculo anterior tomaba el `max(fecha)` entre *todas* las tareas del plan (vigentes,
sin filtrar por avance) y sólo evaluaba si esa fecha máxima había pasado. Eso significaba que un plan
con una tarea vencida no se marcaba como vencido si tenía otra tarea con fecha futura — la fecha
lejana "tapaba" a la vencida. El bug lo reportó el usuario: en el listado de tareas de un plan se veía
una tarea con el badge "Vencida" pero el plan en sí no se pintaba como vencido. La fecha que
efectivamente determina si el plan está atrasado es la del compromiso pendiente más próximo, no la del
más lejano.

**Descartado.** Agregar una columna `fecha_limite` propia al plan — sigue siendo la solución completa
para el aviso de inconsistencia "tarea vence después de su plan" que quedó pendiente en
[2026-07-17 (bis)](updates/2026-07-17b.md) y anotado en el ROADMAP, pero es un cambio de esquema más
grande y no lo pedía este bug. Este fix corrige la fórmula derivada dentro del esquema actual; el ítem
de ROADMAP sigue abierto.

Fuente: reporte directo del usuario en sesión, sin changelog largo asociado (no toca esquema,
autorización ni ciclo de estados).

---

## D-012 — "Evitar" deja de exigir fundamento (2026-09-15)

**Decisión.** `RespuestaRiesgo::exigenFundamento()` pasa de `[Compartir, Aceptar, Evitar]` a
`[Compartir, Aceptar]`. Un riesgo con respuesta "Evitar" ya no requiere justificar la elección con
texto en `fundamento`; se comporta igual que "Mitigar" en ese sentido.

**Motivo.** Decisión directa de negocio del usuario en sesión, sin justificación adicional registrada
más allá de que "Evitar" no debería forzar ese campo.

**Descartado.** Ninguna alternativa evaluada; es un cambio acotado de una línea en el enum, sin tocar
esquema (`fundamento` ya era `nullable`) ni el resto del ciclo de vida del riesgo.

Fuente: reporte directo del usuario en sesión, sin changelog largo asociado (no toca esquema,
autorización ni ciclo de estados).

---

## D-013 — `respuesta` pasa a ser obligatoria al crear/editar un riesgo (2026-09-15)

**Decisión.** `RiesgoController::reglaRespuesta()` cambia su regla de `nullable` a `required`, tanto en
`store()` como en `update()`. Ya no se puede crear ni editar (en borrador) un riesgo sin elegir una
`respuesta`. El esquema no cambia: la columna sigue `nullable` a nivel DB, sólo se endurece la
validación HTTP.

**Motivo.** El usuario notó que `respuesta` era opcional al crear un riesgo, y que además
`Riesgo::motivosBloqueoValidacion()`/`motivosBloqueoAprobacion()` no la exigían tampoco — un riesgo
podía llegar a `aprobado` con `respuesta = null`, saltándose en silencio todas las reglas que dependen
de ella (fundamento, el plan de acción obligatorio para "mitigar"). Se evaluó exigirla recién al
validar (mismo patrón que `objetivos`, ver comentario en `RiesgoController::store()`), pero se optó
por exigirla ya desde la creación: a diferencia de objetivos, `respuesta` es una decisión que el
usuario ya toma en el mismo paso 4 del wizard, no algo que se resuelve después.

**Cascada.** Rompía 6 tests que construían el payload del wizard sin `respuesta` esperando éxito:
5 en `RiesgoWizardTest` y 1 en `RiesgoAreaLineaTest` (ambos con un `datosWizard()` que ahora
default-ea `respuesta: mitigar`), más `RiesgoFundamentoTest::un_riesgo_sin_respuesta_no_exige_fundamento`,
reemplazado por `no_se_puede_crear_un_riesgo_sin_elegir_respuesta` (ya no existe el caso "sin
respuesta"). Los labels "Respuesta" en `create.blade.php`/`edit.blade.php` suman un asterisco estático,
igual que "Nombre".

**Descartado.** Exigir `respuesta` recién al salir de `borrador` (agregarla a
`motivosBloqueoValidacion()`), dejándola opcional en el form — el patrón que ya usa `objetivos`. Se
descartó porque el wizard ya la pide en el mismo paso que el resto de los datos de creación; no hay
razón de negocio para permitir un borrador sin respuesta todavía elegida.

Fuente: reporte directo del usuario en sesión, sin changelog largo asociado (toca el ciclo de estados
por el hueco en la validación, pero el cambio en sí es una regla HTTP de una línea).

---

## D-014 — Un riesgo se edita durante toda su vida; trazabilidad estructurada; mensajes sin ciclo (2026-09-22)

**Decisión.** Tres cambios relacionados sobre el ciclo de Actualizaciones, decididos juntos en la
misma charla:

1. **Reemplaza a D-004.** `camposEditables('riesgo')` deja de estar vacío: nombre, descripción,
   `respuesta`, `fundamento` y `tipo_riesgo_id` son editables vía el modal de Actualizaciones en
   cualquier estado del riesgo (incluido `aprobado`), no sólo en `borrador`. El wizard de
   impacto/probabilidad (`recalcular()`/`recalcularStore()`) también deja de estar duro a "sólo
   borrador": disponible en cualquier estado salvo `aprobado`, y nunca para el comité.
2. **El `estado` del riesgo nunca retrocede** por un cambio de campo posterior a su creación. Lo que
   entra al ciclo borrador→validado→aprobado es cada propuesta de cambio (`Actualizacion` tipo
   `'cambio'`), no el riesgo mismo. El estado inicial de una propuesta depende de quién la crea
   (`Actualizacion::estadoInicialParaCambio()`, ya existía como `estadoParaActualizacion()` privado en
   `GestionActualizaciones` para el resto de las entidades, ahora extraído y reusado también por
   `RiesgoController::recalcularStore()`): empleado arranca en borrador, gerente o comité saltean el
   borrador y arrancan validado, comité sobre una entidad ya aprobada arranca directo en aprobado. La
   doble validación de un riesgo multigerencia (D-003) no se toca: sigue mandando sin excepción por
   encima de esta regla.
3. **Trazabilidad estructurada de validar/aprobar/rechazar.** Se agregan columnas
   `validado_por_id`/`validado_en`, `aprobado_por_id`/`aprobado_en`, `rechazado_por_id`/`rechazado_en`
   tanto en `riesgos` (ciclo de vida propio del riesgo) como en `actualizaciones` (cada propuesta o
   mensaje individual). Antes lo único que existía era un nombre suelto en `data['activated_by']`
   (sin `user_id` ni timestamp), y `marcarRechazada()` ni siquiera recibía el usuario.
4. **Un mensaje puro (sin cambios de campo) no entra al ciclo de validación.** Se guarda con
   `estado_id = null` y `data = null`: no aparece en Pendientes, no ofrece validar/aprobar/rechazar,
   no bloquea otras operaciones por "propuesta pendiente". Antes `GestionActualizaciones::guardar()`
   igual le asignaba `data['tipo']='cambio'` y un estado por rol.

**Motivo.** El usuario anotó dos huecos ("Riesgo puede modificar su tipo de respuesta" y "las
actualizaciones de mensajes no se validan") que, charlados, resultaron ser la misma pregunta de fondo:
separar "dejar un mensaje" de "proponer un cambio", y dejar de tratar la edición de un riesgo como
algo limitado a su ventana de borrador. Además, no había forma de saber quién validó o aprobó algo más
allá de leer un mensaje en texto libre — un hueco real de auditoría en un sistema que se llama así.

**Descartado.** Que el `estado` del riesgo retroceda cuando alguien de menor jerarquía lo edita (la
formulación inicial del pedido); se descartó porque chocaba con el axioma de que un borrador es
siempre mono-gerencia (D-003) y porque el usuario aclaró en la charla que la baja de estado es de la
propuesta de cambio, no del riesgo.

Fuente: sesión 2026-09-22, sin changelog largo asociado — el detalle vive en los mensajes de commit de
cada uno de los 4 pasos (`feat(auditoria): trazabilidad estructurada...`, `fix(auditoria): un mensaje
sin cambios de campo...`, `feat(auditoria): riesgo editable durante todo su ciclo de vida...`,
`feat(auditoria): wizard de recalcular disponible fuera de borrador`).

---

## D-015 — Impacto y probabilidad también se editan vía Actualizaciones, no solo por el wizard (2026-09-23)

**Decisión.** El modal de Actualizaciones de un riesgo (`GestionActualizaciones::camposEditables('riesgo')`)
suma `impacto` y `probabilidad` a la lista de campos editables, con el mismo rango 0-10 que ya rige la
suma de las 5 preguntas del wizard (cada una 0-2, ver `camposNumericos()`). El ciclo es idéntico al de
cualquier otro campo: propuesta con diff antes/después, doble validación si el riesgo es multigerencia,
aplicación inmediata o pendiente según rol/estado, sin cambios en esa lógica. Actualiza el axioma 5 de
`CLAUDE.md` ("impacto y probabilidad no se cargan a mano"): deja de ser absoluto, pero conserva su
espíritu — el valor sigue siendo un entero 0-10 por dimensión, nunca texto libre ni fuera de rango.

**Motivo.** El wizard de recálculo obliga a repetir las 5 preguntas completas para corregir un solo
número mal cargado. Vía Actualizaciones se gana una corrección puntual con el mismo ciclo de
validación/auditoría que ya rige nombre/descripción/respuesta/fundamento/tipo de riesgo (D-014), sin la
fricción de rehacer todo el cuestionario.

**Descartado.** Un rango distinto a 0-10, o una validación separada de la de `camposNumericos()` — se
descartó por ser el mismo tope que ya rige en la creación y por mantener un solo lugar que gobierna
tanto el input como la regla de validación de todos los campos numéricos editables vía este modal.

**No cambia.** El wizard (`recalcular()`/`recalcularStore()`) sigue existiendo tal cual, para el alta y
para "recalcular" completo repitiendo las 5 preguntas. Esta vía es adicional, no un reemplazo.

Fuente: sesión 2026-09-23, con el usuario presente.

---

## D-016 — riesgo/show rediseñado: lo vigente arriba, lo propuesto abajo, una propuesta por elemento (2026-09-24)

**Estado.** Integrado en `main` (se desarrolló en la rama `rediseno/riesgo-show`, ya borrada). Esta
entrada registra lo que hay hasta ahora; el diseño se acepta como base para replicarlo en el resto de las pantallas de detalle
(Control / Objetivo / Plan de Acción / Tarea). Lo que todavía no se revisó está en *Abierto*, al final.

**Decisión.**

1. **Pantalla.** Encabezado (código, estado, "Compartido", "Mayor criticidad", acciones de estado y
   eliminar en un menú), banner de propuestas pendientes (`ResumenPropuestas`), columna principal con
   la Ficha, los bloques Planes / Controles / Objetivos en pestañas y la Conversación, y un lateral
   fijo con Valor (`InfoRiesgo`), Gerencias y Actividad. Las pestañas son JS plano, no Alpine: un
   `x-data` alrededor de los componentes deja sus `wire:*` sin enganchar. Se ocultan con `hidden` y
   no con `@if`, así los tres siguen montados y escuchando eventos. Con un bloque en edición no se
   puede cambiar de pestaña.
2. **Lo vigente arriba, lo propuesto abajo.** Cada bloque (`x-auditoria.bloque-riesgo`) muestra lo
   que hoy forma parte del riesgo y, debajo y aparte, las propuestas que todavía no se aplicaron
   (`Actualizacion::scopePropuestasPendientes`). Cada propuesta se resuelve desde su tarjeta
   (`x-auditoria.propuesta-pendiente`): la tarjeta dispara `resolver-actualizacion`, que atiende
   `GestionActualizaciones`, y ahí se autoriza y se registra el voto. Las propuestas ya no se
   resuelven desde el historial. Mientras se edita, el bloque avisa qué va a pasar al guardar
   (`directo` / `propuesta` / `doble`, en `PropuestasEnBloque::modoCambio()`), con la misma regla que
   usa `guardar()`, para que el aviso y el guardado no se contradigan.
3. **Una propuesta por elemento** en Objetivos, Controles y Planes. Fuera del modo directo, cada alta,
   baja o cambio de mitigación es su propia `Actualizacion`, con una operación puntual (`agregar` /
   `detach` / `actualizar`) que aplica `Actualizacion::aplicarOperacionesPorElemento()`. En borrador
   y en el modo directo se sigue usando el `sync` del bloque.
4. **Una propuesta pendiente por elemento.** Un elemento de una relación, o un campo de la Ficha, que
   ya tiene una propuesta pendiente no se puede volver a proponer ni tocar en el bloque hasta que esa
   propuesta se resuelva.
5. **Ficha editable en el bloque.** Fuera de borrador, los datos propios del riesgo se editan en la
   Ficha, incluidos impacto y probabilidad (en línea con D-015). Se manda sólo lo que cambió, a
   `Actualizacion::registrarCambioCampos()`, lógica que antes estaba dentro de
   `GestionActualizaciones::guardar()` y ahora comparten los dos. En borrador se sigue editando con el
   formulario completo.
6. **Las notas se separan del historial.** `ConversacionRiesgo` junta los mensajes (notas sin ciclo,
   D-014, ahora creadas con `Actualizacion::registrarNota()`) y todos los archivos adjuntos del riesgo.
   La Actividad (`GestionActualizaciones` en variante `timeline`) muestra sólo el historial de
   cambios, de solo lectura. Su modal de detalle sí incluye las notas, filtrables. La variante
   `completa` queda como estaba para las otras pantallas.
7. **El comité puede rechazar una propuesta ya validada que espera su aprobación**
   (`ActualizacionPolicy::rechazar`). Es simétrico con `aprobar`: sobre lo que le llega, el comité
   aprueba o rechaza. En un riesgo compartido no deja voto en `validacion_gerencia`, porque no tiene
   gerencia. Toca autorización, así que lleva sus tests.
8. **Desglose del residual en el modelo.** Los accessors `mitigacion_controles` y `mitigacion_planes`
   separan lo que descuenta cada lado, y `valor_residual` se calcula a partir de ellos. La tarjeta
   Valor muestra el desglose sin recalcularlo (axioma 2).
9. **Reactividad.** Validar (aunque falten votos), rechazar y retirar una propuesta ahora disparan
   `riesgo-actualizado`, para que la tarjeta se redibuje. Los bloques de relaciones escuchan ese
   evento y se recargan, salvo que estén en edición, para no pisar lo que el usuario tiene a medio
   armar.

**Motivo.** Con la propuesta de bloque entero no se podía decidir elemento por elemento: un control
había que validarlo y otro no, pero la propuesta los llevaba juntos. Además, cambiar un elemento
arrastraba todo el bloque, y un cambio posterior no mostraba lo que ya se había propuesto antes. Poner
lo propuesto debajo de lo vigente, en el mismo bloque, hace visible en todo momento qué es el riesgo
hoy y qué está en discusión.

**Descartado.** Seguir con una sola propuesta por bloque (`sync` de la relación completa), por lo
dicho en *Motivo*.

**Abierto** (no decidido; se retoma al replicar el diseño):

- **Gerencias** sigue proponiéndose como bloque (`sync`), y todavía no se revisó cómo se comporta un
  riesgo multigerencia en el diseño nuevo.
- `GestionActualizaciones` escucha `resolver-actualizacion` a nivel global. Con dos instancias en la
  misma pantalla, la acción se ejecutaría dos veces. Hoy hay una sola por pantalla; al replicar el
  diseño hay que mantenerlo así o acotar el evento.
- `PropuestasEnBloque`, `bloque-riesgo` y `propuesta-pendiente` están escritos para Riesgo (namespace
  `Riesgo\Show\Concerns`, firmas con `Riesgo`, textos "del riesgo"). Si se generalizan o se copian
  para las otras entidades se decide al replicar.
- Las propuestas de bloque creadas antes del rediseño siguen apareciendo y aplicándose: la tarjeta
  lista todos sus elementos.

Fuente: sesión 2026-09-24. Detalle en [updates/2026-09-24.md](updates/2026-09-24.md).

---

## D-017 — La mitigación por defecto de un control puede llevarse a todos sus riesgos (2026-09-25)

**Decisión.** Al cambiar `mitigacion_default` de un control aparece la opción **"aplicar también a los
N riesgos asociados"**.

1. **Opcional.** Sin tildar, cambia sólo el default: cada riesgo conserva su mitigación en el pivot,
   como hasta ahora. Tildada, `control_riesgo.mitigacion` pasa al nuevo valor en **todas** las
   asociaciones.
2. **Alcance total.** Incluye los riesgos compartidos entre gerencias y los de áreas que quien cambia
   no ve. **Se saltea la doble validación** de los riesgos compartidos: la decisión es sobre el
   control, y la toma quien lo gestiona.
3. **Trazable en cada riesgo.** Cada riesgo cuyo valor cambia recibe una `Actualizacion` ya aplicada
   (`data.origen = default_control`, con el mismo diff `cambia` que una propuesta de mitigación), a
   nombre de quien hizo efectivo el cambio. Un riesgo que ya tenía el valor nuevo no registra nada.
4. **Viaja con la propuesta.** El pedido queda como `data.propagar_mitigacion` en la `Actualizacion`
   del control. Si el cambio nace como propuesta, la propagación ocurre recién cuando se aplica:
   validación, aprobación, aprobación del control o validación masiva. En borrador se hace en
   `ControlController::update`.
5. Las propuestas de mitigación que ya estaban pendientes en algún riesgo sobre ese control quedan
   como están: si después se aprueban, ganan, porque se aplican más tarde.

**Motivo.** Al asociar un control, el pivot guarda el valor explícito. Por eso corregir el default no
movía ninguna asociación, y había que ir riesgo por riesgo.

**Descartado.** Que la propagación sea obligatoria, porque a veces sólo se quiere cambiar el valor con
el que se asociarán los riesgos nuevos. Excluir los riesgos compartidos, o mandarles una propuesta
para que la voten, porque dejaría al control con valores dispares sin forma de unificarlos.

**También en esta sesión.** control/show adopta el diseño de riesgo/show (D-016), y se resuelven dos
puntos que D-016 dejó abiertos:
- `PropuestasEnBloque` y `bloque-riesgo` se **generalizan**: firmas con `Model` y prop `sujeto`.
- La conversación pasa a ser un componente genérico, `Actualizaciones\Conversacion`.

Fuente: sesión 2026-09-25. Detalle en [updates/2026-09-25.md](updates/2026-09-25.md).

---

## D-018 — Las tareas de un plan se proponen por elemento, como en riesgo/show (2026-09-25)

**Decisión.** En planaccion/show, el bloque de Tareas adopta el modelo de D-016.

- **Fuera del modo directo:** cada alta o baja de una tarea es su propia propuesta (`agregar` /
  `detach`) y se valida, aprueba o rechaza por separado. Una tarea con una propuesta pendiente
  queda bloqueada hasta resolverla.
- **En borrador o en modo directo** (comité sobre un plan aprobado, o gerente/comité sobre un
  validado), el bloque se sincroniza como antes y queda registrado en el historial.
- **El avance no se adelanta.** El avance del plan sale de sus tareas (`PlanAccion::avance`) y su
  mitigación cuenta recién al 100%, así que una tarea propuesta no mueve ni el avance ni el residual
  de sus riesgos hasta aplicarse.

Para esto, `PropuestasEnBloque::proponerPorElemento()` recibe cualquier `Model`, y la guarda de
elemento bloqueado busca la entidad con `entidadDelBloque()`, que cada bloque puede redefinir.

**Motivo.** Con la propuesta de bloque entero (`sync` de todas las tareas) no se podía aceptar una
tarea y rechazar otra, y planaccion/show quedaba con un comportamiento distinto al del resto de las
pantallas.

**Descartado.** Rediseñar sólo lo visual y mantener la propuesta de bloque entero.

**Con esto se cierra el rediseño de las pantallas de detalle:** riesgo, control, objetivo, tarea y
plan comparten encabezado, ficha editable en el bloque, bloques de relaciones, conversación y
actividad.

---

## D-019 — Un control se puede pausar; el pausado no mitiga (2026-09-29)

**Decisión.** Los controles ganan la columna `controles.pausado` (boolean, por defecto `false`),
ortogonal al estado.

1. **No mitiga.** `Control::mitiga()` es la regla única: aprobado **y** no pausado. La usan
   `Riesgo::getMitigacionControlesAttribute()` (por lo tanto el residual), el Panel de Riesgos y las
   previsualizaciones de GestionControles/GestionPlanes. Pausar conserva la asociación y la
   mitigación del pivot; al reanudar, el control vuelve a descontar.
2. **Es un campo más de la ficha.** Pausar y reanudar pasan por `Actualizacion::registrarCambioCampos()`
   como cualquier otro campo del control: propuesta, validación, aprobación e historial.
3. **Confirmación al propagar.** El checkbox "aplicar también a los riesgos asociados" (D-017) pide
   un `confirm()` de JS al tildarlo, con el valor y la cantidad de riesgos. La propagación sigue
   aplicándose recién cuando se aprueba la propuesta.

**Motivo.** Se necesita apagar un control temporalmente (por ejemplo, mientras se rediseña) sin
desasociarlo ni perder el valor cargado en cada riesgo, y sin degradarlo de "aprobado".

**Descartado.** Un estado más en `estados` (se comparte con todas las entidades y obliga a recordar a
qué estado volver). Que pausar sea una marca visual sin efecto en el residual. Que pausar sea directo
y sin propuesta: baja el residual de riesgos de otras áreas, así que conviene que quede auditado.

**Pendiente de confirmar con los clientes** (ver [PREGUNTAS-CLIENTES.md](PREGUNTAS-CLIENTES.md)): se
implementó para poder mostrarla en vivo.

---

## D-020 — Rol auditor: propone sobre cualquier elemento, valida el gerente responsable (2026-09-29)

**Decisión.** Issue #4. Se agrega el rol `auditor`.

1. **Representación.** Es un valor nuevo en la columna `users.rol`, no un flag. El auditor **tiene
   área propia**, por ejemplo Auditoría Interna. Lo que lo habilita a proponer sobre elementos de
   otras áreas es el rol, no el área.
2. **Visibilidad: la de un empleado de su área.** Ve lo validado y lo aprobado de cualquier área, y
   los borradores de su propia área. **No ve borradores de otras gerencias**, así que tampoco propone
   sobre ellos.
3. **Propone sobre cualquier elemento validado o aprobado**, de cualquier área: campos de la ficha,
   altas y bajas en los bloques de relaciones, y recálculo por el wizard. Su propuesta **siempre nace
   en borrador**, aunque el elemento sea de su área. La valida el gerente que gestiona el elemento,
   con el circuito de siempre (`ActualizacionPolicy::validar`). Sobre un elemento aprobado, después
   de la validación la aprueba el comité, como cualquier otra propuesta.
4. **En los borradores de su propia área edita directo**, igual que un empleado: el borrador todavía
   es un trabajo en curso.
5. **Riesgos compartidos: votan todas las gerencias**, como fija D-003. El auditor **no deja voto a
   favor al proponer**, porque no representa a ninguna de esas gerencias.
6. **Además de proponer:** deja notas y adjuntos en la Conversación de cualquier elemento que ve, y
   cancela sus propias propuestas mientras siguen en borrador.
7. **Lo que no puede:** crear elementos, validar, aprobar, rechazar, eliminar, gestionar las
   gerencias de un riesgo, crear tareas desde un plan ni hacer un `sync` directo de relaciones sobre
   elementos ajenos.

**Motivo.** Hoy las personas de auditoría detectan cambios y los mandan por nota, fuera del sistema.
Con este rol proponen desde el sistema y el gerente responsable decide, sin darles poder de cambio
directo.

**Descartado.** (1) Un auditor transversal con `area_id = null`: hoy esa combinación significa
superusuario (`esGerente()`, `scopeVisiblePara` y `puedeGestionarArea()` la tratan como acceso
total), y el auditor vería todos los borradores. (2) Un flag `es_auditor` combinable con otro rol:
deja abierto qué pasa con un gerente auditor que valida sus propias propuestas. (3) Que pueda crear
elementos en su área: no hace falta para el caso de uso.

**Pendiente de confirmar con los clientes:** si al auditor le conviene proponer impacto y
probabilidad sólo por el cuestionario (ver [PREGUNTAS-CLIENTES.md](PREGUNTAS-CLIENTES.md)).

**Efecto en cascada anotado.**
- Se separa la habilidad `proponer` de `update` en las 5 Policies de entidad. `proponer` origina una
  propuesta o una nota; `update` sigue siendo mutar directo.
- Pasan a `proponer` las fichas, `GestionControles`/`Planes`/`Objetivos`/`Tareas`,
  `GestionActualizaciones`, `Conversacion`, `InfoRiesgo`, `RiesgoController::recalcular*` y
  `ActualizacionController::store*`.
- En borrador `proponer` coincide con `update`, así que las ramas de `sync` directo siguen protegidas.
- Quedan con `update`:
  - `ActualizacionTareaController::store`, que aplica el avance en el acto.
  - `GestionTareas::guardarNuevaTarea`, que además exige `create`.
- El voto se corta en `Actualizacion::registrarVoto()`, el único lugar por donde pasa.
- Los `create()` de los 5 controladores ahora autorizan. Antes sólo autorizaba `store()`.
- Se eliminaron `RiesgoController::asociarControles`/`asociarObjetivos` y
  `PlanAccionController::asociarTareas` con sus rutas. Ninguna vista ni test las usaba desde que los
  bloques Livewire las reemplazaron, y hacían `sync` directo con sólo `update`, sin mirar el estado:
  un empleado podía cambiar los controles de un riesgo aprobado sin pasar por una propuesta.
- Tests: `AuditorTest`.

---

## D-021 — Ningún elemento lleva código; se elimina el de Riesgo y el de Plan de acción (2026-09-30)

**Decisión.** Se eliminan las columnas `riesgos.codigo` (`R-0001…`, autogenerado en
`Riesgo::booted()`) y `planes_accion.codigo` (`PA-0001…`, sugerido por
`PlanAccionController::generarCodigo()` y editable a mano). Los elementos se identifican por su
nombre en pantalla y por su `id` internamente. Se editó la migración original, sin migración nueva:
la base se regenera con `migrate:fresh --seed`.

**Motivo.** Los clientes no usan los códigos para referirse a ningún elemento. El del plan estaba en
desuso desde el principio. Mantenerlos obligaba a sostener la generación correlativa y a mostrar un
dato que nadie lee.

**Reemplaza** la segunda mitad del axioma 6 de `CLAUDE.md` ("los códigos correlativos no se
reutilizan"). Sigue vigente la primera: SoftDeletes en todos los modelos principales.

**Descartado.** Conservar sólo el código del riesgo, que es el único que se autogeneraba: el motivo
es el mismo para los dos.

**Efecto en cascada anotado.**
- `PanelRiesgos::riesgosParaJs()` expone `id` en lugar de `codigo`. Es la clave del `x-for` y lo que
  miran los tests de visibilidad de `PanelRiesgosTest`.
- La columna "Planes" del listado de Tareas muestra el nombre del plan, porque antes mostraba sólo el
  código.
- Las búsquedas de planes (índice y modal de GestionPlanes) pasan a buscar sólo por nombre.
- El CSV de carga inicial conserva la columna `codigo`, que viene vacía y el seeder ignora.

## D-022 — Área obligatoria y de la línea del usuario; el responsable, de la línea del área (2026-09-30)

**Decisión.** En el alta y la edición de Riesgo, Control, Objetivo, Plan de acción y Tarea:
- **Área** obligatoria, elegida entre la del usuario y sus sub-áreas. Desaparece "— Sin área —". En
  edición se admite además el área que el elemento ya tenía. El comité (`area_id = null`) elige
  cualquiera.
- **Responsable** (todos salvo Riesgo, cuyo responsable es quien lo crea): un usuario del área
  elegida, de sus sub-áreas o de sus **ancestros hasta la raíz**. Por ejemplo, desde una coordinación
  se puede nombrar responsable a su gerente, pero no a alguien de una coordinación hermana ni de otra
  gerencia. En edición se conserva el responsable actual mientras no cambie el área.
- El alta de Riesgo ya no asocia **Objetivos**, y ni el alta ni la edición de Plan de acción asocian
  **Riesgos**. Se vinculan desde la ficha, como el resto de las relaciones. `update()` del plan dejó de
  hacer `sync`: si no, guardar el form sin la lista le desasociaría todos los riesgos.

**Motivo.** Los forms ofrecían todas las áreas y todos los usuarios, y el servidor rechazaba con 403
lo que el form proponía. Había dos agujeros reales. "Sin área" pasaba la Policy
(`puedeGestionarArea(null)` es `true`), así que cualquiera podía crear un elemento huérfano que
después gestionaba cualquiera. Y los `update()` de Control, Objetivo, Plan y Tarea no validaban el
área nueva: la Policy mira el área *actual*, así que se podía mover un elemento propio a otra
gerencia.

**Descartado.**
- Responsable = todo el subárbol del usuario, sin importar el área elegida: dejaba cruzar
  coordinaciones hermanas.
- Cortar los ancestros en la Gerencia (`Area::gerencia()`): queda como alternativa si hace falta
  acotarlo.
- Mapear "Sin área" al área del usuario: esconde la regla en vez de mostrarla.

**Efecto en cascada anotado.** Los elementos existentes con `area_id = null` deben recibir un área la
próxima vez que se editen. Los tests del wizard de Riesgo pasan a mandar `area_id`, y se elimina
`el_riesgo_creado_sin_area_toma_el_area_del_usuario`, que probaba justo lo que se quitó.

## D-023 — El responsable sube sólo hasta la primera gerencia (2026-10-01)

**Decisión.** El responsable de un Control, Objetivo, Plan de acción o Tarea sale del área elegida,
de sus sub-áreas o de sus ancestros **hasta la primera gerencia inclusive** (la primera área marcada
`tipo = gerencia` subiendo desde el área elegida, ella incluida). Si el área elegida ya es una
gerencia, no se sube nada. Vale igual en el alta y en la edición. Vive en
`Area::idsAreasDeResponsables()`, que alimenta el select y la validación.

**Reemplaza** el "ancestros hasta la raíz" de [D-022](#d-022). El resto de D-022 sigue vigente,
incluido que la edición conserva el responsable que el elemento ya tenía mientras no cambie el área.

**Motivo.** El Comité de Riesgo es un área real, raíz de todas las gerencias, así que con "hasta la
raíz" su gente (Munafó) aparecía como responsable posible de cualquier elemento de cualquier
gerencia: el responsable cruzaba la frontera de la gerencia, que es justo lo que D-022 quería evitar.

**Descartado.**
- Sin ancestros (sólo el área y sus sub-áreas): una coordinación no podría nombrar a su gerente.
- Igual que el select de Área (usuarios de las áreas que gestiona quien carga): un coordinador
  tampoco podría nombrar a su gerente, y la lista no dependería del área elegida.

**Efecto en cascada anotado.** `AltaAreaResponsableTest` marca las gerencias de su árbol y suma
`el_responsable_no_puede_estar_por_encima_de_la_gerencia` y
`la_edicion_no_ofrece_responsables_por_encima_de_la_gerencia`. Un área sin ninguna gerencia marcada
hacia arriba sigue subiendo hasta la raíz. La gente del Comité sólo puede ser responsable de
elementos cuya área sea el Comité mismo.

## D-024 — Pantalla transitoria de revisión de la carga inicial (2026-10-06)

**Decisión.** La carga inicial viene de Excel y Redmine, entra toda en estado aprobado y arrastra
inconsistencias. Para el salto al sistema se agrega una pantalla de **revisión y firma** con estas
reglas:

1. **Una sola vez y sin fecha límite.** Se apaga con `config('auditoria.revision_inicial.activa')`
   (`AUDITORIA_REVISION_INICIAL` en el `.env`) cuando se da por terminado el salto. Apagada,
   desaparecen la ruta y el menú. Las firmas quedan en `revisiones_iniciales` como registro.
2. **Se firma por elemento.** Riesgo, control, objetivo, plan y tarea se firman por separado, ante
   cada gerencia firmante. Un riesgo compartido necesita la firma de cada una de sus gerencias.
3. **Dos niveles.** Primero el **revisado**: lo marca el responsable o quien gestiona el área del
   elemento dentro de esa gerencia (un coordinador). Después la **firma**, que pone el gerente. El
   gerente puede firmar aunque nadie lo haya revisado: es la última palabra sobre su gerencia.
4. **Responsable gerente.** Si el responsable del elemento es gerente **de esa misma gerencia**, sólo
   esa persona lo revisa y lo firma. Si es gerente de otra gerencia del mismo riesgo compartido, no
   le quita a esta su firma.
5. **Dos severidades** (`DetectorInconsistencias`):
   - Un **error** bloquea la firma hasta arreglarlo.
   - Una **advertencia** se firma con comentario obligatorio, y quedan registrados sus códigos.
   El catálogo inicial lo ajusta el cliente; plan sin riesgos y plan sin tareas quedaron como
   advertencias a propósito.
6. **La firma queda firme.** Un cambio posterior del elemento no la anula. Si el cambio genera una
   inconsistencia nueva, la pantalla la muestra igual.
7. **Comité y auditor** ven el avance de todas las gerencias en solo lectura. No revisan ni firman.
8. **Los arreglos no tienen atajo.** La pantalla enlaza al show del elemento, y se corrige con el
   circuito de propuestas de siempre: sobre lo aprobado, valida el gerente y aprueba el comité. No
   se toca el ciclo de estados.

**Motivo.** El cliente pidió que los gerentes avalen lo migrado: que arreglen lo que está mal y
firmen lo que está bien. El sistema tiene que mostrar qué está inconsistente, sin bloquear la
operación diaria ni reabrir el ciclo de estados de lo ya aprobado.

**Descartado.**
- **Revisiones periódicas** (campañas con fecha): no es el caso de uso.
- **Firmar por riesgo con todo su árbol:** un control compartido por varios riesgos se firmaría
  varias veces.
- **Anular la firma ante cualquier cambio.**
- **Arreglos directos desde la pantalla:** duplicaría el circuito de propuestas.
- **Un atajo de aprobación mientras dura la revisión:** toca el ciclo de estados. Si hace falta, se
  charla aparte.

**Efecto en cascada anotado.**
- Tabla `revisiones_iniciales`, morph `revisionesIniciales` en las 5 entidades.
- `RevisionInicialPolicy` registrada en `AppServiceProvider`.
- Tests: `DetectorInconsistenciasTest`, `RevisionInicialTest`, `RevisionInicialPantallaTest`.

Fuente: sesión 2026-10-06, con el usuario presente. Detalle en [updates/2026-10-06.md](updates/2026-10-06.md).

## D-025 — Un arreglo validado alcanza para firmar, sin esperar al comité (2026-10-06)

**Decisión.** Modifica el punto 5 de [D-024](#d-024). El detector evalúa cada elemento dos veces:
como está hoy y **como quedaría** si se aplicaran sus propuestas **validadas** que esperan al comité.
La proyección tiene en cuenta los campos propuestos y las altas y bajas en relaciones, tanto las
propias como las del otro lado de la relación. Por ejemplo, la propuesta de un plan que agrega una
tarea arregla esa tarea.

- **Inconsistencia resuelta en la proyección:** sale con severidad `en_curso`. Se muestra en azul, no
  bloquea la firma y no pide comentario. La firma la registra en `arreglos_pendientes`.
- **Propuestas en borrador:** no cuentan. El arreglo vale recién cuando lo valida el gerente.
- **Si el comité después rechaza la propuesta:** la firma queda (punto 6 de D-024) y la inconsistencia
  vuelve a aparecer en la pantalla.

**Motivo.** Toda la carga inicial está aprobada, así que cualquier arreglo termina esperando al
comité. Exigir la aprobación antes de firmar obligaba al gerente a dos pasos, con un hueco largo en el
medio. Lo que se arregló ya cuenta con su validación.

**Descartado.**
- **Que cualquier propuesta validada desbloquee todos los errores del elemento:** es menos fiel, porque
  una propuesta que no toca ese error lo sacaría igual.
- **Que los errores dejen de bloquear:** borra la diferencia entre error y advertencia.
- **Anular la firma si el comité rechaza:** obliga a engancharse al ciclo de estados.

**Efecto en cascada anotado.**
- Columna nueva `revisiones_iniciales.arreglos_pendientes`, en una migración nueva.
- `DetectorInconsistencias` hace una sola consulta de propuestas por instancia, y la pantalla comparte
  una instancia por render.
- Tests nuevos en `DetectorInconsistenciasTest`, `RevisionInicialTest` y `RevisionInicialPantallaTest`.

## D-026 — El gerente firma o no firma; "Validar y firmar" los cambios de su equipo (2026-10-06)

**Decisión.** Tres ajustes a la revisión de la carga inicial ([D-024](#d-024), [D-025](#d-025)):

1. **Revisar es de empleados y coordinadores.** El gerente ya no "marca revisado": firma o no firma.
   Si el responsable del elemento es gerente de esa gerencia, nadie lo revisa: sólo esa persona lo
   firma. Esto reemplaza el "sólo esa persona revisa y firma" del punto 4 de D-024.
2. **"Validar y firmar".**
   - Si el elemento tiene propuestas en **borrador** que el gerente puede validar (las que hicieron
     empleados o coordinadores), la fila lo marca y el botón de firma pasa a ser **Validar y firmar**.
   - El modal lista los cambios. Al confirmar, se validan **todos** con el circuito de siempre y
     después se firma. En un riesgo compartido, validar es dejar el voto de su gerencia.
   - Es **todo o nada**: si después de validar la firma no procede (quedan errores, o advertencias sin
     comentario), no se valida nada.
   - Mientras haya cambios sin validar **no se firma a secas**. Si el gerente no está de acuerdo con
     uno, lo rechaza desde la pantalla del elemento.
   - La vista previa del botón (si va a quedar bloqueado y qué advertencias van a quedar) proyecta
     también las propuestas en borrador, como si ya estuvieran validadas.
3. **El filtro de revisión es Pendientes / Firmados.** Viene en Pendientes, que incluye lo revisado
   sin firmar.

**Motivo.** Sin esto, el gerente tenía que ir elemento por elemento a validar cada propuesta de su
equipo y después volver a firmar. En la práctica valida todo junto, así que el sistema lo acompaña
sin saltear el circuito: cada validación queda registrada igual que si se hubiera hecho desde el
elemento.

**Descartado.**
- **Elegir con tildes qué propuestas validar:** hace el modal más pesado. Lo que no se quiere validar
  se rechaza en el elemento.
- **Dejar "Firmar" a secas con cambios pendientes:** permitiría firmar sin mirar lo que propuso el
  equipo.

**Efecto en cascada anotado.**
- La lógica de validar una propuesta (voto bajo doble validación, o validación directa) pasa a
  `Actualizacion::validarPor()`. La usan `GestionActualizaciones::validarActualizacion()` y la
  pantalla de revisión.
- `DetectorInconsistencias` acepta `contarBorradores` para la vista previa.
- Tests nuevos en `RevisionInicialTest` y `RevisionInicialPantallaTest`.

---

## D-027 — Quien gestiona un plan aprobado puede comentar las tareas aprobadas de ese plan (2026-10-06)

**Decisión.** Nueva ability `TareaPolicy::comentar`: además de quien ya podía `proponer`, puede dejar una
nota en una tarea quien gestiona (`update`) un plan **aprobado** que la contiene, si la tarea también está
**aprobada**, aunque sea de otra gerencia. Solo notas: no habilita proponer cambios de campos.
`Conversacion` la usa únicamente para `modelType = 'tarea'`.

**Motivo.** Si una tarea de una gerencia externa frena el cierre de mi plan, puedo comentarla ahí mismo en
vez de mandar mails.

**Descartado.**
- **Ensanchar `proponer`:** abriría también las propuestas de cambio sobre tareas ajenas.
- **Extenderlo a otras relaciones (riesgo, control, objetivo):** el pedido es solo plan → tarea.

**Efecto en cascada anotado.** Cambia quién puede escribir en la ficha de la tarea. `view` y
`scopeVisiblePara` no cambian: aprobado ya es público. Tests en `FichaTareaTest`.

---

## D-028 — Se elimina la multigerencia del riesgo; revierte D-003 (2026-10-20)

**Decisión.** Un riesgo pertenece a una sola área (`area_id`), como Control, Objetivo, Plan y Tarea. Se
eliminan la pivot `area_riesgo`, la tabla de votos `validacion_gerencia`, la sección "Gerencias" del
show, el badge "Compartido" y toda la doble validación. La visibilidad pasa al `scopeVisiblePara` del
trait `HasVisibilityScope` y `RiesgoPolicy` vuelve a `puedeGestionarArea($riesgo->area_id)`. Una
propuesta de cambio la valida un gerente del área del riesgo, sin votos. La revisión inicial la firma
la gerencia del área del riesgo. Revierte D-003 (2026-07-21) y el pivot de áreas del 2026-07-07.

**Motivo.** Fue un malentendido: no existe el riesgo compartido entre gerencias. La estructura
agregaba un camino de autorización propio del riesgo y la regla más compleja del ciclo, sin uso real
(0 riesgos compartidos y 0 votos en los datos).

**Descartado.** Conservar `area_riesgo` como mecanismo interno (área del creador + su gerencia): con
`area_id` alcanza, porque el store obliga a que sea el área del creador o una sub-área, y la jerarquía
ya da acceso al creador y a su gerente.

**Efecto en cascada anotado.** Cambia la fuente de verdad del acceso al riesgo (pivot → `area_id`) en
la Policy, los scopes, la revisión inicial, el detector de inconsistencias y las propuestas por bloque.
`Actualizacion::validarPor()` se va y sus llamadores usan `marcarValidada()`. Al editar un borrador
ya no se admite un área fuera de la línea del usuario. De paso se arregla que cambiar el área de un
borrador dejaba la pivot vieja. Tests nuevos en `RiesgoAccesoPorAreaTest`. Se borran
`DobleValidacionTest` y `GestionAreasTest`. Detalle en [updates/2026-10-20.md](updates/2026-10-20.md).

---

## D-029 — Sedes del riesgo (2026-10-20)

**Decisión.** Nuevo catálogo `Sede` con las sedes reales: "Administración Central - La Plata", "9 de
Julio - Mar del Plata", "Oscar Smith - Villa Gesell", "Mar de Ajó" y "Necochea" (`SedeSeeder`). Por
ahora sólo el riesgo se asocia (pivot `riesgo_sede`), a una, varias o todas, y siempre a **al menos
una**. Se eligen en el alta (paso 4 del wizard) y en el formulario del borrador, con un botón "Todas".
Fuera de borrador se cambian desde la ficha con el circuito de propuestas de siempre: una propuesta
aparte de los campos (`Actualizacion::registrarCambioSync()`), que se aplica con un `sync` al validar o
aprobar. La sede es **informativa**: no interviene en la autorización ni en la visibilidad. La carga
inicial deja cada riesgo en todas las sedes, porque el Excel no trae el dato.

**Motivo.** La empresa tiene la administración central en La Plata y las generadoras en la costa, y
hay riesgos que corresponden a una sede, a varias o a todas. La tabla ya existe en el sistema
original: acá la estructura es genérica y los datos son reales.

**Descartado.**
- **Filtrar acceso por sede:** obligaría a asignarles sede a los usuarios y a tocar las Policies.
  No hace falta.
- **Proponer las sedes junto con los campos en una sola propuesta:** la tarjeta se duplicaría entre la
  parte "campos" y la parte "sedes".
- **Extenderlo ya a otras entidades:** queda para cuando se pida.

**Efecto en cascada anotado.** Se suma un camino de registro de propuestas (`registrarCambioSync`) con
la misma regla de estado inicial que `registrarCambioCampos`, extraída a `seAplicaAlRegistrar()`.
`RiesgoFactory` asocia todas las sedes sembradas. Los tests que postean el alta o la edición del riesgo
mandan `sedes`. Tests en `RiesgoSedesTest`.

---

## D-030 — Tareas creadas desde un plan, para cualquier área (2026-10-20)

**Decisión.** Desde un plan, quien lo gestiona (salvo el auditor) crea una tarea con el formulario
completo (nombre, descripción, fecha, avance, área y responsable) para **cualquier área**:
- **Estado inicial:** validada si quien la crea es gerente y el área es de su línea; si no, borrador,
  aunque sea gerente. La valida el gerente del área de la tarea y la aprueba el comité.
- **El vínculo plan↔tarea va con la tarea:** se asocia en el acto, sin propuesta sobre el plan. Si se
  rechaza la tarea (`borrado`), desaparece del plan. Mientras no esté aprobada no cuenta para el avance.
- **Visibilidad:** quien gestiona un plan ve las tareas de ese plan en cualquier estado
  (`TareaPolicy::view`) y puede comentarlas (`comentar`, que amplía D-027: antes exigía plan y tarea
  aprobados). Editar, validar y rechazar siguen siendo del área de la tarea.

El alta normal desde el listado de Tareas no cambia.

**Motivo.** Un plan suele necesitar tareas de otras áreas. Caso real: una capacitación de RRHH en un
plan de Medio Ambiente. Pedírsela al área es un vuelterío; crearla desde el plan y que la valide el
gerente de esa área mantiene el control sin el ida y vuelta.

**Descartado.**
- **Circuito propio para el vínculo** (propuesta sobre el plan, que valida el gerente del plan): son dos
  decisiones que pueden quedar desalineadas, y el avance ya ignora lo no aprobado.
- **Dejar editar al creador mientras sea borrador:** exigiría un permiso nuevo basado en quién la creó.
- **Restringirlo a gerentes:** cualquiera que gestiona el plan puede armarlo.

**Efecto en cascada anotado.**
- Autorización: nueva `PlanAccionPolicy::crearTarea`, y se amplían `TareaPolicy::view` y `comentar`.
  `scopeVisiblePara` no cambia: el listado de Tareas sigue con su sesgo por área.
- Se arregla además el log "Tarea creada" del alta rápida, que quedaba en estado aprobado con la tarea
  en borrador.
- Tests nuevos en `TareaDesdePlanTest`. En `FichaTareaTest` se invierten los dos casos de D-027 que ahora
  se permiten.

---

## D-031 — El comité rechaza lo validado; todo rechazo lleva motivo; el plan registra lo que pasa con sus tareas (2026-10-20)

**Decisión.**
1. **El comité rechaza lo validado** que le llega para aprobar, en las cinco entidades (riesgo,
   control, objetivo, plan y tarea). El rechazo es definitivo (`borrado`), igual que el del gerente
   sobre un borrador.
   - No se puede rechazar un **plan** que sea el único plan vigente de un riesgo validado o aprobado que
     se mitiga, ni un **objetivo** que sea el único objetivo vigente de un riesgo así
     (`PlanAccion/Objetivo::motivoBloqueoRechazo()`). El rechazo se frena y se explica: primero hay que
     resolver ese riesgo.
2. **Todo rechazo lleva motivo obligatorio**: gerente o comité, de un elemento o de una propuesta.
   - El de un elemento queda en su historial como un registro de rechazo
     (`Actualizacion::registrarRechazo()`), con estado borrado, quién, cuándo y `motivo_rechazo`.
     Antes se registraba en estado aprobado y la actividad lo pintaba como "Aplicada".
   - El de una propuesta queda en `actualizaciones.motivo_rechazo`.
3. **La actividad del plan registra el cambio de estado de sus tareas.** Cuando una tarea del plan se
   valida, se aprueba o se rechaza, se agrega en el plan una entrada append-only (`tipo =>
   estado_tarea`) con quién y el motivo. La entrada de alta de una tarea creada desde el plan
   (`tarea_creada`) muestra su estado actual.

**Motivo.** Al probar D-030, el comité no tenía cómo frenar algo validado, salvo aprobarlo. Un rechazo
sin explicación no le sirve a quien lo recibe. Y el plan mostraba en verde una tarea que en realidad
había sido rechazada.

**Descartado.**
- **Devolver a borrador en vez de rechazar:** sería un estado que retrocede, algo que no existe en el
  ciclo, y no resuelve el problema de los dependientes.
- **Motivo opcional, o sólo para el comité:** el rechazo sin explicación era justamente el problema.
- **Reescribir la entrada original del plan:** el historial es append-only (axioma 4).

**Efecto en cascada anotado.**
- Autorización y ciclo: cambia `rechazar` en las cinco policies.
- Esquema: `actualizaciones.motivo_rechazo`.
- `marcarRechazada()` exige el motivo, y sus llamadores lo piden. Hay un componente nuevo,
  `x-auditoria.boton-rechazar`, en todos los puntos de rechazo, y el modal de Pendientes pide el motivo.
- `ValidacionMasivaService` también registra en el plan las tareas que valida o aprueba en cascada.
- Tests: `RechazoComiteTest`, `MotivoRechazoTest`, y casos nuevos en `TareaDesdePlanTest`. Los tests que
  rechazaban sin motivo ahora lo mandan.

---

## D-032 — Naturaleza del riesgo (2026-10-20)

**Decisión.** Nuevo catálogo `Naturaleza` con las cuatro naturalezas del riesgo: "Derechos humanos y
estándares laborales", "Medioambiente", "Anticorrupción" y "Gobernanza" (`NaturalezaSeeder`). Cada una
trae sus ejemplos y sus referencias (los principios "Las empresas deben…"), en una tabla aparte
(`naturaleza_referencias`, una fila por principio). Un riesgo tiene **una o más** (pivot
`naturaleza_riesgo`), siempre al menos una. **Con dos o más hay que fundamentar por qué**
(`riesgos.fundamento_naturaleza`); con una sola el fundamento no aplica y se guarda vacío.
Convive con el tipo de riesgo, que no cambia.

- Se elige en el paso 1 del alta y en el formulario del borrador. El panel de referencia de esas
  pantallas pasa a tener dos solapas: tipos de riesgo y naturalezas (con ejemplos y referencias).
- Fuera de borrador se cambia desde la ficha con el circuito de propuestas. Las naturalezas y su
  fundamento viajan **en una sola propuesta** (`registrarCambioSync()` acepta campos atados a la
  relación): se validan o se rechazan juntos.
- Es **informativa**: no interviene en la autorización, la visibilidad ni el valor del riesgo.
- La carga inicial la infiere del tipo de riesgo (Ambiental → Medioambiente, Corrupción →
  Anticorrupción, Seguridad e Higiene → Derechos humanos, el resto → Gobernanza), una sola por riesgo.

**Motivo.** La empresa clasifica los riesgos por su naturaleza ESG, además de por el tipo. Las
referencias se guardan como entidad desde ahora para poder darles más peso después sin migrar texto.

**Descartado.**
- **Reemplazar el tipo de riesgo:** son clasificaciones distintas; tocaría el wizard, el panel y los
  tipos que restringen la respuesta.
- **Fundamento como campo suelto en la propuesta de campos:** se podía validar el cambio de
  naturalezas y rechazar el fundamento, y dejar un riesgo con dos naturalezas sin fundamento.
- **Dejar sin naturaleza los riesgos de la carga inicial:** se eligió inferirla para que la regla
  "al menos una" se cumpla en todos; la revisión inicial puede corregirla.

**Efecto en cascada anotado.** Esquema: `naturalezas`, `naturaleza_referencias`,
`naturaleza_riesgo` y `riesgos.fundamento_naturaleza`. `registrarCambioSync()` suma un parámetro
`$campos`. `ResumenPropuestas` cuenta una propuesta una vez por bloque. `RiesgoFactory` asocia la
primera naturaleza sembrada. Los tests que postean el alta o la edición del riesgo mandan
`naturalezas` y siembran `NaturalezaSeeder`. Tests en `RiesgoNaturalezasTest`.

---

## D-033 — El panel es el hub de reportes, descargables en Excel (2026-10-21)

**Decisión.** El Panel de Riesgos se reorganiza en **pestañas internas** (sin ítems nuevos en el
menú): *Resumen* más los cuatro reportes pedidos, cada uno con su botón **"Descargar Excel"** que
respeta los filtros de la pantalla.

- **Resumen:** KPIs de criticidad *inherente → residual*, riesgos con plan vencido, accesos de una
  línea a Pendientes y Vencimientos, y la matriz de calor. Se quitan los rieles "antes y después".
- **(a) Por gerencia** y **(b) Por tipo:** tablas cruzadas con total, tipo / naturaleza / gerencia,
  criticidad inherente y residual (Crítico / Moderado / Bajo; el "menor" del pedido es nuestro
  "Bajo") y situación de plan.
- **(c) Evolución:** rango **desde–hasta** libre. Muestra aprobados al inicio, aprobados y
  rechazados en el período y aprobados al final (por tipo y por gerencia), y el avance de cada plan
  al inicio y al final.
- **(d) Planes y tareas:** por gerencia, con los riesgos que mitiga cada plan, en fecha / vencido y
  con / sin avance. El Excel suma el detalle de tareas.

Definiciones:
- **Gerencia de un riesgo o plan:** `Area::gerencia()` de su área. Lo que cuelga de la raíz cae en
  "Comité de Riesgo".
- **Situación de plan del riesgo:** *sin plan* si no tiene planes validados o aprobados; *vencido*
  si alguno `esta_vencido`; *vigente* en otro caso.
- **Naturaleza** es N:M: un riesgo cuenta en cada una y esas columnas no suman el total.
- **Movimiento de riesgos:** sale de `aprobado_en` / `rechazado_en`. Los aprobados sin
  `aprobado_en` (carga inicial) cuentan como previos al período y la pantalla avisa cuántos son.
- **Avance de un plan a una fecha:** se reconstruye desde el historial. Parte del
  `porcentaje_avance` actual de sus tareas aprobadas y deshace los cambios aplicados después de esa
  fecha (ediciones de borrador o propuestas activadas, fechadas por su aprobación o validación).

Mismo universo que el panel (D-007): sesgo gerencial, nunca borradores ni borrados, toggle "solo
aprobados". Los números salen de una sola fuente, `app/Services/Auditoria/Reportes/`, que consumen la
pestaña y el Excel (`ReporteController` + `app/Exports/Auditoria/`). El valor del riesgo sigue
saliendo de los accessors del modelo.

**Motivo.** Era el único punto abierto del cronograma original. El panel anterior era más
presentación que lectura. Quien pidió los reportes habló de "sesiones del comité", pero ese concepto
no existe en el sistema.

**Descartado.**
- **Entidad "Sesión del comité":** suma migración, CRUD y policy para algo que un rango de fechas ya
  resuelve. Si se formaliza, se monta encima eligiendo dos sesiones como rango.
- **Pantalla de reportes aparte en el menú:** el usuario quiere todo dentro del panel.
- **Clasificar solo por el residual:** se muestran las dos para ver cuánto bajan controles y planes.
- **PDF:** queda abierto en el ROADMAP.

**Efecto en cascada anotado.** Nueva dependencia `maatwebsite/excel` (^4). Ruta
`auditoria.panel.reporte`. `PanelRiesgos` pierde los rieles (`distribucionPorValor`, `riesgosJs`).
Tests en `ReportesTest` y `PanelRiesgosTest`.

---

## D-034 — Se quita la pausa de controles; revierte D-019 (2026-10-23)

**Decisión.** Los controles dejan de poder pausarse. Se elimina la columna `controles.pausado` (se
borra su migración: no hay base desplegada) y `Control::mitiga()` vuelve a ser sólo "está aprobado".
Fuera también el checkbox de la ficha, los badges "Pausado", la advertencia de la revisión inicial y
la fila en Pendientes. El punto 3 de D-019 (el `confirm()` al propagar la mitigación) **se mantiene**:
no dependía de la pausa.

**Motivo.** Se mostró en vivo y los clientes dictaminaron que el concepto no existe en su forma de
trabajar. Un control que deja de aplicar se rechaza o se desasocia del riesgo.

**Efecto en cascada anotado.** Cambia el residual (núcleo): un control aprobado siempre descuenta.
Lo cubren `un_control_no_aprobado_no_baja_el_valor_residual` y
`la_mitigacion_del_plan_y_la_de_los_controles_aprobados_se_suman`. Se borra `PausaControlTest`.

---

## D-035 — La "naturaleza del riesgo" pasa a llamarse "dimensión del riesgo" (2026-10-23)

**Decisión.** Cambia sólo el nombre del concepto de D-032; las reglas siguen iguales (una o más por
riesgo, fundamento con dos o más, propuesta atada al fundamento, informativa). El renombre es
completo, por el glosario (axioma 7): modelo `Dimension` / `DimensionReferencia`, tablas
`dimensiones`, `dimension_referencias`, `dimension_riesgo`, columna `riesgos.fundamento_dimension`,
`DimensionSeeder` y `RiesgoDimensionesTest`. En pantalla dice "Dimensión". Se editó la migración
original en el lugar: no hay base desplegada.

**Motivo.** Es el nombre que usa la empresa.

**Efecto en cascada anotado.** Para que "dimensión" nombre una sola cosa, lo que antes se llamaba
así en el wizard (impacto y probabilidad) pasa a decir "eje": comentarios, la variable `$eje` del
modal de actividad y el test `el_wizard_exige_las_cinco_respuestas_de_cada_eje`. Las propuestas y el
historial guardan las claves nuevas (`dimensiones`, `fundamento_dimension`), así que hay que re-migrar
la base local.

---

## D-036 — Efectividad de los controles (2026-10-27)

**Decisión.** Cada control tiene una **efectividad** (`controles.efectividad`, entero 0-100, por
defecto 100). Regula cuánto de su mitigación nominal (el pivot o `mitigacion_default`) descuenta del
residual: `round(nominal × efectividad / 100)`. Ejemplo: un control que mitiga 4 descuenta 4 al
100 %, 2 al 50 % y 0 al 10 %.

- **Una por control**: se aplica igual a todos los riesgos que mitiga.
- **Se redondea por cada par control-riesgo**, antes de sumar: dos controles de 3 al 50 % descuentan
  2 + 2, no 3. El redondeo es el `round()` de PHP (un .5 sube). **Es provisorio:** puede pasar a `ceil`
  o `floor` cambiando sólo `Control::aplicarEfectividad()`.
- **Se edita como `mitigacion_default`**: libre en borrador y, fuera de borrador, por propuesta. El
  cambio queda en el historial del control, no en el de cada riesgo (igual que el default sin
  propagar).
- Sólo los controles aprobados descuentan (`mitiga()`, D-034). La efectividad no cambia esa regla.
- Las pantallas muestran "2 de 4" cuando la efectividad es menor a 100. Al 100 se ven igual que antes.

**Motivo.** Regular la mitigación final de un control sin tocar su valor nominal. Antes, la única
forma era cambiar la mitigación de cada asociación a mano.

**Descartado.**
- **Efectividad por asociación control-riesgo** (en el pivot): para ajustar un riesgo puntual ya
  existe la mitigación del pivot.
- **Carga directa sin ciclo** (una evaluación que la escribe sin propuesta): cambia el residual, así
  que pasa por la misma validación que el resto de los campos del control.
- **Valores en escalones** (de a 10 o 0/25/50/75/100): se dejó libre de 0 a 100.

**Efecto en cascada anotado.** Cambia el residual (núcleo). `Riesgo::getMitigacionControlesAttribute()`
consume `Control::mitigacionEfectiva()`. La preview de `GestionControles` usa la misma regla, y
`GestionPlanes` pasa a leer el accessor `mitigacion_controles` en vez de repetir el cálculo. Hay una
migración nueva y los controles existentes quedan en 100, así que no cambian. Tests en
`EfectividadControlTest`.

---

## D-037 — Los planes mitigan en proporción a su avance; redondeo hacia abajo (2026-10-27)

**Decisión.** Un plan de acción aprobado descuenta del residual **en proporción a su avance**, en vez
de descontar sólo al 100%. Revierte la regla "un plan incompleto no descuenta nada" (axioma 2 de
CLAUDE.md, que se reescribe). Además, el redondeo de los planes **y** el de la efectividad de los
controles (D-036) es **hacia abajo**, en lugar del `round` provisorio:

- Plan: `floor(nominal × Σ avance / (cantidad × 100))` sobre las tareas aprobadas, en enteros. Usa
  el **promedio exacto**, no el `avance` redondeado que se muestra. Por ejemplo, tareas al 100, 100 y
  99 con mitigación 6 se ven al 100% pero descuentan 5. Sin tareas aprobadas descuenta 0.
- Control: `floor(nominal × efectividad / 100)`. Un control que mitiga 4 descuenta 3 al 99% y 1 si
  mitiga 3 al 50%.
- El plan sigue teniendo que estar aprobado (`PlanAccion::mitiga()`, igual que `Control::mitiga()`).
- La regla vive en `PlanAccion::mitigacionEfectiva()` / `aplicarAvance()` y en
  `Control::aplicarEfectividad()`. Las pantallas muestran "−4 de 6" cuando la mitigación efectiva no
  es la nominal.

**Motivo.** Un plan al 80% ya hizo buena parte del trabajo y no descontaba nada. Con el redondeo hacia
abajo, el valor entero se mitiga sólo al llegar al 100%: con `round`, un 99% ya mitigaba todo. Que
falte el último punto expresa que el plan no está completo o que el control no es perfecto.

**Descartado.**
- **Usar el `avance` redondeado de pantalla:** un 99,67% se convertía en 100 y mitigaba entero.
- **Descontar en cualquier estado:** el estado sigue gobernando, como en los controles.

**Efecto en cascada anotado.** Núcleo: cambia el residual de todo riesgo con planes aprobados a medio
avance o con controles de efectividad < 100, en fichas, listados, panel y reportes. `Riesgo::
getMitigacionPlanesAttribute()` consume `PlanAccion::mitigacionEfectiva()`. La preview de
`GestionPlanes` usa `aplicarAvance()` y `GestionControles` pasa a leer el accessor
`mitigacion_planes`. Textos de "al 100%" ajustados en las fichas del plan y del riesgo. Tests en
`MitigacionPlanTest` y `EfectividadControlTest`.

---

## D-038 — La efectividad se cambia sólo por testeo, en un bloque propio del control (2026-10-29)

**Decisión.** El control/show tiene un bloque **Efectividad** con el valor vigente, el testeo
pendiente si lo hay y la lista de testeos (fecha, autor, `antes → después` o "confirma X%", motivo,
estado y archivos). El botón **"Registrar testeo"** carga el nuevo %, un motivo obligatorio y archivos
opcionales. Es la **única vía** para cambiar la efectividad: sale de la ficha, del alta, de la
edición del borrador y del modal genérico de actualizaciones. Reemplaza el "se edita como
`mitigacion_default`" de D-036.

- **Quién:** el auditor y quien gestiona el control, con `ControlPolicy::proponer`, o `update` si el
  control está en borrador. No hay habilidades nuevas.
- **Circuito normal** (D-020): fuera de borrador el testeo es una propuesta de campos. La del auditor
  nace en borrador, la valida el gerente y, si el control está aprobado, la aprueba el comité. El
  residual no cambia hasta que se aplica. En borrador se aplica directo, como la edición del borrador.
- **Sin cambio de valor**: queda como testeo informativo (`estado_id` null, `data.tipo = testeo`). No
  entra a Pendientes ni a las notas, y sirve para ver cuándo se testeó por última vez.
- **Un solo testeo con cambio pendiente a la vez.** Las confirmaciones sin cambio se pueden seguir
  registrando.
- **Sin esquema nuevo:** cada testeo es una `Actualizacion` con `data.origen = 'testeo'`, y los
  archivos van a sus `adjuntos`, así que también aparecen en la pestaña Archivos. La regla vive en
  `Control::registrarTesteo()`.

**Motivo.** Los auditores testean los controles cada tanto y la efectividad es "su parte". Necesitan
cambiarla con el informe que la respalda, sin pasar por la ficha y separado de los comentarios.

**Descartado.**
- **Una entidad `Testeo` con tabla propia:** por ahora `Actualizacion` + `origen` alcanza y conserva el
  historial y el circuito. Si los testeos crecen (resultado, alcance, fecha propia) se migra.
- **Cambio directo del auditor:** le daría un poder de cambio que D-020 no le da.
- **Fecha de testeo propia:** vale la de carga.
- **Adjunto obligatorio:** se puede adjuntar después.

**Efecto en cascada anotado.** Núcleo, porque un testeo aplicado mueve el residual. Los cambios son:
`Actualizacion::registrarCambioCampos()` gana un parámetro `$extra`; `Control::registrarTesteo()` y
`testeoPendiente()`; el componente nuevo `EfectividadControl`; `FichaControl` deja de editar la
efectividad y no lista las propuestas de testeo. `ControlController`, `ActualizacionController` y
`GestionActualizaciones` dejan de aceptarla. El timeline rotula los testeos informativos. Tests en
`TesteoEfectividadTest`, y los de propuesta por ficha de `EfectividadControlTest` se mudaron ahí.

---

## D-039 — Comité (número y fecha) en las aprobaciones (2026-10-30)

**Decisión.** Toda aprobación puede llevar el **número** y la **fecha** del comité que la dictaminó.
Los dos son opcionales: lo cargado antes y lo que traen los seeders queda sin comité.

- **Dónde:** en la `Actualizacion` que ya deja cada aprobación (`comite_numero` string(20),
  `comite_fecha` date). No hay columnas nuevas en las cinco entidades.
- **Al aprobar:** el modal de cascada (elemento y los hijos que se aprueban con él), la ruta POST de
  `aprobar`, el modal de Pendientes y el botón Aprobar de una propuesta piden los dos campos. Son
  opcionales y la fecha no puede ser futura.
- **Edición directa del comité** sobre algo aprobado: el cambio nace aprobado y ahora guarda
  `aprobado_por_id`/`aprobado_en`, que se completan en el `creating` del modelo para todos los caminos.
  Así queda como aprobación suya y se le puede cargar el comité después. No hay campos de comité en
  esos formularios.
- **Cargar o corregir después:** es una entrada nueva `data.tipo = comite` con `comite_de_id`
  apuntando a la aprobación, porque el historial es append-only. Vale la más reciente
  (`Actualizacion::comiteVigente()`). Se carga desde el detalle de actividad, sobre una aprobación, o
  desde la ficha, sobre la aprobación vigente. Si el elemento se aprobó sin registro (lo sembrado), la
  entrada queda sin `comite_de_id` y es el comité del elemento (`comiteVigenteDe()`).
- **Quién:** sólo el comité y sobre un elemento aprobado, con `ActualizacionPolicy::registrarComite`.
  Qué cuenta como aprobación lo dice `Actualizacion::esAprobacion()`.

**Motivo.** Cada aprobación sale de una sesión del comité, y el sistema no registraba cuál. Para la
presentación del sistema se quiere poder decir "todo lo cargado hasta acá lo aprobó el comité N".

**Descartado.**
- **Tabla `comites`:** se eligieron dos campos sueltos, más simples. Si hace falta elegir "la sesión
  X" en reportes, ver la idea de Sesiones del comité en ROADMAP.
- **Columnas en las entidades:** duplicaban el dato del historial.
- **Editar la aprobación para completar el comité:** rompía el historial append-only (axioma 4).
- **Campos de comité en cada formulario de edición directa:** eran más de diez pantallas. Se cubre
  con la carga posterior.

**Efecto en cascada anotado.** Toca el ciclo de estados y la autorización. Hay una migración nueva
sobre `actualizaciones`. `ValidacionMasivaService::ejecutar()`, los cinco `*Controller::aprobar()` y
`Actualizacion::marcarAprobada()` reciben el comité. Hay una habilidad nueva con sus 403. Los cambios
que nacen aprobados pasan a tener `aprobado_por_id`. Tests en `ComiteAprobacionTest`.

---

## D-040 — Checks de mitigación y efectividad por relación control-riesgo (2026-10-30)

**Decisión.** El número de un control deja de cargarse a mano y la efectividad deja de ser del
control. Reemplaza la efectividad por control de D-036 y el testeo por propuesta de D-038.

- **Número del control:** sale de 5 checks de 2 puntos cada uno (0–10), en `Control::CHECKS`. Los
  checks son **provisorios**: hasta que lleguen los definitivos se cambian sólo en esa constante. Un
  hook `saving` deriva `mitigacion_default` de `controles.checks`, por cualquier camino (alta, borrador
  o propuesta aplicada). El modal genérico de actualizaciones ya no edita el número.
- **La relación tiene dos valores** (pivot `ControlRiesgo`):
  - El **número**, que carga quien gestiona el riesgo con los mismos checks. Puede tildar todos,
    pero nunca pasa el número del control (`Control::numeroRelacion()` = `min(puntaje, tope)`). Una
    relación con checks recalcula su número al guardarse, así que tampoco lo pasa una propuesta
    vieja que se aplica después de que el control bajó. Sin checks ni número (null), la relación
    hereda el número del control. Con número propio y sin checks (la carga inicial), lo conserva.
  - La **efectividad**, que en pantalla se llama **"Evidencia de cumplimiento"**
    (`control_riesgo.efectividad`, 0–100). Nace en 100.
- **Cálculo:** cada relación mitiga `floor(número × efectividad / 100)`
  (`ControlRiesgo::mitigacionEfectiva()`), sólo si el control está aprobado. El redondeo sigue
  siendo el de D-037.
- **Si el número del control baja:** las relaciones que lo pasan se recortan al nuevo tope y cada
  riesgo afectado recibe una entrada aplicada en su historial (`origen = tope_control`). "Aplicar
  también a los riesgos asociados" sigue igual: copia el número y los checks del control a todas las
  relaciones (`Control::trasCambiarDefault()`).
- **Dónde se edita:** desde el riesgo (`GestionControles`) y también desde el panel del control
  (`RiesgosControl`). En los dos casos se autoriza `proponer` **sobre el riesgo** y se usa el circuito
  de siempre: directo en borrador, en el acto si el estado lo amerita, propuesta si no
  (`Actualizacion::registrarCambioPivot()`).
- **Testeo:** sólo el **auditor** cambia la efectividad, con un testeo por relación (fecha propia no
  futura, nuevo %, comentario obligatorio, adjuntos opcionales). Se aplica **en el acto**, sin gerente
  ni comité: es lo único que nace aprobado. Requiere el control aprobado y el riesgo validado o
  aprobado, de cualquier área (`ControlPolicy::testear()`). Un testeo sirve para una sola relación: si
  vale para varias, se carga en cada una. Si el % no cambia, queda como confirmación.
- **Tabla `testeos`** (append-only, con SoftDeletes y adjuntos de Spatie). La efectividad vigente vive
  en el pivot. El historial del riesgo recibe una entrada aprobada con `origen = testeo` cuando el %
  cambia. El % y el último testeo se ven en la card de cada riesgo de "Riesgos que mitiga", en el panel
  del control (`RiesgosControl`). El historial completo se abre en un modal.

**Motivo.** La mitigación de un control tenía que justificarse con puntos verificables, no con un
número a ojo. Según auditoría, la evidencia de cumplimiento se mide en cada riesgo que el control
mitiga y es responsabilidad del auditor. Por eso se mide por relación y no pasa por el ciclo.

**Descartado.**
- **Recortar sólo en el cálculo** (guardar 8 y mitigar 6): lo guardado y lo que se ve no coincidían.
- **Que el número de la relación lo decida quien gestiona el control:** cambiaba la autorización
  actual, en la que lo decide el área del riesgo.
- **Testeo como `Actualizacion` del control:** filtrar por relación era torpe y faltaba la fecha
  propia, que D-038 ya marcaba como motivo para pasar a una tabla.
- **Migrar la efectividad vieja a las relaciones:** se re-sembró. La carga inicial conserva sus
  números sin checks. 14 controles tienen número impar, que no sale de checks, y lo conservan hasta
  que alguien los edite.

**Efecto en cascada anotado.** Núcleo: cambian el residual, la autorización (habilidad nueva con sus
403) y aparece un camino que nace aprobado sin pasar por el ciclo. Hay tres migraciones:
`controles.checks` (y fuera `controles.efectividad`), `control_riesgo.checks/efectividad` y la tabla
`testeos`. También una ruta nueva para descargar los adjuntos de un testeo.
`Riesgo::getMitigacionControlesAttribute()` consume el pivot. `GestionControles` cambia
`actualizarMitigacion()` por `alternarCheck()`. `PropuestasEnBloque` lleva los checks en las
operaciones por elemento. Salen `EfectividadControl`, `Control::registrarTesteo()` y el parámetro
`$extra` de `registrarCambioCampos()`. Cambia el axioma 2 de CLAUDE.md. Tests en
`EfectividadRelacionTest`, `PropagacionMitigacionControlTest`, `ChecksRelacionTest` y
`TesteoRelacionTest`. `EfectividadControlTest` y `TesteoEfectividadTest` se borraron.

---

## D-041 — Impacto y probabilidad vuelven a cambiar sólo por el wizard (revierte D-015) (2026-11-03)

**Decisión.** Se revierte D-015. Impacto y probabilidad dejan de editarse a mano en la Ficha del riesgo
(`FichaRiesgo::CAMPOS`), en el modal de Actualizaciones (`GestionActualizaciones::camposEditables()`) y
en `ActualizacionController::storeRiesgo()`. Sólo cambian por el wizard de recálculo, que pasa por el
mismo ciclo de propuesta que antes. El axioma 5 de CLAUDE.md vuelve a ser absoluto.

**Motivo.** El riesgo va a guardar las respuestas vigentes de su evaluación, y se suma un método
ambiental con valores acotados: la probabilidad ambiental sólo puede ser par. Un número cargado a mano
deja respuestas que ya no lo explican y permite valores que el método no puede dar. El motivo de D-015
(no rehacer las 5 preguntas para corregir un número) se resuelve con el wizard precargado: corregir un
número es cambiar una respuesta.

**Arreglado en el camino.** `GestionActualizaciones::guardar()` pasaba `$cambios` (propiedad pública de
Livewire) sin filtrar, así que el cliente podía proponer cualquier columna: `area_id`, `estado_id` o el
mismo impacto. Ahora sólo pasan las claves de `camposEditables()`. Tests:
`el_modal_descarta_columnas_que_no_son_editables`, `el_modal_no_deja_cambiar_impacto_ni_probabilidad_a_mano`
y `la_ficha_no_deja_cambiar_impacto_ni_probabilidad_a_mano`.

**Descartado.** Mantener la edición a mano marcando la evaluación como "desactualizada": deja dos fuentes
de verdad para el mismo número. Revertir sólo para los ambientales: deja dos reglas para el mismo campo.

Fuente: sesión 2026-11-03, con el usuario presente.

---

## D-042 — El riesgo guarda las respuestas vigentes de su evaluación (2026-11-03)

**Decisión.** `riesgos.evaluacion` (json) guarda `{metodo, respuestas}` del último wizard aplicado.
El cálculo sale de los controladores a `App\Services\Auditoria\EvaluacionRiesgo` (`reglas()`,
`desdeRequest()`, `calcular()`, `resumen()`), que comparten `store()` y `recalcularStore()`. El método
se nombra con el enum `MetodoEvaluacion`: hoy sólo `clasica`, y en D-043 se suma el ambiental.

- **Recalcular arranca precargado** con las respuestas vigentes: corregir un número es cambiar una
  respuesta (lo que buscaba D-015, revertida en D-041).
- **La evaluación es parte del riesgo y no cambia sin el ciclo.** Un recálculo que sólo cambia
  respuestas, aunque el número quede igual, también es una propuesta. `evaluacion` viaja en
  `data.campos` (se aplica con el `update()` genérico) y en `data.diff`, donde se muestra con
  `EvaluacionRiesgo::resumen()` ("Prob. 1·2·0·1·2 · Imp. …") en las cuatro pantallas que pintan diffs.
- **Backfill.** La migración completa cada riesgo con las respuestas de su última alta o recálculo
  aplicado (`EvaluacionRiesgo::desdeHistorial()`), sólo si esas respuestas explican el número actual.
  Los demás (la carga inicial, o los editados a mano con D-015) quedan en null y su wizard arranca vacío.

**Motivo.** Poder actualizar la evaluación sin rehacerla entera y ver en la ficha cómo se llegó al
número, para los dos métodos.

**Descartado.** Una tabla `evaluaciones` con historial propio: duplica lo que ya guarda el historial de
`Actualizacion` (cada alta y recálculo lleva sus respuestas) y suma un segundo circuito de aprobación.

Tests: `EvaluacionRiesgoTest`.

Fuente: sesión 2026-11-03, con el usuario presente.

---

## D-043 — Método de evaluación ambiental (2026-11-03)

**Decisión.** Los riesgos de tipo Ambiental se evalúan con la matriz de aspectos e impactos ambientales
(`docs/matriz_de_evaluaci_n_de_impacto_ambiental.md`, volcada a `config/riesgo_ambiental.php`). El tipo
de riesgo dice qué método usa (`tipos_riesgo.metodo_evaluacion`, enum `MetodoEvaluacion`: `clasica` o
`ambiental`), y `EvaluacionRiesgo` resuelve reglas y cálculo según el método.

- **Probabilidad** = control (1/3/5) + frecuencia (1/3/5): de 2 a 10, siempre par.
- **Impacto** = medio (1-3) + naturaleza (1-3) + magnitud (1-4): de 3 a 10. A eso se le suma un extra
  por las 20 casillas de materialidad (10 de impacto y 10 financieras, contadas juntas): ninguna suma 0,
  de 1 a 10 suman 1, más de 10 suman 2. El impacto nunca pasa de 10.
- **La magnitud es una sola elección** (Bajo/Moderado/Severo/Crítico). Las seis variables
  (I, Ex, Mo, Rv, Ef, Mc) se muestran como guía y no se puntúan: el documento no da escala para cada una.
- **Caracterización** (temporalidad, condición, responsabilidad): columnas del riesgo con enum,
  obligatorias en el alta ambiental y en null en el clásico. No mueven el valor.
- **No se cruza de método al cambiar de tipo** (`Riesgo::reglaTipoRiesgo()`), en el borrador, en la
  ficha y en las propuestas: los números quedarían calculados con el wizard equivocado. Los selectores
  ofrecen sólo los tipos del mismo método. Si el tipo estaba mal, se rechaza y se crea de nuevo.
- Las escalas cierran con las del clásico (0-10 por eje): la clasificación, la mayor criticidad (≥14),
  el residual y el ciclo de estados no cambian.
- **Wizard:** mismos 4 pasos del alta. Con un tipo ambiental, la caracterización aparece en el paso 1 y
  los pasos 2 y 3 muestran la matriz (`partials/wizard-ambiental`). Recalcular usa el método del tipo.

**Descartado.**
- Puntuar las seis variables de magnitud: el documento no tiene escala para cada una.
- Permitir el cruce de tipo obligando a recalcular en el mismo trámite: tocaba la edición, la ficha y
  las propuestas para un caso raro.
- Permitir el cruce dejando los números como estaban: quedaban números calculados con otro método.
- Rehacer create/edit: alcanzó con que el cálculo viviera en una sola pieza (D-042).

**Pendiente.** Los riesgos Ambientales de antes conservan sus números clásicos hasta que alguien los
recalcule (ver ROADMAP). La caracterización todavía no se edita fuera del alta ni se ve en la ficha
(etapa 4).

Tests: `EvaluacionAmbientalTest`.

Fuente: sesión 2026-11-03, con el usuario presente.

---

## D-044 — Borrador interno (2026-11-04)

> Entró a `main` por PR desde la branch `feat/borrador-interno`.

**Decisión.** Riesgo, control, objetivo, plan de acción y tarea pueden llevar un flag `interno`. El
flag sólo existe en borrador y deja el elemento como gestión propia del área, fuera del circuito del
comité. Lo pidió Medio Ambiente, que gestiona muchos riesgos y sólo sube algunos al comité, pero sirve
para todas las áreas. Detalle y ejemplo en `docs/propuesta-borrador-interno.md`.

- **No se valida con flag.** `validar()` de las cinco Policies exige `! interno`. La cascada no ofrece
  hijos internos, y si un objetivo o plan requerido es interno lo muestra como bloqueo ("hay que
  quitarle el flag"). Una tarea interna creada desde el plan nace en borrador aunque la cree el gerente.
- **Quién lo pone o lo saca:** quien edita el borrador (`update`), desde el formulario de edición. No
  hay un botón aparte en la ficha. Quitarlo no valida nada: sólo deja el elemento en la bandeja del
  gerente.
- **En el alta** la opción "Interno" aparece sin marcar. Un elemento interno lleva un badge en las
  fichas, los modales, los listados y los bloques de relaciones. Poner o quitar el flag queda en el
  historial como una edición del borrador.
- **Pendientes** y el contador del Panel no muestran lo interno. El comité no lo ve en ningún lado,
  cosa que ya garantizaba `scopeVisiblePara`.
- **Proyección** (ampliación del axioma 2). Un residual y un avance aparte, que no reemplazan a los
  oficiales:
  - mitigan los controles y planes aprobados y los borradores **con** flag;
  - no mitigan los borradores sin flag ni los validados;
  - el avance proyectado de un plan cuenta sus tareas aprobadas e internas.

  Se calcula con los accessors `Riesgo::valor_residual_proyectado`,
  `mitigacion_controles_proyectada`, `mitigacion_planes_proyectada` y
  `PlanAccion::avance_proyectado` / `mitigacionEfectivaProyectada()`, con el mismo redondeo hacia
  abajo (D-037). Lo muestran sólo las fichas internas y el panel interno.
- **Panel interno** (`auditoria/interno`): riesgos internos ordenados por residual proyectado, planes
  con su avance proyectado y vencimientos de las tareas internas, de las áreas que el usuario
  gestiona. El comité no entra.

**Descartado.**
- **Dejar todo en borrador sin flag:** no hay proyección y la bandeja del gerente se llena.
- **Un estado nuevo para el ciclo interno:** cambiaba el ciclo y la autorización para todos.
- **Restringir las relaciones entre elementos internos y no internos:** se pueden relacionar igual;
  sólo cambia lo que cuenta en la proyección.

**Fuera de alcance.** Que el rechazo del comité devuelva el elemento a borrador en vez de borrarlo
(se conversa aparte).

Tests: `BorradorInternoTest`, `ProyeccionInternaTest`.

Fuente: sesión 2026-11-03/04, con el usuario presente.

---

## D-045 — Impacto clásico con doble materialidad (2026-11-06)

**Decisión.** El impacto del método clásico deja de ser 5 preguntas de 0 a 2 y pasa a ser 10 preguntas
de sí/no (1 punto cada una), en dos grupos: *Materialidad de impacto* (salud y seguridad, derechos
humanos y laborales, ambiente, terceros y comunidad, impactos extendidos) y *Materialidad financiera*
(operación, pérdidas y costos, imagen y reputación, incumplimiento, ingresos y mercados). Las preguntas
viven en `config/riesgo_preguntas.php` con una clave `grupo`. La probabilidad clásica y el método
ambiental no cambian.

- **La escala sigue siendo 0-10**: `EvaluacionRiesgo::calcular()` sigue sumando las respuestas del
  eje. La clasificación, la mayor criticidad (≥14) y el residual no cambian.
- `EvaluacionRiesgo::reglas()` toma la cantidad de respuestas y su rango de la config, en vez de
  tenerlos fijos.

**Datos existentes.** No se migran ni se convierten. Los riesgos cargados vienen del seeder sin
respuestas guardadas, así que no hay evaluaciones del cuestionario anterior que traducir.

**Motivo.** Pedido de auditoría: evaluar el impacto con el enfoque de doble materialidad.

Tests: `el_impacto_clasico_exige_las_diez_respuestas`, `el_impacto_clasico_solo_acepta_si_o_no`
(`EvaluacionRiesgoTest`).

Fuente: sesión 2026-11-06, con el usuario presente.

---

## D-046 — Un riesgo aprobado se recalcula por propuesta; la revisión inicial exige evaluación (2026-11-12)

**Decisión.**
- **Recalcular deja de estar bloqueado en aprobado** (`Riesgo::motivoBloqueoRecalculo()`). Sobre un
  aprobado el recálculo es una propuesta más, con el circuito de siempre
  (`Actualizacion::estadoInicialParaCambio()`): la del empleado o el auditor nace en borrador y la
  valida su gerente, y la del gerente nace validada. El número y las respuestas cambian recién cuando
  el comité la aprueba. El comité sigue sin poder recalcular.
- **Revisión inicial:** el detector suma el error `sin_evaluacion`. Aparece cuando un riesgo no tiene
  evaluación vigente o la tiene de un método distinto al de su tipo. Bloquea la firma. Por D-025, un
  recálculo validado que espera al comité lo deja `en_curso` y alcanza para firmar.
- **Testeo:** una relación control-riesgo sin testeos muestra "—" en lugar de "100%" en la evidencia
  del panel del control. Para el cálculo sigue valiendo 100.

**Motivo.** Pedido de la reunión del 2026-11-12: en la revisión inicial todos los riesgos se tienen que
recalcular, y la carga inicial entra aprobada y sin respuestas. Un 100% sin testeo aparenta una
medición que nadie hizo.

**Descartado.** Que el error sea una advertencia, porque se podría firmar sin recalcular. Recalcular
lo aprobado en el acto, porque saltearía al comité.

Tests: `el_recalculo_de_un_riesgo_aprobado_queda_como_propuesta_hasta_que_aprueba_el_comite`
(`RiesgoRecalcularTest`), `un_riesgo_sin_evaluacion_es_error` y
`un_recalculo_validado_resuelve_la_falta_de_evaluacion` (`DetectorInconsistenciasTest`).

Fuente: sesión 2026-11-12, con el usuario presente.

---

## D-047 — La eliminación de un riesgo es una propuesta que aprueba el comité (2026-11-12)

**Decisión.**
- **Sólo para riesgos aprobados.** Un borrador o un validado se sigue sacando con el rechazo con
  motivo (D-031). Desaparece el `destroy` del riesgo (la ruta incluida), que era un soft delete
  directo en cualquier estado y fuera del ciclo.
- **Es una propuesta del circuito de siempre:** una `Actualizacion` de tipo `cambio` con
  `data.eliminacion` (`Actualizacion::registrarEliminacion()`). Lleva observaciones obligatorias (el
  `mensaje`) y un adjunto opcional. La del empleado nace en borrador y la valida su gerente, y la del
  gerente nace validada. Mientras espera, el riesgo sigue aprobado y mitiga. Cuando el comité la
  aprueba, el riesgo pasa a `borrado`. Si la carga el comité, se aplica en el acto, como cualquier
  cambio suyo sobre algo aprobado. La propone quien gestiona el área, salvo el auditor, y una sola a
  la vez (`RiesgoPolicy::delete()`).
- **Controles y planes en el mismo pedido.** Se ofrecen los del riesgo que están aprobados y no se
  asocian a ningún otro riesgo vigente (`Riesgo::dependientesEliminables()`). Los demás aparecen
  deshabilitados con el motivo. Cada uno marcado lleva **su propia propuesta, independiente**: el
  comité puede rechazar la del riesgo y aprobar la del control. `junto_con_riesgo_id` es sólo una
  referencia.
- **Un plan arrastra sus tareas** que no están en otro plan vigente (`PlanAccion::tareasQueCaen()`),
  y lo anota en su actividad.
- **Se revisa otra vez al aprobar** (`Actualizacion::aplicarEliminacion()`). Si en el medio el control
  o el plan quedó asociado a otro riesgo, no se aplica. Tampoco se aplica la de un plan que es el único
  plan vigente de un riesgo que se mitiga (`PlanAccion::motivoBloqueoRechazo()`): primero se aprueba la
  del riesgo.

**Motivo.** Pedido de la reunión del 2026-11-12: lo aprobado no debería desaparecer sin pasar por el
comité, y al sacar un riesgo hay que poder llevarse lo que sólo existía para él.

**Descartado.**
- Propuestas atadas al riesgo (si se rechaza el riesgo, caen las dependientes) y todo o nada: el
  usuario prefirió que cada una se decida sola.
- Eliminación por propuesta en cualquier estado: para borrador y validado ya está el rechazo.
- Ofrecer objetivos y llevar el mismo circuito a las otras cuatro entidades: queda en el ROADMAP.
- Una tabla o un estado nuevo: alcanzó con una marca en la propuesta, sin migración.

Tests: `EliminacionRiesgoTest`. Detalle en [updates/2026-11-12.md](updates/2026-11-12.md).

Fuente: sesión 2026-11-12, con el usuario presente.

---

## D-048 — La revisión inicial se muestra en la ficha de cada elemento (2026-11-13)

**Decisión.**
- Las cinco fichas (riesgo, control, objetivo, plan y tarea) llevan bajo el encabezado la card
  "Para la revisión inicial" (`Livewire\Auditoria\RevisionInicial\PendientesFicha`). Lista lo que
  devuelve `DetectorInconsistencias::detectar()`, la misma fuente que la pantalla y la firma. Cada
  hallazgo lleva su acción: **Recalcular** para `sin_evaluacion`, o un link al bloque donde se arregla.
- **Bloques marcados:** la card emite un `<style>` que pinta en rojo (error) o ámbar (advertencia)
  el bloque de cada hallazgo, por su id de ancla. Lo "en curso" no marca. En el riesgo sin evaluación,
  la card de Valor muestra el aviso "Valor de la carga inicial" con **Recalcular ahora**.
- **La ve todo el que ve el elemento**, también el comité y el auditor. Recalcular aparece sólo para
  quien puede recalcular (misma condición que `InfoRiesgo`). Revisar y firmar siguen en la pantalla
  de Revisión inicial.
- **Firmado**, la card se reduce a "Revisión inicial firmada por X el dd/mm".

**Motivo.** El recálculo obligatorio (D-046) sólo se veía en la pantalla de revisión. La ficha no
decía qué faltaba, y Recalcular era un link chico. Se busca acercar al usuario a lo que tiene que
hacer en el lugar donde lo hace.

**Descartado.**
- Llevar los hallazgos a cada componente de bloque: eran unos doce componentes para lo mismo que
  resuelve un selector por ancla.
- Mostrarla sólo a quien revisa o firma: el usuario prefirió que la vea todo el que ve el elemento.
- Seguir mostrando hallazgos después de firmar, porque la firma es un registro que no se deshace.

Tests: `RevisionInicialFichaTest`.

Fuente: sesión 2026-11-13, con el usuario presente.

---

## D-049 — Revisar y firmar desde la card de la ficha (2026-11-13)

**Decisión.** La card "Para la revisión inicial" (D-048) suma las acciones de la pantalla de revisión:
- **Marcar revisado** para el responsable o el coordinador.
- **Firmar** para el gerente. Si hay propuestas en borrador que puede validar, el botón pasa a
  **Validar y firmar (N cambios)**, con el mismo todo o nada.

Valen las mismas reglas que en la pantalla:
- Autoriza `RevisionInicialPolicy` (`revisar` / `firmar`).
- Los errores bloquean la firma, y el botón queda deshabilitado con el aviso.
- Las advertencias piden comentario.

Para no duplicar la lógica, `cambiosAValidar()` y `validarYFirmar()` pasan de
`RevisionInicial\Index` al modelo `RevisionInicial`, y los dos componentes los llaman.

**Motivo.** Acercar al usuario: lo que le falta y la firma, en el mismo lugar.

**Descartado.** Mandar a la pantalla de revisión cuando hay borradores: el usuario prefirió validar y
firmar desde la card.

Tests: `desde_la_ficha_el_gerente_firma`, `desde_la_ficha_el_gerente_valida_y_firma`,
`desde_la_ficha_no_se_firma_con_errores`, `desde_la_ficha_el_coordinador_marca_revisado` y
`quien_no_firma_recibe_403_desde_la_ficha` (`RevisionInicialFichaTest`).

Fuente: sesión 2026-11-13, con el usuario presente.

---

## D-050 — El plan se valora con un cuestionario y mitiga por eje (2026-11-13)

**Decisión.** La mitigación de un plan deja de ser un número cargado a mano en cada relación
plan-riesgo (`plan_accion_riesgo.mitigacion`, que se elimina). La valoración es **del plan** y sale de
10 preguntas de sí/no (`config/plan_preguntas.php`, del documento del cliente): 5 de reducción de la
probabilidad y 5 de reducción del impacto. Cada sí reduce 2 puntos su eje, hasta 10.

- **Dos momentos.** La **estimación** se carga desde la card "Valor del plan", una vez creado el plan
  (no en el alta). Es **obligatoria para validar y aprobar** el plan, también en la validación masiva y
  en la cascada de un riesgo. La **evaluación final** ("¿logró…?") se habilita con el plan aprobado y
  al 100%, y da el valor real, que **reemplaza** al estimado. Con la final aplicada y al 100%, el plan
  queda `finalizado`.
- **Cómo mitiga.** Mientras se ejecuta, el plan aprobado reduce el estimado × avance, eje por eje y
  hacia abajo (D-037 sigue). En cada riesgo, lo que reducen sus planes se suma por eje y cada suma no
  pasa del impacto o la probabilidad del riesgo (`Riesgo::mitigacionPorEjes()`). Un plan 8 imp / 2 prob
  sobre un riesgo 5/5 mitiga 7, no 10.
- **Planes primero, controles después.** Los controles siguen restando del total, sin separar eje,
  sobre lo que dejan los planes. Piso 0.
- **Circuito.** En borrador la valoración se guarda en el acto, con su entrada en el historial. Fuera
  de borrador es un cambio de campo (`Actualizacion::registrarCambioCampos()`). Sobre un plan aprobado
  queda como propuesta: la valida el gerente y la aprueba el comité, y no mueve el residual hasta
  entonces. Una propuesta pendiente sobre la misma valoración frena otra. **El comité no valora**:
  aprueba lo que le proponen, como en el recálculo de un riesgo (D-046).
- **Datos existentes.** Los planes de antes no tienen estimación: mitigan 0 hasta que alguien los
  valore, así que los residuales suben. El detector de la revisión inicial lo marca como advertencia
  (`sin_valor`). La migración limpia el número de las propuestas pendientes que lo llevaban, para que
  sigan aplicando; el `diff` del historial queda como estaba.

**Motivo.** El cliente quería que el valor de mitigación del plan no fuera subjetivo. Además, el
número entero sobre el total no respetaba la forma del riesgo: un plan que actúa sobre el impacto no
puede bajar más impacto del que hay.

**Descartado.**
- **Controles también por eje.** Es más coherente, pero hay que rediseñar los checks del control.
  Queda para cuando haga falta.
- **Nada hasta la evaluación final.** El plan dejaría de mitigar durante la ejecución, cosa que D-037
  había resuelto a propósito.
- **Un estado "finalizado" en el ciclo del plan.** Alcanza con una condición derivada
  (evaluación final aplicada y avance 100) sin tocar el ciclo de estados.
- **Mantener el número manual como respaldo para los planes viejos.** Harían convivir dos reglas.
- **Que el plan sin estimación sea error en la revisión inicial** (como el riesgo sin evaluación,
  D-046). Se dejó como advertencia; si se quiere forzar la valoración antes de firmar, es cambiar el
  nivel en `DetectorInconsistencias::plan()`.

**Efecto en cascada anotado.** Núcleo: cambia el residual de todo riesgo con planes. Esquema
(migración `2026_11_13_000001_evaluacion_de_planes`), `PlanAccion` (`reduccion_nominal`,
`reduccion_efectiva`, `reduccion_efectiva_proyectada`, `finalizado`, `motivosBloqueoValidacion()`,
`motivoBloqueoValoracion()`, `registrarValoracion()`; sale `mitigacionEfectiva()`), `Riesgo`
(`mitigacion_planes` y su proyectada, `mitigacionPorEjes()`), `GestionPlanes` (sale el input de
mitigación), `PlanAccionController::validar`/`aprobar`, `ValidacionMasivaService`, detector de la
revisión inicial, factory (estimación con todo en "no" por defecto, estado `sinValorar()`) y seeder.

Tests: `MitigacionPlanTest` (reescrito) y `ValorPlanTest` (nuevo); adaptados los que cargaban el número
en la relación.

Fuente: sesión 2026-11-13, con el usuario presente. Las preguntas, en `docs/preguntas_plan.txt`.

---

## D-051 — El control se valora con un cuestionario y la evidencia aplica por tramos (2026-11-17)

**Decisión.** El valor de un control deja de salir de los 5 checks provisorios de D-040 y la relación
control-riesgo deja de tener número propio. Reemplaza las partes de D-040 sobre el número del control,
el número de la relación, el tope, el recorte y la propagación. El testeo del auditor por relación
sigue igual.

- **Cuestionario** (`config/control_preguntas.php`, del documento del cliente). Son 7 preguntas de
  sí/no:

  | Pregunta | Sí | No |
  |---|---|---|
  | ¿Está operativo hoy? | 1 | 0 |
  | ¿Está documentado? | 2, con el procedimiento como texto libre | 0 |
  | ¿Ocurre en un sistema? | 3, con uno o más de la lista, u «otro» con texto | 1 (manual) |
  | ¿Tiene responsable? | 1 | 0 |
  | ¿Tiene una frecuencia? | 1, con cuál | 0 |
  | ¿Deja evidencia? | 1 | 0 |
  | ¿Previno o detectó errores? | 1 | 0 |

  El puntaje va de 1 a 10.

  En el texto original la última pregunta valía 1 por sí y 2 por no. El usuario confirmó que era un
  error.
- **Expresión de deseo.** Si la primera respuesta es «no», el cuestionario se contesta igual y el
  puntaje se muestra, pero el control **mitiga 0** y queda deficiente.
- **Clasificación.** Menos de 4 es deficiente (rojo), de 4 a 6 moderado (amarillo) y 7 o más suficiente
  (verde).
- **El valor es del control.** `mitigacion_default` sale del cuestionario (hook `saving`) y vale igual
  en cada riesgo que el control mitiga. Salen `control_riesgo.mitigacion` y `control_riesgo.checks`.
- **Evidencia por tramos.** Cada relación aplica un porcentaje del valor del control según su evidencia
  de cumplimiento, hacia abajo y por relación (D-037 sigue):

  | Evidencia | Aplica |
  |---|---|
  | Menos de 60 | 0 % |
  | 60–69 | 20 % |
  | 70–79 | 40 % |
  | 80–90 | 60 % |
  | 91–98 | 80 % |
  | 99–100 | 100 % |

  La regla vive en `Control::aplicarEvidencia()`.
- **Orden del residual.** No cambia: primero los planes por eje (D-050) y después los controles sobre
  lo que queda, con piso 0.
- **Circuito.**
  - En borrador, el área contesta el cuestionario y se guarda en el acto.
  - Fuera de borrador, el área lo cambia por propuesta, con el circuito de siempre. El comité no valora:
    aprueba lo que le proponen.
  - Con el control aprobado, el **auditor**, de cualquier área, lo reevalúa **en el acto** con
    `ControlPolicy::reevaluar`. Lleva un comentario obligatorio y adjuntos opcionales, y no pasa por
    gerente ni comité.
  - El auditor no propone por el circuito del área.
  - Una propuesta pendiente sobre el cuestionario frena otra, y también la reevaluación del auditor.
- **Requisito para validar.** Sin cuestionario, el control no se valida ni se aprueba. Vale también en
  la validación masiva y en la cascada de un riesgo, donde ese control queda en su estado y el resto
  sigue.
- **Datos existentes.** Los controles de antes no tienen cuestionario. **Conservan su número** hasta que
  alguien lo conteste, y se clasifican por ese número. El detector de la revisión inicial los marca
  como advertencia (`sin_cuestionario`). Las relaciones con número propio (la carga inicial) pasan a
  usar el valor del control.

**Motivo.** El cliente quería que el valor del control no fuera subjetivo y que se aplicara igual en
todos los riesgos. Según auditoría, la evidencia regula ese valor por escalones, no en proporción
exacta.

**Descartado.**
- **Mitigación 0 para los controles viejos hasta contestar**, como los planes en D-050. El usuario
  prefirió que conserven su número: se espera una reevaluación general.
- **Que sólo el auditor conteste el cuestionario.** El control nace y se valida por el ciclo normal del
  área. El auditor entra recién sobre lo aprobado.
- **Una tabla propia para las reevaluaciones del auditor**, como `testeos`. Alcanza con una
  `Actualizacion` aprobada con `origen = reevaluacion_auditor`, con el comentario como mensaje y los
  adjuntos en su colección. Queda excluida de `esAprobacion()`, así que no admite carga de comité.
- **Controles por eje**, como los planes. Sigue en el ROADMAP.

**Efecto en cascada anotado.**
- **Núcleo.** Cambia el residual de todo riesgo con controles: hay tramos y no hay número por relación.
  También cambian la autorización (habilidad nueva con sus 403) y el ciclo, porque el cuestionario pasa
  a ser requisito para validar.
- **Migraciones.**
  - `2026_11_17_000001_relacion_control_sin_numero` saca el número y los checks del pivot, y limpia
    las propuestas pendientes que los llevaban.
  - `2026_11_17_000002_evaluacion_de_controles` agrega `controles.evaluacion`, saca `controles.checks`
    y limpia de las propuestas pendientes los checks y el número que los acompañaba.
- **`Control`.**
  - Se agregan `aplicarEvidencia()`, `puntaje`, `clasificacion()`, `motivosBloqueoValidacion()`,
    `motivoBloqueoValoracion()`, `registrarValoracion()` y `reevaluar()`.
  - Salen `CHECKS`, `numeroRelacion()`, `trasCambiarDefault()` y la propagación y el recorte.
- **Otros modelos.** `ControlRiesgo` sin hook. `Actualizacion` pierde `registrarCambioPivot()`, la
  operación `actualizar` por elemento y el flag `propagar_mitigacion`.
- **Servicios.** `EvaluacionControl` es nuevo. `ValidacionMasivaService` bloquea los controles sin
  cuestionario.
- **Componentes.**
  - `ValorControl` es nuevo.
  - `GestionControles` y `RiesgosControl` pierden los checks por relación.
  - `FichaControl` sólo edita el nombre y la descripción.
  - `InfoControl` pasa a ser una card de datos.
- **Detector y datos de prueba.** El detector gana `sin_cuestionario` y pierde `asociacion_en_cero`.
  El factory queda sin cuestionario por defecto y suma el estado `valorado()`. Se ajustaron los
  seeders.
- **Docs.** Cambia el axioma 2 de CLAUDE.md.

Tests: `ValorControlTest` (nuevo), `EfectividadRelacionTest` (reescrito con los tramos) y
`TesteoRelacionTest`. Se borraron `ChecksRelacionTest` y `PropagacionMitigacionControlTest`, y se
adaptaron los que cargaban el número en la relación.

Fuente: sesión 2026-11-17, con el usuario presente.

---

## D-052 — Un usuario puede tener el rol de gerente y el de comité, y elige con cuál guarda (2026-11-17)

**Decisión.** Los roles pasan de la columna `users.rol` a spatie/laravel-permission (`gerente`,
`comite`, `empleado`, `auditor`) para que un usuario tenga más de uno. El caso que lo motiva es
Mercapidez: es gerenta y además encargada del comité. Su área no cambia, y Munafo sigue como comité.
Spatie sólo contesta qué roles tiene cada usuario: la autorización sigue en las Policies (axioma 1),
sin permisos finos. Los roles se asignan por migración de datos y seeder, sin pantalla.

**Con los dos roles:**
- **Ve la unión** de lo que ve cada rol: lo público y los borradores de su subárbol, nunca los
  borradores ajenos (`User::esSoloComite()` es el único que corta a "sólo lo público").
- **Como gerente**, valida y rechaza borradores, y crea, sólo en su subárbol. El rol de comité no
  agranda eso.
- **Como comité**, aprueba y rechaza lo validado de cualquier área, y edita o elimina en cualquier área
  (`User::puedeOperarEnArea()`). Antes el alcance del comité salía de que su área era la raíz del
  árbol; con su área propia eso no alcanzaba.
- **Recalcula y valora** (cuestionarios de controles y planes) sólo como gerente, en su área: el
  comité no recalcula ni valora (D-046) y eso no cambia.
- **Pendientes y el Panel** suman las dos bandejas: lo que valida en su subárbol y lo que aprueba en
  todas.
- **Puede aprobar como comité lo que ella misma propuso o validó.** Queda registrado como aprobación del
  comité.

**Elegir con qué rol se guarda.** Sólo se pregunta cuando los dos roles dan resultados distintos: al
guardar un cambio sobre algo **aprobado de su propio subárbol** (`User::eligeRolEn()`). En borrador o
validado los dos dan "validado", y fuera de su subárbol sólo puede actuar como comité, así que ahí no se
pregunta. El modal (`auditoria.partials.elegir-rol-modal`, trait `EligeRol`) ofrece dos caminos:
- **Enviar como propuesta**: nace validada, como la de cualquier gerente.
- **Establecer como comité**: nace aprobada, se aplica en el acto y guarda el N° y la fecha del comité
  (opcionales, como en D-039) en la misma `Actualizacion`.

Vale en las fichas de los cinco elementos, los bloques de relaciones, la actualización genérica y la
eliminación del riesgo (radio en el modal). El servidor ignora el pedido de establecer como comité de
quien no tiene el rol.

**Descartado.**
- **Un usuario aparte para el comité.** No se quieren usuarios creados sólo para eso.
- **Un selector de rol para toda la sesión.** Cambiaría también lo que ve, y obliga a acordarse de
  volver al otro modo.
- **Preguntar en toda edición.** En la mayoría de los casos las dos opciones terminan igual.
- **Un valor de rol combinado (`gerente_comite`).** Es una combinación fija que no escala a otra mezcla.
- **Bloquear que apruebe lo propio.** Se prefirió que lo gestione en la misma pantalla, con registro.

**Efecto en cascada anotado.**
- **Migraciones.** Las tablas de spatie y `2026_11_17_110000_roles_de_usuario_a_spatie`, que pasa cada
  rol a spatie y borra `users.rol`.
- **`User`.** `esGerente()`, `esComite()` y los demás usan `hasRole()`. Se agregan `esSoloComite()`,
  `puedeOperarEnArea()`, `actuaComoGerenteEn()` y `eligeRolEn()`.
- **Policies.**
  - Las cinco de entidades usan `puedeOperarEnArea()` en `update`, `delete`, `aprobar` y el rechazo de
    lo validado, y cortan sólo al comité puro en `view`.
  - `RevisionInicialPolicy` deja habilitado al gerente con doble rol.
- **`Actualizacion`.** `estadoInicialParaCambio()` recibe el área y `$comoComite`, y `registrar*()`
  reciben los datos del comité. Las cuatro copias de la regla en los bloques se reemplazaron por la del
  trait.
- **Otros archivos tocados.** `HasVisibilityScope`, `PendienteController`, `PanelRiesgos`,
  `InternoController`, y los `motivoBloqueo*` de `Riesgo`, `Control` y `PlanAccion`.
- **Tests.** Los tests usan los states de la factory (`->gerente()`, `->comite()`). Los nuevos están en
  `DobleRolGerenteComiteTest`.
- **Docs.** Cambia el axioma 1 de CLAUDE.md: el comité es un rol, no "`area_id = null`".

Fuente: sesión 2026-11-17, con el usuario presente.

---

## D-053 — Lo que el comité establece en el acto pide confirmación con N° y fecha (2026-11-17)

**Decisión.** Cuando un cambio sobre algo aprobado se va a aplicar en el acto como comité, antes de
guardar se abre el modal de D-052 sin la opción de propuesta: pide el N° y la fecha del comité y un
botón "Establecer como comité". Vale para el comité puro y para quien tiene doble rol fuera de su
subárbol. Con doble rol en su subárbol sigue el modal de elegir de D-052.

- **El motivo** es que un cambio del comité aplicaba directo con un solo clic, y cargar el comité
  después llevaba dos pasos más (D-039).
- **N° y fecha siguen siendo opcionales**, como en D-039: el modal ya funciona como confirmación. Se
  pueden completar después.
- **Dónde aplica:** las fichas, los bloques de relaciones, la actualización genérica y la eliminación
  del riesgo. En la eliminación el modal pasa a "Eliminar como comité" con los campos del comité.
- **Las notas sueltas no lo piden**, porque no se aprueba nada.

**Descartado.** N° y fecha obligatorios: hay casos en que el comité actúa antes de tener el acta.

**Efecto en cascada anotado.**
- **Trait `EligeRol`.** Suma `estableceComoComite()` y `pedirGuardar()`, que es lo que llama el botón de
  guardar. `GestionActualizaciones` redefine `guardaCambiosParaComite()` para que una nota no lo pida.
- **Riesgo.** `RiesgoController::show()` pasa `comiteEliminacion` al modal de eliminación.

Tests en `DobleRolGerenteComiteTest`:
- `el_comite_confirma_con_numero_y_fecha_al_editar_lo_aprobado`;
- `una_nota_del_comite_no_pide_comite`;
- `el_comite_elimina_con_numero_y_fecha`.

Fuente: sesión 2026-11-17, con el usuario presente.

---

## D-054 — El PEIS es un objetivo padre y sólo se asocia a riesgos de Corrupción (2026-11-20)

**Decisión.** El PEIS (Plan Estratégico de Integridad Sostenible) deja de ser un catálogo suelto
(`PeisItem`, D-010) y pasa a ser un **objetivo de tipo PEIS** (`objetivos.es_peis`).

- **Es un objetivo normal.** Pertenece al área Fortalecimiento Institucional y tiene el ciclo de
  estados, las Policies, el historial y los adjuntos de cualquier objetivo. Las otras gerencias lo ven
  cuando está aprobado.
- **Otros objetivos le contribuyen.** El pivot `objetivo_peis` (`objetivo_id`, `peis_id`) reemplaza a
  `objetivo_peis_item`. Las relaciones son `Objetivo::peis()` y `Objetivo::contribuyentes()`.
  "Contribuye al PEIS" ya no es una columna: es tener el vínculo. En el formulario queda un toggle
  que exige elegir al menos un PEIS.
- **Sólo entra en riesgos cuyo tipo lo admite.** El flag `tipos_riesgo.admite_peis` está en true sólo
  para Corrupción, con el mismo criterio de flag que `restringe_respuesta`. Lo consulta
  `Riesgo::admitePeis()`. `GestionObjetivos` saca los PEIS del modal y los rechaza en `agregar()` y
  `guardar()`.
- **Cuenta como cualquier objetivo** para "al menos un objetivo validado o aprobado" al validar el
  riesgo.
- **Un riesgo con un PEIS vigente no cambia a un tipo que no lo admite.** La regla vive en
  `reglaTipoRiesgo()`, así la toman la edición del borrador, la ficha y las actualizaciones.
- **`es_peis` se fija al crear y no cambia.** Así no queda un PEIS con contribuyentes que deja de
  serlo, ni un objetivo ya asociado a riesgos de otro tipo que pasa a ser PEIS.
- **Un PEIS no contribuye a otro PEIS.**

**Motivo.** Pedido del usuario: un PEIS es un objetivo padre al que contribuyen otros objetivos, y
los riesgos de Corrupción también pueden tenerlo como objetivo propio.

**Descartado.**
- Dejar `PeisItem` como catálogo y sumarle un pivot hacia `riesgos`. El PEIS se quedaba sin estado y
  sin dueño.
- Que sólo el comité pueda crear un PEIS. Hubiera sido una regla nueva en `ObjetivoPolicy`, y por
  ahora basta con que sea un objetivo del área FC.

**Datos.** Se editó la migración original y se rehízo la carga inicial (`auditoria:carga-inicial
--force`). `PeisCargaInicialSeeder` crea cada fila de `PeisItems.csv` como un PEIS aprobado de FC: el
OE pasa a ser el nombre y el Eje la descripción. Los objetivos con PEIS=SI en `Objetivos.csv` sin
vínculo en `ObjetivoPeisItem.csv` pierden la marca. Cae el hallazgo `peis_sin_items` de la revisión
inicial.

**Hueco conocido.** Hay un caso que no se controla. Una propuesta pendiente agrega un PEIS a un
riesgo de Corrupción, y antes de que se apruebe el riesgo cambia de tipo. Al aprobar la propuesta, el
PEIS queda en un riesgo que no lo admite. Los caminos que aplican propuestas no revalidan este caso.

Tests en `ObjetivoPeisTest`. Reemplaza la parte de catálogo de D-010.

Fuente: sesión 2026-11-20, con el usuario presente.

---

## D-055 — Un objetivo sin riesgos no se firma, y los riesgos también se asocian desde el objetivo (2026-11-20)

**Decisión.**
- **Firma.** En la revisión inicial, un objetivo sin riesgos asociados pasa de advertencia a
  **error**, así que bloquea la firma. Si tiene una propuesta validada que le agrega un riesgo, queda
  "en curso" como cualquier otro hallazgo. **Un PEIS sin riesgos no tiene hallazgo:** sus riesgos le
  llegan de forma indirecta por los objetivos que le contribuyen.
- **Asociar desde el objetivo.** La pantalla del objetivo tiene un bloque editable "Riesgos asociados"
  (`RiesgosObjetivo`).
  - **El cambio es del riesgo, no del objetivo.** Se pide `proponer` sobre cada riesgo y se sigue el
    mismo camino que el bloque Objetivos del riesgo. La lógica compartida vive en el trait
    `CambiaObjetivosDelRiesgo`.
  - **Riesgo en borrador:** se asocia directo.
  - **Riesgo validado o aprobado:** se aplica en el acto o queda una propuesta en el historial del
    riesgo, con la elección de rol de D-052 y D-053.
  - **Las acciones son de a una**, sin selección + guardar, porque cada riesgo tiene su propio estado
    y su propio modo de cambio.
  - **El buscador** muestra sólo los riesgos sobre los que el usuario puede proponer y que no tienen
    ya una propuesta pendiente con este objetivo.
  - **Quitar se bloquea** si es el único objetivo vigente del riesgo.
  - **Un PEIS** sólo agrega riesgos de Corrupción (D-054).

**Motivo.** Pedido del usuario. Firmar un objetivo que no responde a ningún riesgo no tiene sentido,
y en la carga inicial la mayoría de los objetivos no tiene riesgos. Asociarlos desde el objetivo
acelera la revisión.

**Descartado.** Tratar el alta como un cambio del objetivo, con la propuesta en su historial y
alcanzando con `proponer` sobre el objetivo. Permitía asociar riesgos de otra gerencia sin que
intervenga el dueño del riesgo.

Tests en `RiesgosObjetivoTest` y `DetectorInconsistenciasTest`.

Fuente: sesión 2026-11-20, con el usuario presente.

---

## D-056 — La actividad muestra lo registrado desde la contraparte y los testeos (2026-11-20)

**Decisión.** La actividad (variante `timeline` de `GestionActualizaciones`) de un elemento cuenta su
evolución completa, no sólo lo registrado en su propio historial.

- **Relaciones.** Un cambio de relación se sigue registrando en un solo lado: la asociación
  riesgo–objetivo, riesgo–control y riesgo–plan en el riesgo (también cuando se hace desde el
  objetivo, D-055), y la de plan–tarea en el plan. La contraparte la muestra **derivándola al leer**:
  trae las Actualizaciones del otro elemento cuyo diff de relaciones la menciona
  (`ActividadRelacionada::entradas()`). En la contraparte son de **solo lectura**: sin validar,
  rechazar, aprobar, retirar ni cargar comité, con un link «Registrado en el riesgo «X»». Una
  propuesta pendiente se ve pendiente y una rechazada, rechazada, porque es la misma entrada.
- **Visibilidad.** Se oculta lo registrado en un elemento que quien mira no puede ver
  (`can('view')`). Lo aprobado es visible para todos; el caso real es un riesgo en borrador de otra
  gerencia que usa un objetivo aprobado, que no aparece hasta que se apruebe.
- **No se duplica.** La eliminación de un plan no se deriva a sus tareas (ya tienen «Eliminada junto
  con el plan»).
- **Testeos (D-040).** Todos, también los que confirman el %, aparecen en la actividad del control y
  del riesgo de la relación, con comentario, % y adjuntos, leídos de la tabla `testeos`
  (`ActividadRelacionada::testeos()`). En el riesgo, el que movió el % se cuenta una vez, por su
  Actualizacion; en el control, por el testeo.
- **Reevaluación del auditor (D-051).** Sigue sólo en la actividad del control.

**Motivo.** Pedido del usuario: si se asocia el riesgo A al objetivo B, el historial de B quedaba
vacío. Cada elemento tiene que tener su propia evolución.

**Descartado.** Espejar al escribir: crear una entrada en la contraparte en cada uno de los ~10
lugares que registran relaciones. Obligaba a mantener dos copias del ciclo de una propuesta, y lo ya
registrado no aparecía sin migrar.

**Pendiente.** La contribución a un PEIS (`objetivo_peis`) hoy no deja rastro en ningún historial.

Tests en `ActividadRelacionadaTest`.

Fuente: sesión 2026-11-20, con el usuario presente.

---

## D-057 — La contribución a un PEIS queda en el historial (2026-11-20)

**Decisión.** Completa el pendiente de D-056. Asociar o quitar los PEIS a los que contribuye un
objetivo (`objetivo_peis`, D-054) se registra en el historial del objetivo que contribuye, como
`diff.relaciones.peis` (`agrega` / `quita`, con id y nombre). No se agrega una entrada aparte: va en la
que ya existía, el alta («Objetivo creado») o la edición del borrador («Borrador modificado»). La
derivación de D-056 lo muestra en la actividad del PEIS, como «Contribuyentes», con link al objetivo.

Hoy la contribución sólo cambia en el alta y en la edición del borrador (`ObjetivoController`); lo
validado no la edita.

**Motivo.** Pedido del usuario: todas las relaciones tienen que dejar rastro en los dos elementos.

Tests en `ActividadRelacionadaTest`.

Fuente: sesión 2026-11-20, con el usuario presente.

## D-058 — En la revisión inicial se firma resolviendo o proponiendo el borrado (2026-11-20)

**Decisión.** En la revisión inicial, el responsable primario firma
para decir cómo se trata cada elemento. Hay dos salidas válidas:

1. **Resolver** las inconsistencias, que es el circuito de hoy.
2. **Proponer el borrado**, con motivo obligatorio (como todo rechazo, D-031). Sirve para un elemento
   que ya no corresponde tenerlo: se terminó de realizar, otro lo tapa, ya no existe. Con la propuesta
   de borrado cargada, sus inconsistencias dejan de bloquear la firma, y el elemento se firma igual.

La firma no espera al comité. La propuesta sigue el circuito de eliminación de D-047: pasa a `borrado`
recién cuando la aprueba el comité, y eso es aparte de la revisión inicial.

Aplica a **todos los elementos** de la revisión: riesgos, controles, objetivos, planes de acción y
tareas. Por eso depende de llevar la eliminación por propuesta (D-047, hoy solo en riesgos) al resto de
las entidades (ítem del ROADMAP).

**Si el comité rechaza.** Vale para cualquier propuesta en la que se apoyó una firma, no solo para el
borrado. Si el comité rechaza la propuesta, la firma deja de valer y el elemento vuelve a la revisión
con sus inconsistencias. Lo mismo pasa con otras propuestas: un riesgo que se asocia a un objetivo
como propuesta, se firma, y el comité la rechaza, le vuelve a aparecer al usuario como inconsistencia.

**Los vínculos.** Lo que se propone borrar sigue contando para los demás hasta que el comité lo
aprueba. Si al aprobarse deja a otro elemento inconsistente (un objetivo sin riesgos, D-055), aparece
una inconsistencia nueva en ese otro elemento. No se anticipa al proponer.

**Alcance.** La revisión inicial no tiene que dejar todo perfecto. Su objetivo es una limpieza fuerte
del estado actual, en el que casi todo está inconsistente. Es esperable que la pantalla de
inconsistencias se vuelva a abrir cada tanto para reacomodar lo que vaya quedando.

**Motivo.** Pedido del usuario: la firma es la decisión sobre qué hacer con el elemento. Sostener las
inconsistencias de algo que se va a borrar es trabajo perdido.

**Implementación.**
- `DetectorInconsistencias::detectar()`: con una eliminación pendiente (validada, o en borrador en la
  vista previa de "Validar y firmar"), todas las inconsistencias salen `en_curso`. La firma las
  guarda en `arreglos_pendientes`, como cualquier arreglo que espera al comité.
- `Actualizacion::marcarRechazada()` llama a `RevisionInicial::reabrirTrasRechazo()`. Esa función
  revisa el elemento de la propuesta y los del otro lado de sus relaciones. Si alguno de sus
  `arreglos_pendientes` vuelve a ser error o advertencia, borra la firma y deja una nota en la
  actividad. Es la única excepción a que la firma sea un registro que no se deshace.
- Control, objetivo, plan y tarea se eliminan por propuesta, como el riesgo. Hay ruta
  `{entidad}/eliminacion`, Policy `proponerEliminacion()` y un trait `Concerns\ProponeEliminacion`.
  El modal genérico está en `partials/modal-eliminacion`. Lo aprobado ya no se borra directo:
  `delete()` queda solo para lo que no está aprobado. Así se cierra el ítem pendiente de D-047.
- Propuesto solo, un control o un plan se elimina aunque otros riesgos dependan de él. El control
  compartido se borra igual, y el plan se borra aunque sea el único de un riesgo «mitigar». El
  chequeo de "otros riesgos" queda solo para la eliminación junto con un riesgo.
- La card de la ficha suma "Proponer eliminación" cuando hay algo abierto, y abre el modal con el
  evento de ventana `abrir-eliminacion`.

Tests en `RevisionInicialEliminacionTest` y `EliminacionPorPropuestaTest`.

Fuente: sesión 2026-11-20, con el usuario presente.

## D-059 — Pendientes se ordena por naturaleza: altas, cambios y bajas (2026-11-24)

**Decisión.** La pantalla de Pendientes deja de ser una lista larga por tipo de entidad y pasa a
pestañas por **naturaleza** de lo que se decide:

- **Altas**: un elemento nuevo, en borrador (para validar) o validado (para aprobar).
- **Cambios**: una propuesta sobre algo ya aprobado.
- **Bajas**: una propuesta de eliminación (D-047, D-058). Se ve en rojo, con la transición
  `Aprobado → Eliminado` y el motivo a la vista, y el botón dice «Validar baja» / «Aprobar baja». Las
  bajas de controles y planes que se propusieron junto con la de un riesgo se muestran debajo de ella.

El tipo de entidad y el área quedan como filtros dentro de cada pestaña. Con doble rol (D-052), un
selector arriba separa «Me toca validar» de «Me toca aprobar»; las dos colas no se mezclan. Las filas
de elementos firmados en la revisión inicial apoyándose en propuestas que esperan (`arreglos_pendientes`)
llevan la marca «Revisión inicial» y se pueden filtrar; la revisión inicial, a su vez, muestra con qué
salida se firmó cada elemento y cuántas firmas esperan al comité, con un link a Pendientes.

**Motivo.** Pedido del usuario: una baja se veía igual que cualquier cambio, en verde y con
«Aprobar», y sólo abriendo el modal se entendía que se estaba eliminando. Para un comité que va a
recibir mucho de la revisión inicial, alta, cambio y baja son decisiones distintas.

**Descartado.** Pestañas por tipo de entidad (lo de antes, partido), por gerencia (útil para tratar
gerencia por gerencia, queda como filtro) y por riesgo, como carpeta con todo lo que cuelga (más
potente, pero hay elementos compartidos entre riesgos). Una sola cola mezclada para el doble rol.

**Implementación.** Sin cambios de autorización ni de flujo: `PendienteController::colas()` y la
`naturaleza` del payload; la vista filtra con Alpine. Tests en `PendienteControllerTest`.

Fuente: sesión 2026-11-24, con el usuario presente.

---

## D-060 — El control mitiga el impacto, la probabilidad o ambos (2026-12-01)

**Decisión.** Cada control declara qué eje del riesgo mitiga: **impacto**, **probabilidad** o
**ambos** (`controles.eje`). Reemplaza el «Controles por eje» descartado en D-050 y D-051. El valor del
control (cuestionario de D-051) y los tramos de evidencia por relación no cambian. Lo que cambia es
**dónde** resta ese valor.

- **El eje es del control.** Vale igual en todos los riesgos, como su valor. No hay eje por relación.
- **Se carga en el alta y en la edición, y es obligatorio.** Fuera de borrador se cambia desde la ficha,
  por propuesta, como el nombre y la descripción (`FichaControl`). No es parte del cuestionario: el
  auditor no lo toca en su reevaluación.
- **Cómo resta** (`Riesgo::mitigacionControlesPorEjes()`, regla única):
  1. Primero los planes, por eje y con tope (D-050, sin cambios).
  2. Los controles de impacto se suman y no pasan del impacto que dejaron los planes. Lo mismo los de
     probabilidad.
  3. Los de «ambos» restan del total, hasta lo que queda entre los dos ejes, como antes de D-060.

  Ej.: riesgo 3/7 sin planes y un control de impacto de 6. Mitiga 3 y el residual queda en 7. Si el
  control fuera de «ambos», mitigaría 6 y el residual quedaría en 4.
- **Controles existentes.** Quedan sin eje (`null`), que cuenta como «ambos»: su residual no cambia.
  La revisión inicial lo marca como **advertencia** (`sin_eje`), sin obligar a corregirlo antes de
  firmar.

**Motivo.** Pedido del cliente: un control puede actuar sólo sobre la probabilidad de que algo pase, o
sólo sobre su impacto. Restar del total dejaba que un control de impacto bajara probabilidad que no
toca. Ya pasaba lo mismo con los planes antes de D-050.

**Descartado.**
- **Eje por relación control-riesgo.** Volvía a poner un dato propio en la relación, algo que D-051 había
  sacado.
- **«Ambos» repartido 50/50, o el valor entero en cada eje.** El usuario eligió que «ambos» siga como
  hoy, sobre el total.
- **Eje dentro del cuestionario.** El alta no pide el cuestionario, y el eje tiene que ser obligatorio
  desde el alta.
- **Controles sin eje que mitigan 0**, como los planes sin valorar en D-050. Habría hecho subir de golpe
  los residuales de toda la carga.

**Efecto en cascada anotado.**
- **Núcleo.** Cambia el residual de todo riesgo con controles de un solo eje. `mitigacion_controles`
  (oficial y proyectada) ahora depende de lo que dejan los planes en cada eje.
- **Código.**
  - Migración `2026_12_01_000001_eje_de_los_controles`.
  - `Control::EJES` y `etiquetaEje()`.
  - `Riesgo`: `reduccionPlanesPorEje()` y `mitigacionControlesPorEjes()`. `mitigacionPorEjes()` suma la
    primera.
  - Previews de `GestionControles` y `GestionPlanes`: esta última ya no toma lo de los controles como
    base fija.
  - `ControlController::store`/`update`, `FichaControl`, `Actualizacion::diffLegible()`.
  - Detector de la revisión inicial, factory y seeder.

Tests: `EjeControlTest` (nuevo) y `DetectorInconsistenciasTest::un_control_sin_eje_es_advertencia`.

Fuente: sesión 2026-12-01, con el usuario presente.
