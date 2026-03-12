<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TenantReplyRequest extends FormRequest
{
    public const FIELD_MESSAGE = 'message';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            self::FIELD_MESSAGE => [
                'required',
                'string',
                'max:5000',
            ],
        ];
    }
}
