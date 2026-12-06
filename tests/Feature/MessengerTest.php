<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MessengerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_message_with_only_a_file_is_saved(): void
    {
        Storage::fake('local');
        [$sender, $recipient, $conversation] = $this->conversation();

        $this->actingAs($sender)
            ->post(route('messenger.messages.store', $conversation), [
                'attachment' => UploadedFile::fake()->create('fiyat-listesi.pdf', 12, 'application/pdf'),
            ])
            ->assertRedirect(route('messenger.show', $conversation));

        $message = Message::query()->sole();
        $this->assertNull($message->body);
        $this->assertSame('fiyat-listesi.pdf', $message->attachment_name);
        Storage::disk('local')->assertExists($message->attachment_path);

        $this->get(route('messenger.show', $conversation))
            ->assertOk()
            ->assertSee('fiyat-listesi.pdf');

        $this->actingAs($recipient)
            ->get(route('messenger.index'))
            ->assertOk()
            ->assertSee('fiyat-listesi.pdf')
            ->assertDontSee('Henüz mesaj gönderilmedi');
    }

    public function test_a_message_with_only_a_gif_is_saved(): void
    {
        [$sender, , $conversation] = $this->conversation();

        $this->actingAs($sender)
            ->post(route('messenger.messages.store', $conversation), [
                'body' => '   ',
                'gif_url' => 'https://media.giphy.com/media/abc123/giphy.gif',
            ])
            ->assertRedirect(route('messenger.show', $conversation));

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'body' => null,
            'gif_url' => 'https://media.giphy.com/media/abc123/giphy.gif',
        ]);

        $this->get(route('messenger.index'))
            ->assertOk()
            ->assertSee('GIF')
            ->assertDontSee('Henüz mesaj gönderilmedi');
    }

    public function test_a_rejected_message_leaves_no_uploaded_file_behind(): void
    {
        Storage::fake('local');
        [$sender, , $conversation] = $this->conversation();

        $this->actingAs($sender)
            ->post(route('messenger.messages.store', $conversation), [
                'attachment' => UploadedFile::fake()->create('belge.pdf', 12, 'application/pdf'),
                'gif_url' => 'https://example.com/baska.gif',
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('messages', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_long_conversation_opens_on_its_newest_messages(): void
    {
        [$sender, $recipient, $conversation] = $this->conversation();
        $start = now()->subDays(2);
        Message::query()->insert(collect(range(1, 120))->map(fn (int $number) => [
            'conversation_id' => $conversation->id,
            'user_id' => $number % 2 ? $sender->id : $recipient->id,
            'body' => sprintf('Sohbet mesajı %03d', $number),
            'created_at' => $start->copy()->addMinutes($number),
            'updated_at' => $start->copy()->addMinutes($number),
        ])->all());

        $response = $this->actingAs($sender)->get(route('messenger.show', $conversation));
        $response->assertOk()
            ->assertSee('Sohbet mesajı 101')
            ->assertSee('Sohbet mesajı 120')
            ->assertDontSee('Sohbet mesajı 100')
            ->assertSeeInOrder(['Sohbet mesajı 101', 'Sohbet mesajı 120']);
        $this->assertSame(3, $response->viewData('messages')->currentPage());
        $this->assertSame(3, $response->viewData('messages')->lastPage());

        $this->get(route('messenger.show', ['conversation' => $conversation, 'page' => 1]))
            ->assertOk()
            ->assertSee('Sohbet mesajı 001')
            ->assertDontSee('Sohbet mesajı 120');

        $this->followingRedirects()
            ->post(route('messenger.messages.store', $conversation), ['body' => 'Az önce gönderilen mesaj'])
            ->assertOk()
            ->assertSee('Az önce gönderilen mesaj')
            ->assertSee('Sohbet mesajı 120')
            ->assertDontSee('Sohbet mesajı 001');
    }

    public function test_free_member_cannot_send_more_than_fifty_messages_per_day(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-06 12:00:00', 'Europe/Istanbul'));
        [$sender, , $conversation] = $this->conversation();
        \Illuminate\Support\Facades\DB::table('daily_message_usage')->insert([
            'user_id' => $sender->id, 'usage_day' => '2026-12-06', 'sent_count' => 49,
        ]);
        $this->actingAs($sender)->post(route('messenger.messages.store', $conversation), ['body' => '50. mesaj'])
            ->assertRedirect(route('messenger.show', $conversation));
        $this->assertDatabaseHas('daily_message_usage', ['user_id' => $sender->id, 'usage_day' => '2026-12-06', 'sent_count' => 50]);
        Message::query()->where('user_id', $sender->id)->delete();
        $this->postJson(route('messenger.messages.store', $conversation), ['body' => '51. mesaj'])
            ->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->assertDatabaseCount('messages', 0);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-07 00:01:00', 'Europe/Istanbul'));
        $this->post(route('messenger.messages.store', $conversation), ['body' => 'Yeni gün'])
            ->assertRedirect(route('messenger.show', $conversation));
        $this->assertDatabaseHas('daily_message_usage', ['user_id' => $sender->id, 'usage_day' => '2026-12-07', 'sent_count' => 1]);
    }

    public function test_active_pro_member_is_exempt_from_daily_message_quota(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-06 12:00:00', 'Europe/Istanbul'));
        [$sender, , $conversation] = $this->conversation();
        $sender->forceFill(['pro_until' => now()->addDay()])->save();
        \Illuminate\Support\Facades\DB::table('daily_message_usage')->insert([
            'user_id' => $sender->id, 'usage_day' => '2026-12-06', 'sent_count' => 50,
        ]);
        $this->actingAs($sender)->post(route('messenger.messages.store', $conversation), ['body' => 'Pro mesajı'])
            ->assertRedirect(route('messenger.show', $conversation));
        $this->assertDatabaseHas('daily_message_usage', ['user_id' => $sender->id, 'usage_day' => '2026-12-06', 'sent_count' => 51]);
        $sender->forceFill(['pro_until' => now()->subMinute()])->save();
        $this->postJson(route('messenger.messages.store', $conversation), ['body' => 'Pro süresi doldu'])
            ->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->assertDatabaseCount('messages', 1);
    }

    private function conversation(): array
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $conversation = Conversation::create(['created_by' => $sender->id]);
        $conversation->participants()->attach([$sender->id, $recipient->id]);

        return [$sender, $recipient, $conversation];
    }
}
