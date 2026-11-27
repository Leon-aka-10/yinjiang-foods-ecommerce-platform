<x-mail::message>
# {{ __('Your quotation :number', ['number' => $quotation->label()]) }}

{{ __('Hello :name,', ['name' => $quotation->rfq->contact_name]) }}

{{ __('Quotation :number is attached to this email as a PDF.', ['number' => $quotation->label()]) }}
{{ __('It is valid until :date.', ['date' => $quotation->valid_until->isoFormat('LL')]) }}

<x-mail::button :url="$url">
{{ __('View and respond online') }}
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
