<?php

namespace App\Http\Requests\Categories;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    public const ICONS = [
        'restaurant', 'local_cafe', 'directions_bus', 'two_wheeler', 'local_gas_station', 'shopping_bag',
        'shopping_cart', 'receipt_long', 'home', 'bolt', 'wifi', 'smartphone', 'movie', 'sports_esports',
        'medical_services', 'school', 'pets', 'child_care', 'favorite', 'flight', 'payments', 'savings',
        'work', 'redeem', 'trending_up', 'volunteer_activism', 'more_horiz', 'label',
    ];

    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category
            ? $this->user()->can('update', $category)
            : $this->user()->can('create', Category::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->name)) {
            $this->merge(['name' => trim($this->name)]);
        }
    }

    public function rules(): array
    {
        $category = $this->route('category');
        $type = $category?->type ?? $this->input('type');

        return [
            'name' => [
                'required', 'string', 'max:60',
                Rule::unique('categories', 'name')
                    ->where('workspace_id', $this->user()->current_workspace_id)
                    ->where('type', $type)
                    ->ignore($category?->id),
            ],
            // Tipe tidak bisa diubah setelah dibuat (agar transaksi lama tetap konsisten).
            'type' => $category ? ['prohibited'] : ['required', Rule::in(Category::TYPES)],
            'icon' => ['nullable', Rule::in(self::ICONS)],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Kategori dengan nama ini sudah ada.'];
    }
}
