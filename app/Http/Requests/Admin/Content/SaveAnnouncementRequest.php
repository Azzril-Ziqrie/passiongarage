<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\AnnouncementPayload;
use App\Http\Requests\Admin\Content\Concerns\ChecksSafeLink;
use App\Support\AnnouncementRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class SaveAnnouncementRequest extends FormRequest
{
    use ChecksSafeLink;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'messages'  => ['nullable', 'string'],
            'link'      => ['nullable', 'string'],
            'animation' => ['nullable', 'string'],
            'bar'       => ['nullable', 'string'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $settings = $this->normalized();
                if (!$this->isSafeLink($settings['link'])) {
                    $validator->errors()->add('link', $this->unsafeLinkMessage());
                    return;
                }
                if ($settings['enabled'] && !$settings['messages']) {
                    $validator->errors()->add('messages', 'Add at least one message before turning the bar on.');
                }
            },
        ];
    }

    public function payload(): AnnouncementPayload
    {
        $settings = $this->normalized();

        return new AnnouncementPayload(
            enabled: $settings['enabled'],
            messages: $settings['messages'],
            link: $settings['link'],
            animation: $settings['animation'],
            speed: $settings['speed'],
        );
    }

    /** Bar yang disimpan: kunci AnnouncementRules::BARS; selain itu dianggap bar atas. */
    public function bar(): string
    {
        $bar = $this->input('bar');

        return is_string($bar) && isset(AnnouncementRules::BARS[$bar]) ? $bar : 'top';
    }

    /** @return array{enabled: bool, messages: string[], link: string, animation: string, speed: int} */
    private function normalized(): array
    {
        return AnnouncementRules::normalize($this->only(['enabled', 'messages', 'link', 'animation', 'speed']));
    }
}
