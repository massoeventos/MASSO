<?php

namespace Masso\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Masso\Log;
use Masso\ParticipantCategory;

class ParticipantCategoryController extends AdminController
{
    public function index()
    {
        $title = 'Categorías de Participantes';
        $categories = ParticipantCategory::ordered()->withCount('enrolls')->get();

        return view('admin.general.participant_categories.index', compact('title', 'categories'));
    }

    public function create()
    {
        $title = 'Crear Categoría de Participante';
        $nextPosition = ((int) ParticipantCategory::max('position')) + 10;

        return view('admin.general.participant_categories.create', compact('title', 'nextPosition'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'description' => 'nullable|string|max:255',
            'position' => 'nullable|integer|min:0|max:9999',
        ], [], [
            'name' => 'nombre',
            'description' => 'descripción',
            'position' => 'orden',
        ]);

        $category = ParticipantCategory::create([
            'name' => trim($data['name']),
            'slug' => $this->uniqueSlug($data['name']),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'consumes_capacity_default' => $request->boolean('consumes_capacity_default'),
            'is_active' => $request->boolean('is_active', true),
            'is_system' => false,
            'position' => (int) ($data['position'] ?? 0),
        ]);

        Log::create([
            'area' => 'Eventos',
            'module' => 'Categorías Participantes',
            'action' => 'Creó categoría ' . $category->name,
            'user_id' => \Auth::user()->id,
        ]);

        \Session::flash('success_alert', 'Categoría «' . $category->name . '» creada exitosamente.');
        return \Redirect::route('participant-categories.index');
    }

    public function edit($id)
    {
        $category = ParticipantCategory::findOrFail($id);
        $title = 'Editar Categoría: ' . $category->name;

        return view('admin.general.participant_categories.edit', compact('title', 'category'));
    }

    public function update(Request $request, $id)
    {
        $category = ParticipantCategory::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:80',
            'description' => 'nullable|string|max:255',
            'position' => 'nullable|integer|min:0|max:9999',
        ], [], [
            'name' => 'nombre',
            'description' => 'descripción',
            'position' => 'orden',
        ]);

        $category->name = trim($data['name']);
        $category->description = isset($data['description']) ? trim((string) $data['description']) : null;
        $category->consumes_capacity_default = $request->boolean('consumes_capacity_default');
        $category->is_active = $category->is_system ? true : $request->boolean('is_active');
        $category->position = (int) ($data['position'] ?? $category->position);
        $category->save();

        Log::create([
            'area' => 'Eventos',
            'module' => 'Categorías Participantes',
            'action' => 'Actualizó categoría ' . $category->name,
            'user_id' => \Auth::user()->id,
        ]);

        \Session::flash('success_alert', 'Categoría «' . $category->name . '» actualizada exitosamente.');
        return \Redirect::route('participant-categories.index');
    }

    public function destroy($id)
    {
        $category = ParticipantCategory::findOrFail($id);

        if ($category->is_system) {
            \Session::flash('error_alert', 'La categoría del sistema «' . $category->name . '» no se puede eliminar.');
            return \Redirect::route('participant-categories.index');
        }

        Log::create([
            'area' => 'Eventos',
            'module' => 'Categorías Participantes',
            'action' => 'Eliminó categoría ' . $category->name,
            'user_id' => \Auth::user()->id,
        ]);

        $category->delete();

        \Session::flash('success_alert', 'Categoría eliminada exitosamente.');
        return \Redirect::route('participant-categories.index');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'categoria';
        $slug = $base;
        $suffix = 2;

        while (ParticipantCategory::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }
}
