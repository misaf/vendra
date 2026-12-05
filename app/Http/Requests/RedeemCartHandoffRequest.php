<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RedeemCartHandoffRequest extends FormRequest
{
    /** @return array<array-key, mixed> */
    public function validationData(): array
    {
        return $this->json()->all();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'regex:/\A[0-9a-f]{64}\z/'],
        ];
    }
}
