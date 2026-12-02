<?php

namespace App\Http\Requests;

use App\Rules\StratumUrl;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdatePoolRequest extends FormRequest
{
    /**
     * Runs before validation, so another user's miner gets a 404 without
     * even revealing whether the submitted data was valid.
     */
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('miner'));
    }

    public function rules(): array
    {
        return [
            'pool_url' => ['required', 'string', 'max:255', new StratumUrl],
            'worker_name' => PoolRules::workerName(),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->pool_url)) {
            $this->merge(['pool_url' => trim($this->pool_url)]);
        }
    }
}
