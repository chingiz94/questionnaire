<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Submission;
use App\Services\LinkService;
use App\Services\Statistics;

class ReportTest extends PollCase
{
    public function test_api_authentication(): void
    {
        $url = '/api/polls/'.$this->poll->id.'/stats';
        $this->getJson($url)->assertUnauthorized();
        $this->staff();
        $this->post('/admin/tokens', ['name' => 'Demo'])->assertSessionHas('token');
        $token = session('token');
        $this->assertNotSame($token, ApiToken::first()->digest);
        $this->withToken($token)->getJson($url)->assertOk()->assertJsonStructure(['poll' => ['id', 'title', 'status', 'responses_count'], 'questions' => [['id', 'type', 'text', 'answered']]])->assertJsonPath('poll.responses_count', 0);
        $this->delete('/admin/tokens/'.ApiToken::first()->id)->assertRedirect();
        $this->withToken($token)->getJson($url)->assertUnauthorized();
    }

    public function test_api_archived_poll(): void
    {
        ApiToken::create(['name' => 'Test', 'digest' => hash('sha256', 'test')]);
        $this->poll->delete();
        $this->withToken('test')->getJson('/api/polls/'.$this->poll->id.'/stats')->assertNotFound();
    }

    public function test_snapshot_and_export(): void
    {
        $form = $this->form();
        $q = $this->poll->questions[1];
        $o = $q->options[0];
        $text = $o->text;
        $o->update(['text' => 'Новое значение']);
        $this->post($this->url, $form)->assertRedirect('/finished');
        $this->assertDatabaseHas('selections', ['label' => $text]);
        $this->link->delete();
        $this->staff('analyst');
        $path = '/admin/polls/'.$this->poll->id.'/responses';
        $this->get($path)->assertOk()->assertSee($text)->assertSee('удалена')->assertSee('&lt;b&gt;', false);
        $csv = $this->get($path.'/export')->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString($text, $csv);
        $this->assertStringNotContainsString('Новое значение', $csv);
        $this->assertSame(1, app(Statistics::class)->report($this->poll)['poll']['responses_count']);
    }

    public function test_exclusion(): void
    {
        $this->post($this->url, $this->form())->assertRedirect('/finished');
        $this->staff();
        $url = '/admin/responses/'.Submission::first()->id;
        foreach ([0, 1] as $expected) {
            $this->patch($url)->assertRedirect();
            $this->assertSame($expected, app(Statistics::class)->report($this->poll)['poll']['responses_count']);
        }
    }

    public function test_distribution_and_rounding(): void
    {
        foreach ($this->poll->questions[1]->options->take(3) as $i => $o) {
            $link = app(LinkService::class)->create($this->poll, ['name' => 'Group '.$i]);
            $this->link = $link;
            $this->url = '/'.$link->code;
            $form = $this->form();
            $form['answers'][$this->poll->questions[1]->id] = $o->id;
            $form['answers'][$this->poll->questions[0]->id] = $i + 1;
            $this->post($this->url, $form)->assertRedirect('/finished');
            $this->defaultCookies = [];
        }
        $r = app(Statistics::class)->report($this->poll);
        $this->assertSame([34, 33, 33, 0], array_column($r['questions'][1]['options'], 'percent'));
        $this->assertEquals(2, $r['questions'][0]['median']);
    }

    public function test_local_dates(): void
    {
        $this->post($this->url, $this->form());
        Submission::query()->update(['created_at' => '2026-01-01 19:00:00']);
        $this->assertSame(0, Statistics::filtered($this->poll, ['to' => '2026-01-01'])->count());
        $this->assertSame(1, Statistics::filtered($this->poll, ['from' => '2026-01-02', 'to' => '2026-01-02'])->count());
    }

    public function test_fake_data(): void
    {
        $this->artisan('polls:fake-responses', ['poll' => $this->poll->id, 'count' => 12])->assertSuccessful();
        $this->assertDatabaseCount('submissions',12);
        $this->assertDatabaseCount('answers',60);
    }
}
