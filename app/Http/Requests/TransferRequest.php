<?php

namespace App\Http\Requests;

use App\Models\Transfer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class TransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        $transfer = $this->route('transfer');

        if ($transfer instanceof Transfer) {
            return $this->user()?->can('update', $transfer) ?? false;
        }

        return $this->user()?->can('create', Transfer::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $title = $this->input('title');

        if (is_string($title)) {
            $this->merge([
                'title' => trim($title),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from_account_id' => ['required', 'integer', 'different:to_account_id', $this->ownedAccountRule('from_account_id')],
            'to_account_id' => ['required', 'integer', $this->ownedAccountRule('to_account_id')],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'transfer_date' => ['required', 'date', 'after_or_equal:2000-01-01'],
            'confirm_negative' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from_account_id.required' => __('transfers.validation.from_required'),
            'from_account_id.integer' => __('transfers.validation.account_invalid'),
            'from_account_id.different' => __('transfers.validation.same_account'),
            'from_account_id.exists' => __('transfers.validation.account_invalid'),
            'to_account_id.required' => __('transfers.validation.to_required'),
            'to_account_id.integer' => __('transfers.validation.account_invalid'),
            'to_account_id.exists' => __('transfers.validation.account_invalid'),
            'amount.required' => __('transfers.validation.amount_required'),
            'amount.numeric' => __('transfers.validation.amount_numeric'),
            'amount.gt' => __('transfers.validation.amount_gt'),
            'amount.decimal' => __('transfers.validation.amount_decimal'),
            'amount.max' => __('transfers.validation.amount_max'),
            'title.required' => __('transfers.validation.title_required'),
            'title.max' => __('transfers.validation.title_max'),
            'description.max' => __('transfers.validation.description_max'),
            'transfer_date.required' => __('transfers.validation.date_required'),
            'transfer_date.date' => __('transfers.validation.date_invalid'),
            'transfer_date.after_or_equal' => __('transfers.validation.date_min'),
        ];
    }

    private function ownedAccountRule(string $field): Exists
    {
        $transfer = $this->route('transfer');

        return Rule::exists('accounts', 'id')->where(function ($query) use ($transfer, $field): void {
            $query->where('user_id', $this->user()->id)
                ->where(function ($query) use ($transfer, $field): void {
                    $query->whereNull('archived_at');

                    if ($transfer instanceof Transfer) {
                        $query->orWhere('id', $transfer->{$field});
                    }
                });
        });
    }
}
