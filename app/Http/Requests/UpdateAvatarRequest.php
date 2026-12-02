<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * First line of defence only. "mimes" looks at the file contents (finfo),
     * not the name, and "dimensions" needs the file to actually parse as an
     * image. The real guarantee comes from AvatarService re-encoding it.
     */
    public function rules(): array
    {
        $max = config('mining.avatar.max_source_dimension');

        return [
            'avatar' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:'.config('mining.avatar.max_kilobytes'),
                "dimensions:min_width=16,min_height=16,max_width={$max},max_height={$max}",
            ],
        ];
    }
}
