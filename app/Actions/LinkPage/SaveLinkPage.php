<?php

declare(strict_types=1);

namespace App\Actions\LinkPage;

use App\Actions\Media\StoreUploadedImage;
use App\Services\SettingsService;
use App\Support\LinkPageRules;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final readonly class SaveLinkPage
{
    private const DIRECTORY = 'uploads/links/';

    public function __construct(
        private SettingsService $settings,
        private GetLinkPage $getLinkPage,
        private StoreUploadedImage $storeImage,
    ) {}

    /** @param array<string, mixed> $data hasil SaveLinkPageRequest::payload() */
    public function handle(array $data, ?UploadedFile $upload): void
    {
        $old = $this->getLinkPage->handle()['image'];
        $new = $this->storeImage->handle($upload, public_path(self::DIRECTORY), self::DIRECTORY, 'links_', 1600);
        $data['image'] = $new ?? $old;

        if ($data['background'] === 'image' && $data['image'] === '') {
            throw new RuntimeException('Choose a photo for the background first.');
        }

        $this->settings->saveAdminValue(LinkPageRules::KEY, (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        if ($new !== null && $old !== '' && str_starts_with($old, self::DIRECTORY) && is_file(public_path($old))) {
            @unlink(public_path($old));
        }
    }
}
