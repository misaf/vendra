<?php

declare(strict_types=1);

namespace Misaf\VendraMultimediaApi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

final class UploadCustomerMediaRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                File::types(['jpg', 'jpeg', 'png', 'webp'])->max('5mb'),
                File::image()->dimensions(Rule::dimensions()->maxWidth(4096)->maxHeight(4096)),
            ],
        ];
    }
}
