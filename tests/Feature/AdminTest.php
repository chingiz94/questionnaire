<?php

namespace Tests\Feature;

use App\Models\Link;
use App\Services\Period;
use App\Services\PollService;
use Illuminate\Database\UniqueConstraintViolationException;

class AdminTest extends PollCase
{
    public function test_guest_redirect(): void
    {
        foreach (['/admin', '/admin/polls', '/admin/audit', '/admin/tokens'] as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }
    }

    public function test_analyst_cannot_write(): void
    {
        $this->staff('analyst');
        foreach (['categories', 'polls', 'tokens', 'polls/'.$this->poll->id.'/links'] as $path) {
            $this->post('/admin/'.$path)->assertForbidden();
        }
        $this->delete('/admin/polls/'.$this->poll->id)->assertForbidden();
        $this->assertFalse($this->poll->fresh()->trashed());
    }

    public function test_pages_render(): void
    {
        $this->staff();
        $id = $this->poll->id;
        foreach (['polls', 'archive', 'categories', 'audit', 'tokens', 'polls/create', "polls/$id", "polls/$id/edit", "polls/$id/links", "polls/$id/stats", "polls/$id/responses"] as $page) {
            $this->get('/admin/'.$page)->assertOk()->assertSee('Admin Polls');
        }
    }

    public function test_login_lock(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['login' => 'admin', 'password' => 'wrong'])->assertSessionHasErrors('login');
        }
        $valid = ['login' => 'admin', 'password' => 'toor'];
        $this->post('/admin/login', $valid)->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/admin/login', $valid)->assertRedirect('/admin/polls');
        $this->assertAuthenticated();
        $this->post('/admin/logout');
        $this->assertGuest();
    }

    public function test_category_restricts_archived_poll(): void
    {
        $this->staff();
        $this->poll->delete();
        $this->delete('/admin/categories/'.$this->poll->category_id)->assertSessionHasErrors('title');
        $this->assertDatabaseHas('categories', ['id' => $this->poll->category_id]);
    }

    public function test_category_normalization(): void
    {
        $this->staff();
        $this->post('/admin/categories', ['title' => '  ОБРАЗОВАНИЕ  '])->assertSessionHasErrors('title');
        $this->assertDatabaseCount('categories', 7);
    }

    public function test_create_and_audit(): void
    {
        $this->staff();
        $payload = $this->data();
        $payload['title'] = 'Пробный опрос';
        $this->post('/admin/polls', $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('polls', ['title' => $payload['title'], 'status' => 'draft']);
        $this->assertDatabaseHas('audits', ['entity' => 'Poll', 'action' => 'create']);
    }

    public function test_create_rollback(): void
    {
        $data = $this->data();
        $data['questions'][1]['options'][1]['text'] = $data['questions'][1]['options'][0]['text'];
        try {
            app(PollService::class)->save($data);
            $this->fail('Expected duplicate');
        } catch (UniqueConstraintViolationException) {
        }
        $this->assertDatabaseCount('polls', 7);
    }

    public function test_no_extra_question_in_published(): void
    {
        $this->staff();
        $data = $this->data();
        $data['questions'][] = ['type' => 'text', 'text' => 'Дополнительный'];
        $this->put('/admin/polls/'.$this->poll->id, $data)->assertSessionHasErrors('questions');
        $this->assertCount(5, $this->poll->fresh()->questions);
    }

    public function test_copy_is_independent(): void
    {
        $service = app(PollService::class);
        $service->copy($this->poll);
        $copy = $service->copy($this->poll);
        $this->assertStringEndsWith('(копия 2)', $copy->title);
        $this->assertSame('draft', $copy->fresh()->status);
        $this->assertCount(5, $copy->questions);
        $this->assertCount(0, $copy->links);
    }

    public function test_no_reverse_status(): void
    {
        $this->staff();
        $path = '/admin/polls/'.$this->poll->id.'/status';
        $this->patch($path, ['status' => 'draft'])->assertSessionHasErrors('status');
        $this->patch($path, ['status' => 'closed'])->assertSessionHasNoErrors();
        $this->assertSame('closed', $this->poll->fresh()->status);
    }

    public function test_new_link(): void
    {
        $this->staff();
        $this->post('/admin/polls/'.$this->poll->id.'/links', ['name' => 'Тест', 'expires_at' => Period::show(now()->addDay(), 'Y-m-d\TH:i')])->assertSessionHas('success');
        $this->assertMatchesRegularExpression('/^\d{10}$/', Link::whereName('Тест')->firstOrFail()->code);
    }
}
