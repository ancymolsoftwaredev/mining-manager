<?php

namespace App\Http\Requests;

use App\Rules\StratumUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMinerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('miners')->where('user_id', $this->user()->id),
            ],
            'ip_address' => ['required', 'ip'],
            'pool_url' => ['required', 'string', 'max:255', new StratumUrl],
            'worker_name' => PoolRules::workerName(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'pool_url' => is_string($this->pool_url) ? trim($this->pool_url) : $this->pool_url,
        ]);
    }
}
