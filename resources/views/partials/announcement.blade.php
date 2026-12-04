{{-- Announcement bar. Variabel: $announce (GetAnnouncementForDisplay, boleh null). Bar atas: taruh di @section('before_navbar'); $inline = true untuk bar di dalam isi halaman. (dulu renderAnnouncement()) --}}
@if (!empty($announce))
{!! app(\App\Support\AnnouncementRenderer::class)->render($announce, $inline ?? false) !!}
@endif
