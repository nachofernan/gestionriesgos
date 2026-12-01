<?php

namespace App\Livewire\Auditoria\Riesgo\Show;

use App\Enums\Auditoria\RespuestaRiesgo;
use App\Livewire\Auditoria\Riesgo\Show\Concerns\BuscaEnModal;
use App\Livewire\Auditoria\Riesgo\Show\Concerns\PropuestasEnBloque;
use App\Models\Auditoria\Actualizacion;
use App\Models\Auditoria\Estado;
use App\Models\Auditoria\PlanAccion;
use App\Models\Auditoria\Riesgo;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Gestión de los Planes de Acción asociados a un Riesgo (patrón $seleccionados
 * en memoria → guardar()). Lo que cada plan descuenta no se carga acá: sale de
 * la valoración del propio plan, por eje y en proporción a su avance (D-050).
 * Si el riesgo está en borrador, sincroniza directo; si no, la asociación queda
 * como una Actualizacion (propuesta de cambio) que se aplica de inmediato sólo si
 * el estado resultante lo amerita (ver estadoParaActualizacion()). Emite
 * 'residual-actualizado' al cambiar la selección/mitigación para que la vista
 * recalcule el residual sin esperar a guardar (preview en memoria, vía Alpine,
 * no toca DB); el preview contempla también la mitigación ya persistida de los
 * controles. Al persistir de verdad, además dispatcha 'riesgo-actualizado' para
 * que InfoRiesgo y GestionActualizaciones se refresquen con datos frescos. Si el
 * riesgo tiene respuesta "Reducir/Mitigar" y ya está validado/aprobado, quitar()
 * no deja que se quede sin ningún plan que respalde ese estado (ver $exigePlan).
 */
class GestionPlanes extends Component
{
    use BuscaEnModal;
    use PropuestasEnBloque;

    public int $riesgoId;

    public int $valorTotal = 0;

    public bool $modalAbierto = false;

    public bool $editando = false;

    public bool $esBorrador = true;

    /** Gobierna la visibilidad de los botones de mutar (Editar / Proponer cambio) en la vista. */
    public bool $puedeActualizar = false;

    public string $estadoModelo = 'borrador';

    public string $error = '';

    /** Riesgo con respuesta "Reducir/Mitigar": quitar() no puede dejarlo sin plan que respalde su estado actual. */
    public bool $exigePlan = false;

    /**
     * Controles ya asociados que mitigan (aprobados), con su eje y su valor por
     * evidencia: base fija del preview de residual. Lo que restan depende de lo
     * que dejen los planes en cada eje (D-060), así que se recalcula en el preview.
     *
     * @var array<int, array{eje:?string, valor:int}>
     */
    public array $controlesBase = [];

    /** @var array<int, array{id:int, nombre:string, reduccion:array{impacto:int, probabilidad:int}, nominal:array{impacto:int, probabilidad:int}, avg_avance:?int}> */
    public array $seleccionados = [];

    /**
     * IDs de planes asociados que no se listan: los "borrado" (rechazados, quedan
     * en limbo — ver CLAUDE.md) y los que el usuario actual no puede ver
     * (borrador/validado de un área que no gestiona). Se preservan en el pivot al
     * guardar para no detacharlos silenciosamente (mismo patrón que
     * GestionTareas::$ocultosIds).
     *
     * @var array<int, int>
     */
    public array $ocultosIds = [];

    public function mount(Riesgo $riesgo): void
    {
        $this->riesgoId = $riesgo->id;
        $this->valorTotal = $riesgo->valor_total;
        $this->puedeActualizar = Auth::user()->can('proponer', $riesgo);
        $this->cargar();
    }

    /**
     * Otro bloque (o el historial) cambió el riesgo: se recarga lo vigente, salvo
     * que el usuario esté editando, para no pisarle lo que tiene a medio armar.
     */
    #[On('riesgo-actualizado')]
    public function refrescar(): void
    {
        if (! $this->editando) {
            $this->cargar();
        }
    }

    public function activarEdicion(): void
    {
        $this->editando = true;
        $this->error = '';
    }

    public function cancelarEdicion(): void
    {
        $this->cargar();
        $this->editando = false;
        $this->busqueda = '';
        $this->modalAbierto = false;
        $this->error = '';
        $this->dispatch('residual-actualizado', valor: $this->residualActual());
    }

    public function abrirModal(): void
    {
        $this->reiniciarFiltrosModal();
        $this->modalAbierto = true;
    }

    public function cerrarModal(): void
    {
        $this->reiniciarFiltrosModal();
        $this->modalAbierto = false;
    }

    public function agregar(int $planId): void
    {
        if ($this->elementoConPropuesta('planesAccion', $planId)) {
            return;
        }

        if (collect($this->seleccionados)->contains('id', $planId)) {
            return;
        }

        $plan = PlanAccion::with(['estado', 'area', 'tareas.estado'])->find($planId);
        if (! $plan) {
            return;
        }

        $this->seleccionados[] = [
            'id' => $plan->id,
            'nombre' => $plan->nombre,
            'descripcion' => $plan->descripcion,
            'estado' => $plan->estado?->nombre ?? 'borrador',
            'estado_color' => $plan->estado?->color ?? 'gray',
            'area' => $plan->area?->nombre,
            'reduccion' => $plan->reduccion_efectiva,
            'nominal' => $plan->reduccion_nominal,
            'avg_avance' => $plan->avance,
            'tareas_count' => $plan->tareas->count(),
            'vencimiento' => $plan->vencimiento?->format('d/m/Y'),
            'puede_ver' => Auth::user()->can('view', $plan),
            'url' => route('auditoria.planes.show', $plan->id),
        ];

        $this->error = '';
        $this->cerrarModal();
        $this->dispatch('residual-actualizado', valor: $this->residualActual());
    }

    /**
     * Un riesgo con respuesta "Reducir/Mitigar" ya validado/aprobado no puede
     * quedarse, tras quitar un plan, sin ninguno que respalde su estado actual
     * (validado exige un plan validado o aprobado; aprobado exige uno aprobado
     * — mismo requisito que Riesgo::motivosBloqueoValidacion()/
     * motivosBloqueoAprobacion(), aplicado acá para no poder retroceder por esta
     * vía). En borrador, o con otra respuesta, no hay restricción: recién se
     * exige al intentar validar.
     */
    public function quitar(int $planId): void
    {
        if ($this->elementoConPropuesta('planesAccion', $planId)) {
            return;
        }

        if ($this->exigePlan && ! $this->esBorrador) {
            $estadosQueRespaldan = $this->estadoModelo === 'aprobado' ? ['aprobado'] : ['validado', 'aprobado'];
            $restantes = collect($this->seleccionados)->reject(fn ($p) => $p['id'] === $planId);

            if (! $restantes->contains(fn ($p) => in_array($p['estado'], $estadosQueRespaldan, true))) {
                $this->error = $this->estadoModelo === 'aprobado'
                    ? 'Un riesgo aprobado con respuesta "Reducir/Mitigar" debe conservar al menos un plan de acción aprobado.'
                    : 'Un riesgo validado con respuesta "Reducir/Mitigar" debe conservar al menos un plan de acción validado (o aprobado).';

                return;
            }
        }

        $this->seleccionados = array_values(
            array_filter($this->seleccionados, fn ($p) => $p['id'] !== $planId)
        );
        $this->error = '';
        $this->dispatch('residual-actualizado', valor: $this->residualActual());
    }

    /**
     * Si el riesgo está en borrador, sincroniza los planes de inmediato. Si no,
     * arma el diff (agrega/quita) y lo guarda
     * como Actualizacion; según el estado que le toque (estadoParaActualizacion())
     * la aplica en el momento o la deja pendiente de validación.
     */
    public function guardar(): void
    {
        $riesgo = Riesgo::with('planesAccion.estado')->findOrFail($this->riesgoId);
        $this->authorize('proponer', $riesgo);

        // Los ocultos (borrado / no visibles) se re-agregan al sync para no detacharlos.
        $sync = [];
        foreach ([...collect($this->seleccionados)->pluck('id'), ...$this->ocultosIds] as $id) {
            $sync[(string) $id] = [];
        }

        $diffRel = $this->construirDiff($riesgo);

        if ($this->esBorrador) {
            $riesgo->planesAccion()->sync($sync);

            // Dejar rastro del cambio en el historial también en borrador, pero sólo
            // si la selección realmente cambió (mismo diff que pinta la vista de
            // actualizaciones vía data['diff']['relaciones']).
            if (! empty($diffRel)) {
                $riesgo->actualizaciones()->create([
                    'user_id' => Auth::id(),
                    'mensaje' => 'Planes de acción asociados',
                    'estado_id' => Estado::borrador()->id,
                    'data' => ['tipo' => 'edicion', 'diff' => ['relaciones' => ['planesAccion' => $diffRel]]],
                ]);
                $this->dispatch('riesgo-actualizado');
            }

            $this->editando = false;
            $this->dispatch('residual-actualizado', valor: $this->residualActual());
            session()->flash('ok', 'Planes de acción actualizados.');
        } else {
            $modo = $this->modoCambio();
            $estadoId = $this->estadoParaActualizacion();

            $data = ['tipo' => 'cambio', 'relaciones' => ['planesAccion' => ['sync' => $sync]]];
            if (! empty($diffRel)) {
                $data['diff'] = ['relaciones' => ['planesAccion' => $diffRel]];
            }

            $aplicarAhora = $modo === 'directo';

            if ($aplicarAhora) {
                // El cambio se aplica en el acto: se marca activated_by para que el
                // historial lo rotule "Cambios aplicados" y no "Cambios propuestos".
                $data['activated_by'] = Auth::user()->name;
                $riesgo->planesAccion()->sync($sync);
                $riesgo->actualizaciones()->create([
                    'user_id' => Auth::id(),
                    'mensaje' => 'Planes de acción asociados actualizados',
                    'estado_id' => $estadoId,
                    'data' => $data,
                ] + $this->columnasComiteElegido());
                $this->dispatch('riesgo-actualizado');
                $this->cancelarEdicion();
                session()->flash('ok', 'Planes de acción actualizados.');
            } else {
                // Fuera del modo directo, cada alta/baja/cambio es su propia propuesta.
                $this->proponerPorElemento($riesgo, 'planesAccion', $diffRel, $estadoId, 'plan de acción');

                $this->dispatch('riesgo-actualizado');
                $this->cancelarEdicion();
                session()->flash('ok', 'Propuesta registrada. Pendiente de validación.');
            }
        }
    }

    /**
     * Diff (agrega/quita) entre los planes actualmente
     * persistidos en el riesgo y la selección en memoria. Vacío si nada cambió.
     * Lo consumen ambas ramas de guardar() (borrador y propuesta de cambio) y lo
     * pinta el historial de actualizaciones vía data['diff']['relaciones'].
     * Compara sólo contra los planes vigentes (no ocultos, ver cargar()) para que
     * el diff no proponga "quitar" un oculto que en realidad se preserva.
     */
    private function construirDiff(Riesgo $riesgo): array
    {
        $user = Auth::user();
        $antesMap = $riesgo->planesAccion
            ->reject(fn ($p) => $p->estado?->nombre === 'borrado' || ! $user->can('view', $p))
            ->mapWithKeys(fn ($p) => [$p->id => ['nombre' => $p->nombre]]);
        $antesIds = $antesMap->keys();
        $despuesIds = collect($this->seleccionados)->pluck('id');

        return array_filter([
            'agrega' => collect($this->seleccionados)
                ->filter(fn ($p) => ! $antesIds->contains($p['id']))
                ->map(fn ($p) => ['id' => $p['id'], 'nombre' => $p['nombre']])
                ->values()->toArray(),
            'quita' => $antesMap->filter(fn ($v, $k) => ! $despuesIds->contains($k))
                ->map(fn ($v, $k) => ['id' => $k, 'nombre' => $v['nombre']])
                ->values()->toArray(),
        ], fn ($a) => ! empty($a));
    }

    /**
     * Residual = valor total menos lo que reducen los planes seleccionados que
     * estén aprobados (por eje, con tope, D-050) menos lo que restan los
     * controles ya asociados sobre lo que dejan esos planes en cada eje
     * (Riesgo::mitigacionControlesPorEjes(), D-060). No persiste, es sólo
     * feedback en vivo. Misma regla que Riesgo::getValorResidualAttribute.
     * Tests: el_preview_en_vivo_de_planes_cuenta_los_aprobados_en_proporcion_a_su_avance,
     * la_preview_de_gestion_planes_respeta_el_eje_de_los_controles.
     */
    private function residualActual(): int
    {
        $riesgo = Riesgo::findOrFail($this->riesgoId);
        $planesPorEje = $riesgo->reduccionPlanesPorEje(
            collect($this->seleccionados)->filter(fn ($p) => ($p['estado'] ?? null) === 'aprobado')->pluck('reduccion')
        );

        return max(0, $this->valorTotal - array_sum($planesPorEje) - $riesgo->mitigacionControlesPorEjes($this->controlesBase, $planesPorEje));
    }

    private function cargar(): void
    {
        $riesgo = Riesgo::with(['planesAccion.estado', 'planesAccion.area', 'planesAccion.tareas.estado', 'controles.estado', 'estado'])->findOrFail($this->riesgoId);
        $this->estadoModelo = $riesgo->estado?->nombre ?? 'borrador';
        $this->areaModelo = Actualizacion::areaDe($riesgo);
        $this->valorTotal = $riesgo->valor_total;
        $this->esBorrador = $this->estadoModelo === 'borrador';
        $this->exigePlan = $riesgo->respuesta === RespuestaRiesgo::Mitigar;

        $this->controlesBase = $riesgo->controles
            ->filter(fn ($c) => $c->mitiga())
            ->map(fn ($c) => ['eje' => $c->eje, 'valor' => $c->pivot->mitigacionEfectiva((int) $c->mitigacion_default)])
            ->values()->toArray();

        $user = Auth::user();

        // Los planes "borrado" o no visibles para el usuario actual quedan fuera de
        // la lista pero se recuerdan para preservarlos en el pivot al guardar (ver
        // $ocultosIds y guardar()).
        $this->ocultosIds = $riesgo->planesAccion
            ->filter(fn ($p) => $p->estado?->nombre === 'borrado' || ! $user->can('view', $p))
            ->pluck('id')->all();

        $this->seleccionados = $riesgo->planesAccion
            ->reject(fn ($p) => $p->estado?->nombre === 'borrado' || ! $user->can('view', $p))
            ->sortBy(fn ($p) => Estado::peso($p->estado))
            ->map(fn ($p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'descripcion' => $p->descripcion,
                'estado' => $p->estado?->nombre ?? 'borrador',
                'estado_color' => $p->estado?->color ?? 'gray',
                'area' => $p->area?->nombre,
                'reduccion' => $p->reduccion_efectiva,
                'nominal' => $p->reduccion_nominal,
                'avg_avance' => $p->avance,
                'tareas_count' => $p->tareas->count(),
                'vencimiento' => $p->vencimiento?->format('d/m/Y'),
                'puede_ver' => true,
                'url' => route('auditoria.planes.show', $p->id),
            ])->values()->toArray();
    }

    public function render()
    {
        $riesgoVista = Riesgo::with(['planesAccion.estado'])->findOrFail($this->riesgoId);
        $propuestas = $this->propuestasDe($riesgoVista, 'planesAccion');
        $bloqueados = $this->idsConPropuesta($propuestas, 'planesAccion');
        $yaIds = collect($this->seleccionados)->pluck('id')->merge($bloqueados);

        $planesConTareas = PlanAccion::with(['tareas.estado', 'tareas.area', 'tareas.user'])
            ->whereIn('id', $yaIds)
            ->get()
            ->keyBy('id');

        $resultados = $this->modalAbierto
            ? PlanAccion::query()
                ->with(['estado', 'area', 'tareas.estado'])
                ->visiblePara(Auth::user())
                ->whereNot('estado_id', Estado::borrado()->id)
                ->tap(fn ($q) => $this->aplicarFiltrosModal($q, 'planes_accion'))
                ->when($this->busqueda, fn ($q) => $q->where('planes_accion.nombre', 'like', '%'.$this->busqueda.'%'))
                ->whereNotIn('planes_accion.id', $yaIds)
                ->join('estados', 'estados.id', '=', 'planes_accion.estado_id')
                ->select('planes_accion.*')
                ->orderByRaw(Estado::ordenSql().' asc')
                ->orderBy('planes_accion.nombre')
                ->limit(20)
                ->get()
            : collect();

        return view('livewire.auditoria.riesgo.show.gestion-planes', [
            'modo' => $this->modoCambio(),
            'bloqueados' => $bloqueados,
            'propuestas' => $propuestas,
            'marcas' => $this->marcasDe($propuestas, 'planesAccion'),
            'diffEnCurso' => $this->editando ? $this->construirDiff($riesgoVista) : [],
            'planesConTareas' => $planesConTareas,
            'resultados' => $resultados,
            ...$this->opcionesFiltrosModal(),
        ]);
    }
}
