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

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['income', 'expense'])],
            'category_id' => ['required', 'integer', $this->ownedCategoryRule()],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'transaction_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Jenis transaksi wajib dipilih.',
            'type.in' => 'Jenis transaksi harus pemasukan atau pengeluaran.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.integer' => 'Kategori tidak valid untuk jenis transaksi ini.',
            'category_id.exists' => 'Kategori tidak valid untuk jenis transaksi ini.',
            'amount.required' => 'Nominal wajib diisi.',
            'amount.numeric' => 'Nominal harus berupa angka.',
            'amount.gt' => 'Nominal harus lebih besar dari nol.',
            'amount.decimal' => 'Nominal maksimal memiliki 2 angka di belakang koma.',
            'amount.max' => 'Nominal terlalu besar.',
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'transaction_date.date' => 'Tanggal transaksi tidak valid.',
            'description.max' => 'Keterangan maksimal 1000 karakter.',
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
}
