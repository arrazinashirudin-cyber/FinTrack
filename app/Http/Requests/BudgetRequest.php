<?php

namespace App\Http\Requests;

use App\Models\Budget;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        $budget = $this->route('budget');

        if ($budget instanceof Budget) {
            return $this->user()?->can('update', $budget) ?? false;
        }

        return $this->user()?->can('create', Budget::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $budget = $this->route('budget');
        $userId = $user instanceof User ? $user->id : 0;
        $budgetId = $budget instanceof Budget ? $budget->id : null;

        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(function ($query) use ($userId, $budget): void {
                    $query->where('user_id', $userId)->where('type', 'expense')->where(function ($query) use ($budget): void {
                        $query->where('is_active', true);

                        if ($budget instanceof Budget) {
                            $query->orWhere('id', $budget->category_id);
                        }
                    });
                }),
            ],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => __('budgets.validation.category_required'),
            'category_id.integer' => __('budgets.validation.category_invalid'),
            'category_id.exists' => __('budgets.validation.category_invalid'),
            'year.required' => __('budgets.validation.year_required'),
            'year.integer' => __('budgets.validation.year_invalid'),
            'year.between' => __('budgets.validation.year_invalid'),
            'month.required' => __('budgets.validation.month_required'),
            'month.integer' => __('budgets.validation.month_invalid'),
            'month.between' => __('budgets.validation.month_invalid'),
            'amount.required' => __('budgets.validation.amount_required'),
            'amount.numeric' => __('budgets.validation.amount_numeric'),
            'amount.gt' => __('budgets.validation.amount_gt'),
            'amount.decimal' => __('budgets.validation.amount_decimal'),
            'amount.max' => __('budgets.validation.amount_max'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $user = $this->user();
            $budget = $this->route('budget');

            if (! $user instanceof User) {
                return;
            }

            $exists = Budget::query()
                ->where('user_id', $user->id)
                ->where('category_id', $this->integer('category_id'))
                ->where('year', $this->integer('year'))
                ->where('month', $this->integer('month'))
                ->when($budget instanceof Budget, fn ($query) => $query->whereKeyNot($budget->id))
                ->exists();

            if ($exists) {
                $validator->errors()->add('category_id', __('budgets.validation.duplicate'));
            }
        });
    }
}
