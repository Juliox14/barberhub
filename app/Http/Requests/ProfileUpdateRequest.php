<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\AccountEmail;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => AccountEmail::normalize($this->input('email'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $query = User::query();
                    AccountEmail::whereMatches($query, $value);
                    $query->where($query->getModel()->getKeyName(), '!=', $this->user()->getAuthIdentifier());

                    if ($query->exists()) {
                        $fail(trans('validation.unique', ['attribute' => trans('validation.attributes.'.$attribute)]));
                    }
                },
            ],
        ];
    }
}
