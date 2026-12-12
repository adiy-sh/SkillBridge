<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecommendationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isFreelancer();
    }

    public function rules(): array
    {
        return [
            'min_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
