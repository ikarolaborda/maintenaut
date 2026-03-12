<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompleteWorkOrderRequest extends FormRequest
{
    public const FIELD_COMPLETION_NOTES = 'completion_notes';

    public const FIELD_COST_CENTS = 'cost_cents';

    public const FIELD_TENANT_FEEDBACK = 'tenant_feedback';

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
            self::FIELD_COMPLETION_NOTES => [
                'sometimes',
                'string',
                'max:2000',
            ],
            self::FIELD_COST_CENTS => [
                'sometimes',
                'integer',
                'min:0',
            ],
            self::FIELD_TENANT_FEEDBACK => [
                'sometimes',
                'string',
                'max:2000',
            ],
        ];
    }
}
