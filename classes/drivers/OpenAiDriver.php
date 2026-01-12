<?php namespace Hambern\Agent\Classes\Drivers;

use OpenAI;
use Hambern\Agent\Classes\AbstractAiDriver;
use Hambern\Agent\Models\Settings;

class OpenAiDriver extends AbstractAiDriver
{
    protected $client;

    public function __construct()
    {
        // Lazy load client
    }

    protected function ensureClient()
    {
        if ($this->client) {
            return;
        }

        $apiKey = Settings::get('openai_api_key');
        $organization = Settings::get('openai_organization');

        if (empty($apiKey)) {
            throw new \Exception('OpenAI API key is not configured.');
        }

        $this->client = OpenAI::client($apiKey, $organization);
    }

    protected function performChat(array $messages, array $options): string
    {
        $this->ensureClient();

        $model = $options['model'] ?? 'gpt-3.5-turbo';

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $options['temperature'] ?? 0.7,
        ];

        if (isset($options['max_tokens'])) {
            $payload['max_tokens'] = $options['max_tokens'];
        }

        $response = $this->client->chat()->create($payload);

        return $response->choices[0]->message->content;
    }

    public function embed(string $text): array
    {
        $this->ensureClient();

        $response = $this->client->embeddings()->create([
            'model' => 'text-embedding-ada-002',
            'input' => $text,
        ]);

        return $response->embeddings[0]->embedding;
    }

    public function image(string $prompt, array $options = []): ?string
    {
        $this->ensureClient();

        $model = $options['model'] ?? 'dall-e-3';

        try {
            $response = $this->client->images()->create([
                'model' => $model,
                'prompt' => $prompt,
                'n' => 1,
                'size' => $options['size'] ?? '1024x1024',
                'response_format' => 'b64_json',
            ]);

            return base64_decode($response->data[0]->b64_json);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function speak(string $text, array $options = []): ?string
    {
        $this->ensureClient();

        $model = $options['model'] ?? 'tts-1';
        $voice = $options['voice'] ?? 'alloy';

        try {
            $response = $this->client->audio()->speech([
                'model' => $model,
                'input' => $text,
                'voice' => $voice,
            ]);

            return $response; // The client returns the raw binary string for speech
        } catch (\Throwable $e) {
            return null;
        }
    }
}
