<?php

namespace App\Http\Requests;

use App\Services\Period;
use Illuminate\Foundation\Http\FormRequest;

class LinkRequest extends FormRequest
{
    public function rules(): array
    {
        return ['name' => 'required|string|max:64', 'quota' => 'nullable|integer|min:1|max:4294967295', 'expires_at' => ['nullable', 'date_format:Y-m-d\\TH:i', 'after:'.Period::show(now(), 'Y-m-d\\TH:i')]];
    }
}
