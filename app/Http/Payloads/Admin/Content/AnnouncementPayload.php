<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

/** Pengaturan announcement bar yang sudah lewat AnnouncementRules::normalize(). */
final readonly class AnnouncementPayload
{
    /**
     * @param string[] $messages
     */
    public function __construct(
        public bool $enabled,
        public array $messages,
        public string $link,
        public string $animation,
        public int $speed,
    ) {}

    /** @return array{enabled: bool, messages: string[], link: string, animation: string, speed: int} */
    public function toArray(): array
    {
        return [
            'enabled'   => $this->enabled,
            'messages'  => $this->messages,
            'link'      => $this->link,
            'animation' => $this->animation,
            'speed'     => $this->speed,
        ];
    }
}
