<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Poll;
use App\Models\User;
use App\Services\LinkService;
use App\Services\Period;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DatabaseSeeder extends Seeder
{
    public function run(LinkService $links): void
    {
        DB::transaction(function () use ($links) {
            foreach (['admin' => 'toor', 'analyst' => 'an@lyst-2026'] as $role => $password) {
                User::create(['login' => $role, 'role' => $role, 'password' => $password]);
            }
            foreach (File::json(base_path('media/categories.json')) as $data) {
                Category::create($data);
            }
            foreach (File::json(base_path('media/polls.json')) as $data) {
                $poll = new Poll(['category_id' => Category::whereTitle($data['category'])->firstOrFail()->id, 'title' => $data['title'], 'description' => $data['description'], 'starts_at' => Period::utc($data['starts_at']), 'ends_at' => Period::utc($data['ends_at'])]);
                $poll->status = $data['status'];
                $poll->save();
                foreach ($data['questions'] as $i => $item) {
                    $options = $item['options'] ?? [];
                    unset($item['options']);
                    $q = $poll->questions()->create($item + ['position' => $i + 1]);
                    foreach ($options as $j => $text) {
                        $q->options()->create(['position' => $j + 1, 'text' => $text]);
                    }
                }
                if ($poll->status === 'published') {
                    $links->create($poll, ['name' => 'Основная ссылка']);
                }
            }
        });
    }
}
