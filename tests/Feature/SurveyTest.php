<?php

namespace Tests\Feature;

use App\Models\Submission;
use App\Services\Period;
use App\Services\Statistics;

class SurveyTest extends PollCase
{
    public function test_unknown_code(): void
    {
        $this->get('/bad')->assertNotFound();
        $this->get('/0000000000')->assertNotFound();
    }

    public function test_draft_before_deleted(): void
    {
        $this->poll->status = 'draft';
        $this->poll->save();
        $this->link->delete();
        $this->get($this->url)->assertNotFound();
    }

    public function test_deleted_before_disabled(): void
    {
        $this->link->active = false;
        $this->link->save();
        $this->poll->delete();
        $this->get($this->url)->assertGone()->assertSee('Опрос больше не доступен');
    }

    public function test_deleted_link(): void
    {
        $this->link->delete();
        $this->get($this->url)->assertGone();
    }

    public function test_inactive_before_closed(): void
    {
        $this->link->active = false;
        $this->link->save();
        $this->poll->status = 'closed';
        $this->poll->save();
        $this->get($this->url)->assertForbidden()->assertSee('Ссылка недействительна');
    }

    public function test_expired(): void
    {
        $this->link->update(['expires_at' => now()->subMinute()]);
        $this->get($this->url)->assertForbidden()->assertSee('Ссылка недействительна');
    }

    public function test_future_before_quota(): void
    {
        $date = now()->addDay();
        $this->poll->update(['starts_at' => $date]);
        $this->link->quota = 1;
        $this->link->completed = 1;
        $this->link->save();
        $this->get($this->url)->assertForbidden()->assertSee(Period::show($date));
    }

    public function test_closed(): void
    {
        $this->poll->status = 'closed';
        $this->poll->save();
        $this->get($this->url)->assertForbidden()->assertSee('Опрос не проводится');
    }

    public function test_quota_before_repeat(): void
    {
        $this->link->update(['quota' => 1]);
        $form = $this->form();
        $this->post($this->url, $form)->assertRedirect('/finished');
        $this->post($this->url, $form)->assertForbidden()->assertSee('Лимит прохождений исчерпан');
        $this->assertDatabaseCount('submissions', 1);
        $this->assertSame(1, $this->link->fresh()->completed);
    }

    public function test_same_browser_and_visit(): void
    {
        $form = $this->form();
        $this->get($this->url)->assertOk();
        $this->assertSame(1, $this->link->fresh()->visits);
        $this->post($this->url, $form)->assertRedirect('/finished');
        $this->get('/finished')->assertSee('Спасибо за прохождение опроса');
        $this->post($this->url, $form)->assertOk()->assertSee('Вы уже прошли этот опрос');
        $this->assertDatabaseCount('submissions', 1);
        $this->assertTrue((bool) Submission::first()->suspicious);
    }

    public function test_time_from_session(): void
    {
        $f = $this->form();
        $this->travel(15)->seconds();
        $this->post($this->url, $f + ['duration' => 1])->assertRedirect('/finished');
        $this->assertDatabaseHas('submissions', ['suspicious' => false]);
    }

    public function test_invalid_option(): void
    {
        $f = $this->form();
        $id = $this->poll->questions[1]->id;
        $f['answers'][$id] = $this->poll->questions[2]->options[0]->id;
        $this->post($this->url, $f)->assertSessionHasErrors("answers.$id");
        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_invalid_question(): void
    {
        $f = $this->form();
        $f['answers'][999999] = 1;
        $this->post($this->url, $f)->assertSessionHasErrors('answers');
    }

    public function test_duplicate_multiple(): void
    {
        $f = $this->form();
        $id = $this->poll->questions[2]->id;
        $f['answers'][$id][] = $f['answers'][$id][0];
        $this->post($this->url, $f)->assertSessionHasErrors("answers.$id.0");
    }

    public function test_other_required_and_counted(): void
    {
        $q = $this->poll->questions[1];
        $o = $q->options[0];
        $o->update(['is_other' => true, 'text' => 'Другое']);
        $f = $this->form();
        $this->post($this->url, $f)->assertSessionHasErrors("other.$q->id");
        $f['other'][$q->id] = 'Свой ответ';
        $this->post($this->url, $f)->assertRedirect('/finished');
        $this->assertDatabaseHas('selections', ['other_text' => 'Свой ответ']);
        $report = app(Statistics::class)->report($this->poll);
        $this->assertSame(['Свой ответ'], $report['questions'][1]['options'][0]['latest']);
    }

    public function test_ip_throttle(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson($this->url, [])->assertUnprocessable();
        }
        $this->postJson($this->url,[])->assertStatus(429);
    }
}
