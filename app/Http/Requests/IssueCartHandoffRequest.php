<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class IssueCartHandoffRequest extends FormRequest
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
            'currencyCode' => ['nullable', 'string', 'regex:/\A[A-Za-z]{3}\z/'],
            'lines' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'lines.*' => ['required', 'array:productId,quantity'],
            'lines.*.productId' => ['required', 'integer', 'min:1', 'distinct'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}
