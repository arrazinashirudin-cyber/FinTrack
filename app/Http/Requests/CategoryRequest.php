<?php

namespace App\Http\Requests;

use App\Models\Category;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        if ($category instanceof Category) {
            return $this->user()?->can('update', $category) ?? false;
        }

        return $this->user()?->can('create', Category::class) ?? false;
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
        $category = $this->route('category');
        $isUpdating = $category instanceof Category;
        $type = $isUpdating ? $category->type : $this->input('type');

        $rules = [
            'name' => ['required', 'string', 'max:100', $this->uniqueNameRule($type, $category)],
        ];

        if (! $isUpdating) {
            $rules['type'] = ['required', Rule::in(['income', 'expense'])];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Jenis kategori wajib dipilih.',
            'type.in' => 'Jenis kategori harus pemasukan atau pengeluaran.',
            'name.required' => 'Nama kategori wajib diisi.',
            'name.string' => 'Nama kategori harus berupa teks.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
        ];
    }

    private function uniqueNameRule(mixed $type, mixed $category): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($type, $category): void {
            if (! is_string($value) || trim($value) === '' || ! in_array($type, ['income', 'expense'], true)) {
                return;
            }

            $user = $this->user();

            if ($user === null) {
                return;
            }

            $normalized = mb_strtolower(trim($value));

            $exists = $user->categories()
                ->where('type', $type)
                ->when($category instanceof Category, fn ($query) => $query->whereKeyNot($category->id))
                ->get(['id', 'name'])
                ->contains(fn (Category $existing): bool => mb_strtolower(trim($existing->name)) === $normalized);

            if ($exists) {
                $fail('Nama kategori sudah ada untuk jenis transaksi ini.');
            }
        };
    }
}
