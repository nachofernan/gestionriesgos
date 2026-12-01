@extends('layouts.auditoria')
@section('title', 'Nuevo Control')

@section('content')
<div class="space-y-6">

    <div class="flex items-center gap-3">
        <a href="{{ route('auditoria.controles.index') }}" class="text-gray-400 hover:text-gray-600 transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M9.707 14.707a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 1.414L7.414 9H15a1 1 0 110 2H7.414l2.293 2.293a1 1 0 010 1.414z" clip-rule="evenodd" />
            </svg>
        </a>
        <h1 class="text-2xl font-extrabold text-gray-900">Nuevo Control</h1>
    </div>

    <div class="grid grid-cols-2 gap-6 items-start">
    <form action="{{ route('auditoria.controles.store') }}" method="POST" class="flex-1 min-w-0">
        @csrf
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Nombre *</label>
                <input type="text" name="nombre" value="{{ old('nombre') }}"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('nombre') border-red-300 @enderror"
                    placeholder="Ej: Control de acceso por roles..." />
                @error('nombre') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Descripción</label>
                <textarea name="descripcion" rows="3"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    placeholder="Descripción del control y cómo mitiga el riesgo...">{{ old('descripcion') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">¿Qué mitiga? *</label>
                <select name="eje"
                    class="w-full border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('eje') border-red-300 @enderror">
                    <option value="">Elegí…</option>
                    @foreach(\App\Models\Auditoria\Control::EJES as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected(old('eje') === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-400 mt-1.5">Un control de un solo eje no mitiga más que lo que tiene el riesgo en ese eje.</p>
                @error('eje') <p class="text-xs text-red-500 mt-1.5 font-medium">{{ $message }}</p> @enderror
            </div>

            <p class="text-xs text-gray-500">El valor del control sale de su cuestionario, que se contesta desde la ficha una vez creado.</p>

            @include('auditoria.partials.select-area-responsable', [
                'areaSeleccionada' => old('area_id', auth()->user()->area_id),
                'responsableSeleccionado' => old('user_id', auth()->id()),
            ])

            @include('auditoria.partials.interno-toggle', ['valor' => false])

            <div class="flex justify-end gap-3 pt-2 border-t border-gray-100">
                <a href="{{ route('auditoria.controles.index') }}"
                   class="px-5 py-2.5 text-sm font-medium text-gray-500 hover:text-gray-700 transition-colors">
                    Cancelar
                </a>
                <button type="submit"
                    class="px-6 py-2.5 bg-indigo-600 text-white text-sm font-bold rounded-xl hover:bg-indigo-700 shadow-sm transition-colors">
                    Crear Control
                </button>
            </div>

        </div>
    </form>

    <div class="shrink-0">
        @include('auditoria.partials.referencia-valoracion-control')
    </div>
    </div>

</div>
@endsection
