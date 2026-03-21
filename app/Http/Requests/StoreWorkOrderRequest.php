<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\SourceChannel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkOrderRequest extends FormRequest
{
    public const FIELD_PROPERTY_ID = 'property_id';

    public const FIELD_UNIT_ID = 'unit_id';

    public const FIELD_TENANT_ID = 'tenant_id';

    public const FIELD_TITLE = 'title';

    public const FIELD_DESCRIPTION = 'description';

    public const FIELD_SOURCE = 'source';

    public const FIELD_REQUIRES_ACCESS = 'requires_access';

    public const FIELD_BUDGET_CAP_CENTS = 'budget_cap_cents';

    public const FIELD_METADATA = 'metadata';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isTenant = $this->user()?->isTenant();

        return [
            self::FIELD_PROPERTY_ID => [
                $isTenant ? 'sometimes' : 'required',
                'integer',
                'exists:properties,id',
            ],
            self::FIELD_UNIT_ID => [
                $isTenant ? 'sometimes' : 'required',
                'integer',
                'exists:units,id',
            ],
            self::FIELD_TENANT_ID => [
                $isTenant ? 'sometimes' : 'required',
                'integer',
                'exists:tenants,id',
            ],
            self::FIELD_TITLE => [
                'required',
                'string',
                'max:255',
            ],
            self::FIELD_DESCRIPTION => [
                'required',
                'string',
                'max:5000',
            ],
            self::FIELD_SOURCE => [
                'sometimes',
                'string',
                Rule::enum(SourceChannel::class),
            ],
            self::FIELD_REQUIRES_ACCESS => [
                'sometimes',
                'boolean',
            ],
            self::FIELD_BUDGET_CAP_CENTS => [
                'sometimes',
                'integer',
                'min:0',
            ],
            self::FIELD_METADATA => [
                'sometimes',
                'array',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            self::FIELD_TITLE.'.required' => 'A title describing the maintenance issue is required.',
            self::FIELD_DESCRIPTION.'.required' => 'A description of the maintenance issue is required.',
            self::FIELD_DESCRIPTION.'.max' => 'The description must not exceed 5000 characters.',
        ];
    }
}
