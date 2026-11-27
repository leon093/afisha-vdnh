<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EventIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'categories' => ['sometimes', 'array', 'max:20'],
            'categories.*' => ['string', 'distinct'],
            'date_from' => ['sometimes', 'date_format:Y-m-d'],
            'date_to' => [
                'sometimes',
                'date_format:Y-m-d',
                Rule::when($this->filled('date_from'), ['after_or_equal:date_from']),
            ],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $slugs = $this->input('categories', []);

            if (! is_array($slugs) || $slugs === []) {
                return;
            }

            $existing = Category::query()
                ->whereIn('slug', $slugs)
                ->pluck('slug')
                ->all();

            foreach ($slugs as $index => $slug) {
                if (! in_array($slug, $existing, true)) {
                    $validator->errors()->add("categories.$index", "Категория «{$slug}» не найдена.");
                }
            }
        });
    }

    /**
     * The number of events to return per page.
     */
    public function perPage(): int
    {
        return (int) $this->validated('per_page', 15);
    }
}
