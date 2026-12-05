<?php

declare(strict_types=1);

namespace App\ApiState;

use ApiPlatform\Laravel\State\ValidationErrorTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class CartHandoffPayload
{
    use ValidationErrorTrait;

    /**
     * @param  array<string, list<string>>  $rules
     * @return array<array-key, mixed>
     */
    public function validate(Request $request, array $rules): array
    {
        $validator = Validator::make($request->json()->all(), $rules);

        try {
            return $validator->validate();
        } catch (ValidationException $exception) {
            throw $this->getValidationError($validator, $exception);
        }
    }
}
