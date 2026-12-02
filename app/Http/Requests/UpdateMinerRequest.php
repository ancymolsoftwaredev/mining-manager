<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Name / IP edits. Pool settings go through UpdatePoolRequest so that
 * endpoint keeps its own, stricter rate limit.
 */
class UpdateMinerRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('miner'));
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('miners')
                    ->where('user_id', $this->user()->id)
                    ->ignore($this->route('miner')),
            ],
            'ip_address' => ['required', 'ip'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->name)) {
            $this->merge(['name' => trim($this->name)]);
        }
    }
}
