<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\VendorAssignmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VendorUpdateRequest extends FormRequest
{
    public const FIELD_VENDOR_ID = 'vendor_id';

    public const FIELD_STATUS = 'status';

    public const FIELD_SCHEDULED_FOR = 'scheduled_for';

    public const FIELD_NOTES = 'notes';

    public const FIELD_COST_CENTS = 'cost_cents';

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
            self::FIELD_VENDOR_ID => [
                'required',
                'integer',
                'exists:vendors,id',
            ],
            self::FIELD_STATUS => [
                'required',
                'string',
                Rule::in([
                    VendorAssignmentStatus::Accepted->value,
                    VendorAssignmentStatus::Declined->value,
                    VendorAssignmentStatus::Scheduled->value,
                    VendorAssignmentStatus::InProgress->value,
                    VendorAssignmentStatus::Completed->value,
                    VendorAssignmentStatus::NoShow->value,
                ]),
            ],
            self::FIELD_SCHEDULED_FOR => [
                'sometimes',
                'date',
                'after:now',
            ],
            self::FIELD_NOTES => [
                'sometimes',
                'string',
                'max:2000',
            ],
            self::FIELD_COST_CENTS => [
                'sometimes',
                'integer',
                'min:0',
            ],
        ];
    }
}
