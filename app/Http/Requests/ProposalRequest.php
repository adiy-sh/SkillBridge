<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role and ownership are checked in the controller and service
    }

    public function rules(): array
    {
        return [
            'bid_amount' => ['required', 'numeric', 'min:1'],
            'deadline'   => ['required', 'date', 'after:today'],
            'cover_note' => ['required', 'string', 'min:20', 'max:2000'],
        ];
    }
}