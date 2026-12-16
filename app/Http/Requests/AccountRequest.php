<?php

namespace App\Http\Requests;

use App\Models\Account;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $account = $this->route('account');

        if ($account instanceof Account) {
            return $this->user()?->can('update', $account) ?? false;
        }

        return $this->user()?->can('create', Account::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        if (is_string($name)) {
            $this->merge([
                'name' => trim($name),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', $this->uniqueNameRule()],
            'type' => ['required', Rule::in(['cash', 'bank', 'ewallet', 'other'])],
            'opening_balance' => ['required', 'numeric', 'decimal:0,2', 'between:-9999999999999.99,9999999999999.99'],
            'opening_balance_date' => ['required', 'date', 'after_or_equal:2000-01-01'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('accounts.validation.name_required'),
            'name.string' => __('accounts.validation.name_string'),
            'name.max' => __('accounts.validation.name_max'),
            'type.required' => __('accounts.validation.type_required'),
            'type.in' => __('accounts.validation.type_in'),
            'opening_balance.required' => __('accounts.validation.opening_required'),
            'opening_balance.numeric' => __('accounts.validation.opening_numeric'),
            'opening_balance.decimal' => __('accounts.validation.opening_decimal'),
            'opening_balance.between' => __('accounts.validation.opening_between'),
            'opening_balance_date.required' => __('accounts.validation.date_required'),
            'opening_balance_date.date' => __('accounts.validation.date_date'),
            'opening_balance_date.after_or_equal' => __('accounts.validation.date_min'),
        ];
    }

    private function uniqueNameRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || trim($value) === '') {
                return;
            }

            $user = $this->user();

            if ($user === null) {
                return;
            }

            $account = $this->route('account');
            $normalized = mb_strtolower(trim($value));

            $exists = $user->accounts()
                ->when($account instanceof Account, fn ($query) => $query->whereKeyNot($account->id))
                ->get(['id', 'name'])
                ->contains(fn (Account $existing): bool => mb_strtolower(trim($existing->name)) === $normalized);

            if ($exists) {
                $fail(__('accounts.validation.name_unique'));
            }
        };
    }
}
