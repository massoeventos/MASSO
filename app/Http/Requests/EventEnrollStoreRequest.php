<?php

namespace Masso\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Masso\Event;

class EventEnrollStoreRequest extends FormRequest
{
    public function response(array $errors)
    {
        $_errors = '';

        if (sizeof($errors) > 0) {
            $_errors = '<br>';
            foreach ($errors as $error) {
                $_errors .= '<li>' . $error[0] . '</li>';
            }
        }

        \Session::flash('error_alert', 'Se encontraron algunos errores al validar la solicitud.' . $_errors);
        return \Redirect::back()
            ->withInput()
            ->withErrors($errors);
    }

    public function authorize()
    {
        return true;
    }

    public function sanitize()
    {
        $input = $this->all();

        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = mb_strtolower(trim($input['email']));
        }

        if (isset($input['rut']) && is_string($input['rut']) && trim($input['rut']) !== '') {
            $input['rut'] = strtoupper(preg_replace('/[^0-9Kk]/', '', $input['rut']));
        }

        if (isset($input['passport']) && is_string($input['passport'])) {
            $input['passport'] = trim($input['passport']);
        }

        $this->replace($input);
    }

    protected function getValidatorInstance()
    {
        $this->sanitize();
        return parent::getValidatorInstance();
    }

    public function rules()
    {
        $eventId = $this->route('id');

        $rules = [
            'name' => 'required|string|max:100',
            'lastname' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'document_type' => 'nullable|in:none,rut,passport',
            'rut' => 'nullable|required_if:document_type,rut|valid_rut',
            'passport' => 'nullable|required_if:document_type,passport|string|max:50',
            'participant_category_id' => 'required|exists:participant_categories,id',
            'ticket_ids' => 'required|array|min:1',
            'ticket_ids.*' => [
                'required',
                'integer',
                Rule::exists('events_tickets', 'id')
                    ->where('event_id', $eventId)
                    ->whereNull('deleted_at'),
            ],
            'consumes_capacity' => 'nullable|boolean',
            'send_email' => 'nullable|boolean',
            'user_observation' => 'nullable|string|max:1000',
        ];

        $event = Event::find($eventId);
        if ($event && $event->inputs()->count() > 0) {
            foreach ($event->inputs as $input) {
                $key = str_replace(' ', '_', $input->name);
                if ($input->type === 'file') {
                    $rules[$key] = 'nullable|file|mimes:png,jpg,jpeg,pdf|max:5120';
                } else {
                    $rules[$key] = 'nullable|string|max:1000';
                }
            }
        }

        return $rules;
    }

    public function attributes()
    {
        return [
            'name' => 'nombre',
            'lastname' => 'apellido',
            'email' => 'correo electrónico',
            'document_type' => 'tipo de documento',
            'rut' => 'RUT',
            'passport' => 'DNI o pasaporte',
            'participant_category_id' => 'categoría de participante',
            'ticket_ids' => 'entradas / tickets',
            'ticket_ids.*' => 'ticket seleccionado',
            'user_observation' => 'observación interna',
        ];
    }

    public function messages()
    {
        return [
            'ticket_ids.required' => 'Debe seleccionar al menos un ticket para inscribir al asistente.',
            'ticket_ids.min' => 'Debe seleccionar al menos un ticket para inscribir al asistente.',
            'rut.required_if' => 'Debe ingresar el RUT chileno cuando selecciona documento tipo RUT.',
            'passport.required_if' => 'Debe ingresar el DNI o pasaporte cuando selecciona ese tipo de documento.',
        ];
    }
}
