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

    private function conversation(): array
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $conversation = Conversation::create(['created_by' => $sender->id]);
        $conversation->participants()->attach([$sender->id, $recipient->id]);

        return [$sender, $recipient, $conversation];
    }
}
