<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CounterOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'budget'   => ['required', 'numeric', 'min:1'],
            'deadline' => ['required', 'date', 'after:today'],
            'note'     => ['nullable', 'string', 'max:1000'],
        ];
    }
}