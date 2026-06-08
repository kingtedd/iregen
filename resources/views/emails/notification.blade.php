<!-- Email Notification Template -->
<x-mail::message>
# {{ $title ?? 'Notification' }}

{{ $message }}

@if(!empty($data) && isset($data['report_id']))
<x-mail::button :url="route('notifications.show', $data['report_id'] ?? '#')">
View Report
</x-mail::button>
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
