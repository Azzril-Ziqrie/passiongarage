<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\CampaignBatchPayload;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Validator;

/** Satu batch kampanye email (fetch() dari /admin/campaign-email). Error dibalas JSON {error} seperti versi lama. */
final class SendCampaignBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'subject' => ['nullable', 'string'],
            'message' => ['nullable', 'string'],
            'offset'  => ['nullable'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->text('subject') === '' || $this->text('message') === '') {
                    $validator->errors()->add('subject', 'Subject and message are required.');
                }
            },
        ];
    }

    public function payload(): CampaignBatchPayload
    {
        return new CampaignBatchPayload(
            subject: $this->text('subject'),
            message: $this->text('message'),
            offset: max(0, (int) $this->input('offset', 0)),
        );
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(response()->json(['error' => $validator->errors()->first()]));
    }

    private function text(string $key): string
    {
        return trim((string) $this->input($key, ''));
    }
}
