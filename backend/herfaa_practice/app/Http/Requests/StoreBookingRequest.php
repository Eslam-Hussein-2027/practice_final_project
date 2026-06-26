<?php

namespace App\Http\Requests;

use App\Models\ProviderProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'provider_profile_id' => ['required', 'exists:provider_profiles,id'],
            'service_description' => ['required', 'string', 'max:1000'],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $provider = ProviderProfile::find($this->input('provider_profile_id'));
            if ($provider && $provider->status->value !== 'approved') {
                $validator->errors()->add('provider_profile_id', 'This provider is not available for booking.');
            }
        });
    }
}
