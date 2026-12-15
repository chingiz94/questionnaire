<?php

namespace App\Services;

use App\Models\Link;
use App\Models\Poll;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class LinkService
{
    public function create(Poll $poll, array $data): Link
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                return $poll->links()->create(['code' => $this->code(), 'name' => $data['name'], 'quota' => $data['quota'] ?? null, 'expires_at' => Period::utc($data['expires_at'] ?? null)]);
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }
        throw ValidationException::withMessages(['name' => 'Не удалось получить уникальный код. Повторите попытку.']);
    }

    protected function code(): string
    {
        return sprintf('%010d', random_int(0, 9999999999));
    }
}
