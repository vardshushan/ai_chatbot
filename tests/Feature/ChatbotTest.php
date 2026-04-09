<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('chat'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_view_the_chat_page(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('chat'));

        $response->assertOk();
        $response->assertSeeText('OpenAI Chatbot');
    }

    public function test_authenticated_users_can_send_a_message(): void
    {
        config()->set('services.openai.api_key', 'test-key');

        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'output_text' => 'Service containers resolve dependencies for you.',
            ]),
        ]);

        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('chat.index')
            ->set('prompt', 'What is the Laravel service container?')
            ->call('send')
            ->assertSet('prompt', '')
            ->assertSee('What is the Laravel service container?')
            ->assertSee('Service containers resolve dependencies for you.');

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.openai.com/v1/responses'
                && $request['model'] === 'gpt-4.1-mini'
                && $request['input'][0]['role'] === 'user'
                && $request['input'][0]['content'] === 'What is the Laravel service container?';
        });
    }
}
