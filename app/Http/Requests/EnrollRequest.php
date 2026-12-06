<?php

namespace Masso\Http\Requests;
use Masso\Cities;
use Masso\User;
use Illuminate\Support\Facades\Input;
use Illuminate\Foundation\Http\FormRequest;
use Masso\Country;

class EnrollRequest extends FormRequest
{


    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }


    public function sanitize(){
        $input = $this->all();

        $this->replace($input);
    }

    protected function getValidatorInstance() {
        $this->sanitize();
        return parent::getValidatorInstance();
    }


    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {        
        $uri = explode('/', $_SERVER['REQUEST_URI']);
        $event = \Masso\Event::where('slug', $uri[1])->first();

        // Limpiar el RUT que recibirá el controller
        if ($this->has('rut')) {
            $cleanRut = strtoupper(preg_replace('/[^0-9Kk]/', '', $this->input('rut')));
            $this->merge(['rut' => $cleanRut]);
        }

        if ($this->has('invoice_data.rut')) {
            $data = $this->input('invoice_data');
            $data['rut'] = strtoupper(preg_replace('/[^0-9Kk]/', '', $data['rut']));
            $this->merge(['invoice_data' => $data]);
        }

        $rules = [
            'name'  => 'required',
            'lastname'  => 'required',
            'email'     => 'required|email',
            'gender'    => 'required|in:female,male,non_binary,other',
            'payment'  => 'required|in:webpay,transfer,free',
            'nationality_country_id' => 'required|exists:countries,id',

            'billing_method' => 'required|in:receipt,invoice',
            'invoice_data' => 'bail|sometimes|nullable|required_if:billing_method,invoice|array',
            'invoice_data.business_name' => 'bail|sometimes|nullable|required_if:billing_method,invoice|string|max:100',
            'invoice_data.rut' => 'bail|sometimes|nullable|required_if:billing_method,invoice|valid_rut',
            'invoice_data.business_activity' => 'bail|sometimes|nullable|required_if:billing_method,invoice|string|max:100',
            'invoice_data.address' => 'bail|sometimes|nullable|required_if:billing_method,invoice|string|max:200',
            'invoice_data.city' => 'bail|sometimes|nullable|required_if:billing_method,invoice|string|max:100',
            'invoice_data.phone' => 'bail|sometimes|nullable|required_if:billing_method,invoice|string|max:20',
            'invoice_data.note' => 'nullable|string|max:400',

            'accept_terms_privacy' => 'required|accepted',
            'accept_marketing_masso' => 'nullable|boolean',
            'accept_sponsor_sharing' => 'nullable|boolean',
        ];

        $chile = Country::where('name', Country::$CHILE_NAME)->firstOrFail();

        if( empty($event) ){
        	$rules['event'] = 'required';
        }
        else{
            // Validar rut o passport según nacionalidad
            if ($this->input('nationality_country_id') == $chile->id) { // es chile
                $rules['rut'] = 'required|valid_rut';       
            } else {
                $rules['passport'] = 'required';              
            }

            if ($event->show_location_fields) {
                $rules['country_id'] = 'required|exists:countries,id';

                if ($this->input('country_id') == $chile->id) { // es chile
                    $rules['city_id'] = 'required|exists:cities,id';
                } else {
                    $rules['custom_city'] = 'required|string|max:100';
                }
            }

            // Compra por entradas: los tickets y cantidades se derivan de
            // entries[n][ticket] / entries[n][items][id], así lo que sigue
            // (documentos, cupón, duplicados) ve el carrito completo.
            if (is_array($this->input('entries'))) {
                $cart = \Masso\EventTicket::cartFromEntries(\Masso\EventTicket::entriesFromInput($this->input('entries')));
                $this->merge(['ticket' => array_keys($cart), 'ticket_quantity' => $cart]);
                $rules['entries'] = 'array|max:100';
                $rules['entries.*.ticket'] = 'required|integer';
                $rules['entries.*.items'] = 'nullable|array';
                $rules['entries.*.items.*'] = 'integer|min:1|max:100';
            }

        	$tickets = implode(',', $event->tickets()->pluck('id')->toArray());
        	$rules['ticket'] = 'required|array|min:1';
        	$rules['ticket.*'] = 'required|in:'.$tickets;
            // cantidad por ticket (ticket_quantity[id]); sin cantidad = 1
            $rules['ticket_quantity'] = 'nullable|array';
            $rules['ticket_quantity.*'] = 'integer|min:1|max:100';

            // Ticket-specific required documents
            $selectedTickets = $this->input('ticket', []);
            if (!is_array($selectedTickets)) {
                $selectedTickets = [$selectedTickets];
            }

            foreach ($selectedTickets as $ticketId) {
                try {
                    $ticket = \Masso\EventTicket::find($ticketId);
                    if (!empty($ticket) && !empty($ticket->requires_document)) {
                        $rules['ticket_document.' . $ticketId] = 'required|file|mimes:pdf,jpg,jpeg,png|max:5120';
                    }
                } catch (\Exception $e) {
                    // Ignore
                }
            }

            // If provided, validate any uploaded docs even if not required
            $rules['ticket_document.*'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120';

        	if( $event->inputs()->count() > 0 ):

        		foreach( $event->inputs as $input ):

        			if( $input->type == 'file' ):
        				$rules[str_replace([' '], ['_'], $input->name)] = 'file';
        				if( $input->required ):
							$rules[str_replace([' '], ['_'], $input->name)] .= '|required';
						endif;
        			else:
        				if( $input->required ):
							$rules[str_replace([' '], ['_'], $input->name)] = 'required';
						endif;
        			endif;

        		endforeach;

        	endif;
        }

        // dump request data
        // dd($rules, $this->all());
        return $rules;
    }

    /**
     * Nombres legibles de los campos en los mensajes de error (si no,
     * Laravel muestra "nationality country id", "invoice data.address"...).
     */
    public function attributes()
    {
        $attributes = [
            'email' => 'correo electrónico',
            'gender' => 'género',
            'nationality_country_id' => 'nacionalidad',
            'passport' => 'DNI / pasaporte',
            'country_id' => 'país de residencia',
            'city_id' => 'ciudad',
            'custom_city' => 'ciudad',
            'billing_method' => 'método de facturación',
            'payment' => 'medio de pago',
            'ticket' => 'tickets',
            'invoice_data.business_name' => 'razón social',
            'invoice_data.rut' => 'RUT de la empresa',
            'invoice_data.business_activity' => 'giro',
            'invoice_data.address' => 'dirección',
            'invoice_data.city' => 'ciudad de facturación',
            'invoice_data.phone' => 'teléfono',
            'invoice_data.note' => 'observación',
            'ticket_document.*' => 'documento del ticket',
            'ticket_quantity.*' => 'cantidad',
            'accept_terms_privacy' => 'términos, condiciones y política de privacidad',
            'accept_marketing_masso' => 'comunicaciones de Masso Eventos',
            'accept_sponsor_sharing' => 'cesión de datos a auspiciadores',
        ];

        $uri = explode('/', $_SERVER['REQUEST_URI']);
        $event = \Masso\Event::where('slug', $uri[1] ?? '')->first();
        if ($event) {
            foreach ($event->inputs as $input) {
                $attributes[str_replace(' ', '_', $input->name)] = mb_strtolower($input->name);
            }
        }

        return $attributes;
    }

    public function messages()
    {
        $eng = $this->input('checkout_lang') === 'eng';
        $consentMessage = $eng
            ? 'You must accept the Terms and Conditions and Privacy Policy to continue.'
            : 'Debes aceptar los Términos y Condiciones y la Política de Privacidad para continuar.';

        return [
            'invoice_data.*.required_if' => 'El campo :attribute es obligatorio para emitir factura.',
            'accept_terms_privacy.required' => $consentMessage,
            'accept_terms_privacy.accepted' => $consentMessage,
        ];
    }

}
