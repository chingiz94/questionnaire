<?php

namespace Tests\Feature;

use App\Models\Link;
use App\Models\Poll;
use App\Models\User;
use App\Services\PollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class PollCase extends TestCase
{
    use RefreshDatabase;

    protected Poll $poll;

    protected Link $link;

    protected string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->poll = Poll::with('questions.options')->firstOrFail();
        $this->link = $this->poll->links()->firstOrFail();
        $this->url = '/'.$this->link->code;
    }

    protected function staff(string $role = 'admin'): void
    {
        $this->actingAs(User::whereRole($role)->firstOrFail());
    }

    protected function data(): array
    {
        return $this->poll->only('category_id', 'title', 'description') + ['questions' => app(PollService::class)->form($this->poll)];
    }

    protected function form(): array
    {
        $page = $this->get($this->url)->assertOk()->assertSee('Завершить опрос');
        $this->withCookie('poll_browser', $page->getCookie('poll_browser')->getValue());
        $this->withCookie('opened_'.$this->link->id, '1');
        $answers = [];
        foreach ($this->poll->questions as $q) {
            $answers[$q->id] = match ($q->type) {
                'single' => $q->options->first()->id,
                'multiple' => $q->options->take($q->min_choices)->modelKeys(),
                'scale' => 3,'text' => '<b>Ответ</b>'
            };
        }

        return ['nonce' => $page->viewData('nonce'), 'answers' => $answers];
    }
}
