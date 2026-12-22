<?php

namespace Tests;

use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Testing\TestResponse;

class GuestbookTest extends TestCase
{
    use RefreshDatabase;

    private const ANN = ['X-SmallRun-User-Id' => 'ann', 'X-SmallRun-User-Name' => 'Ann'];

    private const BOB = ['X-SmallRun-User-Id' => 'bob', 'X-SmallRun-User-Name' => 'Bob'];

    private function write(mixed $body, array $person = self::ANN): TestResponse
    {
        return $this->post('/messages', ['body' => $body], $person);
    }

    private function messageOf(string $userId, string $body = 'Hello'): Message
    {
        return Message::create(['user_id' => $userId, 'user_name' => ucfirst($userId), 'body' => $body]);
    }

    public function test_a_visitor_reads_messages_and_sees_a_sign_in_link_in_place_of_the_form(): void
    {
        $this->messageOf('ann', 'Hello from Ann');

        $this->get('/')->assertOk()
            ->assertSee('Hello from Ann')
            ->assertSee('href="/.smallrun/login?next=/"', false)
            ->assertDontSee('<form', false);
    }

    public function test_messages_are_newest_first_with_20_on_a_page(): void
    {
        foreach (range(101, 121) as $number) {
            $this->messageOf('ann', "Message $number");
        }

        $this->get('/')->assertSeeInOrder(['Message 121', 'Message 102', 'Older'])->assertDontSee('Message 101');
        $this->get('/?page=2')->assertSee('Message 101')->assertSee('Newer')->assertDontSee('Message 102');
    }

    public function test_a_signed_in_person_writes_a_message(): void
    {
        $this->write('Nice <b>place</b>')->assertRedirect('/');

        $this->assertDatabaseHas('messages', ['user_id' => 'ann', 'user_name' => 'Ann', 'body' => 'Nice <b>place</b>']);
        $this->get('/')->assertSee('Nice <b>place</b>');
    }

    public function test_a_visitor_cannot_write(): void
    {
        $this->write('Hello', [])->assertForbidden();

        $this->assertDatabaseEmpty('messages');
    }

    public function test_a_message_has_1_to_500_characters(): void
    {
        foreach ([null, '   ', ['a list'], str_repeat('é', 501)] as $body) {
            $this->write($body)->assertSessionHasErrors('body');
        }
        $this->assertDatabaseEmpty('messages');

        $this->write(str_repeat('é', 498)."\r\n!")->assertSessionHasNoErrors();
        $this->assertDatabaseCount('messages', 1);
    }

    public function test_a_person_writes_at_most_5_messages_in_an_hour(): void
    {
        $this->freezeTime();

        foreach (range(1, 5) as $number) {
            $this->write("Message $number")->assertSessionHasNoErrors();
        }

        // Deleting a message does not allow one more.
        $this->delete('/messages/'.Message::first()->id, [], self::ANN)->assertRedirect('/');
        $this->write('One too many')->assertSessionHasErrors('body');
        $this->write('Hello', self::BOB)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('messages', 5);

        $this->travel(1)->hours();
        $this->write('An hour later')->assertSessionHasNoErrors();
    }

    public function test_people_delete_only_their_own_messages(): void
    {
        $message = $this->messageOf('ann');

        $this->get('/', self::BOB)->assertDontSee('Delete');
        $this->delete("/messages/$message->id", [], self::BOB)->assertForbidden();
        $this->delete("/messages/$message->id")->assertForbidden();
        $this->assertModelExists($message);

        $this->get('/', self::ANN)->assertSee('Delete');
        $this->delete("/messages/$message->id", [], self::ANN)->assertRedirect('/');
        $this->assertModelMissing($message);
    }

    public function test_the_admin_deletes_any_message(): void
    {
        config(['app.admin_user_id' => 'bob']);
        $message = $this->messageOf('ann');

        $this->get('/', self::BOB)->assertSee('Delete');
        $this->delete("/messages/$message->id", [], self::BOB)->assertRedirect('/');
        $this->assertModelMissing($message);
    }

    public function test_a_form_without_a_csrf_token_is_refused(): void
    {
        $this->app['env'] = 'production'; // Laravel does not check the token in tests.

        $this->write('Hello')->assertStatus(419);
        $this->withSession(['_token' => 'secret'])
            ->post('/messages', ['body' => 'Hello', '_token' => 'secret'], self::ANN)
            ->assertRedirect('/');
        $this->assertDatabaseCount('messages', 1);
    }

    public function test_the_health_check_starts_no_session(): void
    {
        $this->get('/healthz')->assertOk()->assertSee('ok')->assertCookieMissing('guestbook-session');
    }
}
