<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Anı ekleme ve düzenleme aynı alanları kullanır. */
class MemoryRequest extends FormRequest
{
    public function authorize(): Response
    {
        $memory = $this->route('memory');

        return $memory ? Gate::inspect('update', $memory) : Response::allow();
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:150'],
            'note' => ['required', 'string', 'max:10000'],
            'visited_at' => ['nullable', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['note.required' => 'Bir not yaz.'];
    }
}
