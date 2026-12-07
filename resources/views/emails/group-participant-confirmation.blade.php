<html>
<body leftmargin="0" marginwidth="0" topmargin="0" marginheight="0" offset="0">
<div id="wrapper" dir="ltr" style="background-color:#f7f7f7;margin:0;padding:70px 0 70px 0;width:100%">
<table border="0" cellpadding="0" cellspacing="0" height="100%" width="100%">
<tr>
<td align="center" valign="top">
<table border="0" cellpadding="0" cellspacing="0" width="600" id="template_container">
<tr>
<td align="center" valign="top">
<table border="0" cellpadding="0" cellspacing="0" width="600" id="template_header">
<tr>
<td id="header_wrapper" style="background-color: #801380; padding: 16px 20px;">
<h1 style="text-align: center; color: white; margin: 0; font-size: 20px; font-family: Arial, sans-serif;">
CONFIRMACIÓN DE INSCRIPCIÓN / REGISTRATION CONFIRMATION
</h1>
</td>
</tr>
</table>
</td>
</tr>
<tr>
<td align="center" valign="top">
<table border="0" cellpadding="0" cellspacing="0" width="600" id="template_body" style="background-color: white; font-family: Arial, sans-serif; color: #333333; font-size: 14px; line-height: 1.5;">
<tr>
<td valign="top" id="body_content">
<table border="0" cellpadding="20" cellspacing="0" width="100%">
<tr>
<td valign="top">
<div id="body_content_inner">
    @php
        $principal = $details->firstWhere('parent_id', null) ?? $details->first();
        $categoryName = ($principal && $principal->participantCategory)
            ? $principal->participantCategory->name
            : \Masso\ParticipantCategory::DEFAULT_NAME;
        $ticketItems = $details->groupBy('ticket_id')->map(function ($rows) {
            $name = $rows->first()->ticket ? $rows->first()->ticket->name : 'Ticket';
            return ($rows->count() > 1 ? $rows->count() . ' × ' : '') . $name;
        })->values();
    @endphp

    <p>Estimado/a <strong>{{ $participant->name }} {{ $participant->lastname }}</strong>,</p>
    <p>Su inscripción grupal al evento <strong>{{ $payment->description }}</strong> ha sido confirmada (Registro N° <strong>#{{ $payment->id }}</strong>).</p>
    <p style="color: #555555;">Dear <strong>{{ $participant->name }} {{ $participant->lastname }}</strong>, your group registration for <strong>{{ $payment->description }}</strong> has been confirmed (Record <strong>#{{ $payment->id }}</strong>).</p>

    <table border="0" cellpadding="0" cellspacing="0" style="width: 100%; text-align: left; border-collapse: collapse; margin: 16px 0;">
        <tbody>
            <tr>
                <td style="padding: 6px 8px; background-color: #f0f0f0; color: black; width: 42%;">Evento / Event</td>
                <td style="padding: 6px 8px; border-bottom: 1px solid #eeeeee;">{{ $payment->description }}</td>
            </tr>
            @if ($payment->event)
            <tr>
                <td style="padding: 6px 8px; background-color: #f0f0f0; color: black;">Fecha / Date</td>
                <td style="padding: 6px 8px; border-bottom: 1px solid #eeeeee;">{{ $payment->event->getDateString() }}</td>
            </tr>
            @if (!empty($payment->event->location))
            <tr>
                <td style="padding: 6px 8px; background-color: #f0f0f0; color: black;">Lugar / Location</td>
                <td style="padding: 6px 8px; border-bottom: 1px solid #eeeeee;">{{ $payment->event->location }}</td>
            </tr>
            @endif
            @endif
            <tr>
                <td style="padding: 6px 8px; background-color: #f0f0f0; color: black;">Categoría / Category</td>
                <td style="padding: 6px 8px; border-bottom: 1px solid #eeeeee;"><strong>{{ $categoryName }}</strong></td>
            </tr>
            <tr>
                <td style="padding: 6px 8px; background-color: #f0f0f0; color: black;">Correo / Email</td>
                <td style="padding: 6px 8px; border-bottom: 1px solid #eeeeee;">{{ $participant->email }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 8px; background-color: #f0f0f0; color: black; vertical-align: top;">Entradas / Tickets</td>
                <td style="padding: 6px 8px; border-bottom: 1px solid #eeeeee;">
                    @if ($ticketItems->isNotEmpty())
                        <ul style="margin: 0; padding-left: 18px;">
                            @foreach ($ticketItems as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    @else
                        -
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <div style="background-color: #f8f5fa; border: 1px solid #e6d7ee; border-radius: 6px; padding: 14px 16px; margin-top: 18px;">
        <p style="margin: 0 0 8px 0;"><strong>Accede a tu cuenta / Access your account</strong></p>
        <p style="margin: 0 0 10px 0; font-size: 13px;">
            Puedes revisar tu inscripción y actualizar tus datos personales ingresando a <strong>Mi Cuenta</strong> con tu correo <strong>{{ $participant->email }}</strong> (te enviaremos un código temporal de 6 dígitos, sin necesidad de contraseña).
        </p>
        <p style="margin: 0 0 12px 0; font-size: 12px; color: #555555;">
            You can review your registration and update your profile in <strong>My Account</strong> using your email (we will send a 6-digit login code, no password required).
        </p>
        <p style="margin: 0; text-align: center;">
            <a href="{{ route('customer.login') }}" style="display: inline-block; background-color: #801380; color: #ffffff; text-decoration: none; padding: 10px 22px; border-radius: 4px; font-weight: bold;">
                Ir a Mi Cuenta / Go to My Account
            </a>
        </p>
    </div>
</div>
</td>
</tr>
<tr>
<td>
<center>
<img src="https://www.massoeventos.cl/images/logo.jpg" height="100" alt="Massó Eventos" />
</center>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>
</table>
</div>
</body>
</html>
