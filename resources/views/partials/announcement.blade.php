{{-- Announcement bar. Variabel: $announce (GetAnnouncementForDisplay, boleh null). Taruh di @section('before_navbar'). (dulu renderAnnouncement()) --}}
@if (!empty($announce))
{!! app(\App\Support\AnnouncementRenderer::class)->render($announce) !!}
@endif
