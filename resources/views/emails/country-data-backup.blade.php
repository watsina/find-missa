<x-mail::message>
{{ __('You asked Find Missa to replace all data of :team. The data from just before that is attached to this email. Keep it until you have checked the new data.', ['team' => $teamName]) }}

{{ __('To go back, choose "Replace all data" in the team settings and select the attached file.') }}

{{ __("If this wasn't you, change your password now and tell the other administrators.") }}

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
