<?php

declare(strict_types=1);

namespace App\Support;

/**
 * HTML announcement bar (dulu renderAnnouncement() + helper-nya di includes/announcement.php).
 * Di Blade: @include('partials.announcement', ['announce' => $announce]).
 */
final readonly class AnnouncementRenderer
{
    private const MILLISECONDS = 1000;

    /** HTML bar. $a berasal dari GetAnnouncementForDisplay. */
    public function render(array $a, bool $inline = false): string
    {
        $animation = $a['animation'];
        $speed = (int) $a['speed'];
        $body = $animation === 'marquee'
            ? $this->trackHtml($a['messages'], $a['link'])
            : $this->stageHtml($a['messages'], $a['link'], $animation === 'drift');

        $rotates = in_array($animation, AnnouncementRules::ROTATING, true) && count($a['messages']) > 1;

        return '<div class="announce announce--'.esc($animation).($inline ? ' announce--inline' : '').'" role="region" aria-label="Announcement"'
             .' style="--announce-speed:'.$speed.'s">'
             .$body
             .($rotates ? $this->rotatorScript($speed * self::MILLISECONDS) : '')
             ."</div>\n";
    }

    public function messageHtml(string $text, string $link): string
    {
        return $link !== ''
            ? '<a class="announce__msg" href="'.esc($link).'">'.esc($text).'</a>'
            : '<span class="announce__msg">'.esc($text).'</span>';
    }

    /** Ticker: dua grup identik bergeser selebar dirinya sendiri → putaran mulus tanpa JS. */
    public function trackHtml(array $messages, string $link): string
    {
        $group = '';
        foreach ($messages as $m) {
            $group .= $this->messageHtml($m, $link).'<span class="announce__sep" aria-hidden="true">/</span>';
        }

        return '<div class="announce__track"><div class="announce__group">'.$group.'</div>'
             .'<div class="announce__group" aria-hidden="true">'.$group.'</div></div>';
    }

    /** Satu pesan per slide; pesan pertama langsung tampil (is-intro = animasi masuk saat halaman dibuka). */
    public function stageHtml(array $messages, string $link, bool $withIntro): string
    {
        $out = '<div class="announce__stage">';
        foreach ($messages as $i => $m) {
            $state = $i === 0 ? ' is-active'.($withIntro ? ' is-intro' : '') : '';
            $out .= '<div class="announce__slide'.$state.'">'.$this->messageHtml($m, $link).'</div>';
        }

        return $out.'</div>';
    }

    /**
     * Ganti pesan tiap $intervalMs. Slide berikutnya di-reset ke posisi awal tanpa transisi,
     * lalu masuk; slide lama keluar ke arah sebaliknya. Berhenti sementara saat di-hover/fokus.
     * Reduced motion tetap berganti — CSS mematikan geraknya sehingga tinggal cross-fade.
     */
    public function rotatorScript(int $intervalMs): string
    {
        return <<<HTML
<script>
(function () {
  var bar = document.currentScript.parentNode;
  var slides = bar.querySelectorAll('.announce__slide'), cur = 0, paused = false;
  function hold(v) { return function () { paused = v; }; }
  bar.addEventListener('pointerenter', hold(true));
  bar.addEventListener('pointerleave', hold(false));
  bar.addEventListener('focusin', hold(true));
  bar.addEventListener('focusout', hold(false));
  setInterval(function () {
    if (paused || document.hidden) return;
    var prev = slides[cur], next = slides[(cur + 1) % slides.length];
    next.classList.add('no-t'); next.classList.remove('is-out'); void next.offsetWidth; next.classList.remove('no-t');
    prev.classList.remove('is-active', 'is-intro'); prev.classList.add('is-out');
    next.classList.add('is-active');
    cur = (cur + 1) % slides.length;
  }, $intervalMs);
})();
</script>
HTML;
    }
}
