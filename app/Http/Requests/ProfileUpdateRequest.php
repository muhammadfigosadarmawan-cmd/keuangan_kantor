<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['string', 'max:255'],
            'email' => ['email', 'max:255', Rule::unique(User::class)->ignore($this->user()->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'currency' => ['sometimes', 'required', Rule::in(['IDR', 'USD', 'SGD', 'EUR'])],
            'date_format' => ['sometimes', 'required', Rule::in(['D_MMMM_YYYY', 'DD_MM_YYYY', 'YYYY_MM_DD', 'DD_MMM_YYYY'])],
            'usd_to_idr_rate' => ['nullable', 'numeric', 'gt:0', 'required_if:currency,USD'],
            'sgd_to_idr_rate' => ['nullable', 'numeric', 'gt:0', 'required_if:currency,SGD'],
            'eur_to_idr_rate' => ['nullable', 'numeric', 'gt:0', 'required_if:currency,EUR'],
        ];
    }
}
