<?php

namespace App\Http\Requests;

use App\Models\Transaction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        if ($transaction instanceof Transaction) {
            return $this->user()?->can('update', $transaction) ?? false;
        }

        return $this->user()?->can('create', Transaction::class) ?? false;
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
            'type' => ['required', Rule::in(['income', 'expense'])],
            'category_id' => ['required', 'integer', $this->ownedCategoryRule()],
            'account_id' => ['required', 'integer', $this->ownedActiveAccountRule()],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'title' => ['nullable', 'string', 'max:120'],
            'transaction_date' => ['required', 'date', 'after_or_equal:2000-01-01'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => __('transactions.validation.type_required'),
            'type.in' => __('transactions.validation.type_in'),
            'category_id.required' => __('transactions.validation.category_required'),
            'category_id.integer' => __('transactions.validation.category_invalid'),
            'category_id.exists' => __('transactions.validation.category_invalid'),
            'account_id.required' => __('transactions.validation.account_required'),
            'account_id.integer' => __('transactions.validation.account_invalid'),
            'account_id.exists' => __('transactions.validation.account_invalid'),
            'amount.required' => __('transactions.validation.amount_required'),
            'amount.numeric' => __('transactions.validation.amount_numeric'),
            'amount.gt' => __('transactions.validation.amount_gt'),
            'amount.decimal' => __('transactions.validation.amount_decimal'),
            'amount.max' => __('transactions.validation.amount_max'),
            'title.max' => __('transactions.validation.title_max'),
            'transaction_date.required' => __('transactions.validation.date_required'),
            'transaction_date.date' => __('transactions.validation.date_invalid'),
            'transaction_date.after_or_equal' => __('transactions.validation.date_min'),
            'description.max' => __('transactions.validation.description_max'),
        ];
    }

    private function ownedCategoryRule(): Exists
    {
        $transaction = $this->route('transaction');

        return Rule::exists('categories', 'id')->where(function ($query) use ($transaction): void {
            $query->where('user_id', $this->user()->id)
                ->where('type', $this->input('type'))
                ->where(function ($query) use ($transaction): void {
                    $query->where('is_active', true);

                    if ($transaction instanceof Transaction) {
                        $query->orWhere('id', $transaction->category_id);
                    }
                });
        });
    }

    private function ownedActiveAccountRule(): Exists
    {
        $transaction = $this->route('transaction');

        return Rule::exists('accounts', 'id')->where(function ($query) use ($transaction): void {
            $query->where('user_id', $this->user()->id)
                ->where(function ($query) use ($transaction): void {
                    $query->whereNull('archived_at');

                    if ($transaction instanceof Transaction) {
                        $query->orWhere('id', $transaction->account_id);
                    }
                });
        });
    }
}
