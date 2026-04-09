<?php

use App\Services\OpenAiChat;
use Illuminate\Http\Client\RequestException;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Chat')] class extends Component
{
    public array $messages = [];

    public string $prompt = '';

    public function send(OpenAiChat $openAiChat): void
    {
        $validated = $this->validate([
            'prompt' => ['required', 'string', 'max:2000'],
        ]);

        $this->messages[] = [
            'role' => 'user',
            'content' => $validated['prompt'],
        ];

        $this->prompt = '';

        try {
            $reply = $openAiChat->replyTo($this->messagesForApi());
        } catch (RequestException $exception) {
            $reply = $exception->response?->json('error.message')
                ?? 'The OpenAI request failed. Please try again.';
        } catch (\Throwable $throwable) {
            $reply = $throwable->getMessage();
        }

        $this->messages[] = [
            'role' => 'assistant',
            'content' => $reply,
        ];
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    protected function messagesForApi(): array
    {
        return collect($this->messages)
            ->map(fn (array $message): array => [
                'role' => $message['role'],
                'content' => $message['content'],
            ])
            ->all();
    }
};
?>

<section class="mx-auto flex h-full w-full max-w-5xl flex-1 flex-col gap-6">
    <div class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-col gap-2">
            <flux:heading size="xl">{{ __('OpenAI Chatbot') }}</flux:heading>
            <flux:text class="max-w-2xl">
                {{ __('A minimal chatbot for learning how Laravel, Livewire, and the OpenAI API fit together.') }}
            </flux:text>
        </div>
    </div>

    <div class="flex flex-1 flex-col overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex-1 space-y-4 overflow-y-auto p-6">
            @forelse ($messages as $message)
                <div @class([
                    'flex',
                    'justify-end' => $message['role'] === 'user',
                ])>
                    <div @class([
                        'max-w-3xl rounded-2xl px-4 py-3 text-sm leading-6 whitespace-pre-wrap',
                        'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' => $message['role'] === 'user',
                        'bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100' => $message['role'] === 'assistant',
                    ])>
                        <div class="mb-1 text-xs font-medium uppercase tracking-[0.2em] opacity-70">
                            {{ $message['role'] === 'user' ? __('You') : __('Assistant') }}
                        </div>

                        {{ $message['content'] }}
                    </div>
                </div>
            @empty
                <div class="flex h-full min-h-72 items-center justify-center p-8 text-center">
                    <div class="max-w-xl space-y-3">
                        <flux:heading>{{ __('Start the conversation') }}</flux:heading>
                        <flux:text>
                            {{ __('Ask a Laravel, PHP, or general coding question and the assistant response will appear here.') }}
                        </flux:text>
                    </div>
                </div>
            @endforelse

            <div class="text-sm text-zinc-500" wire:loading wire:target="send">
                {{ __('Thinking...') }}
            </div>
        </div>

        <form wire:submit="send" class="border-t border-zinc-200 p-4 dark:border-zinc-700">
            <div class="flex flex-col gap-3 md:flex-row">
                <div class="flex-1">
                    <flux:textarea
                        wire:model="prompt"
                        rows="3"
                        :label="__('Message')"
                        :placeholder="__('Explain how Laravel service containers work...')"
                    />
                </div>

                <div class="flex items-end">
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="send">
                        {{ __('Send') }}
                    </flux:button>
                </div>
            </div>
        </form>
    </div>
</section>
