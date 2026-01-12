<?php namespace Hambern\Agent\Classes\Drivers;

use Gemini;
use Hambern\Agent\Classes\AbstractAiDriver;
use Hambern\Agent\Models\Settings;

class GeminiDriver extends AbstractAiDriver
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

        $apiKey = Settings::get('gemini_api_key');

        if (empty($apiKey)) {
            throw new \Exception('Gemini API key is not configured.');
        }

        $this->client = Gemini::client($apiKey);
    }

    protected function performChat(array $messages, array $options): string
    {
        $this->ensureClient();

        $model = $options['model'] ?? 'gemini-2.0-flash';
        
        // Extract system instruction if present in messages (gemini specific handling)
        // Although parent handles it, Gemini driver might prefer withSystemInstruction
        // usage over just prepending to prompt if using gemini client features.
        // However, the google-gemini-php client supports chat history normally.
        
        $gemini = $this->client->generativeModel($model);

        // Check for system message in array and extract it for withSystemInstruction
        $systemInstruction = null;
        $chatHistory = [];
        
        foreach ($messages as $k => $msg) {
            if ($msg['role'] === 'system') {
                $systemInstruction = $msg['content'];
                unset($messages[$k]);
            }
        }

        if ($systemInstruction) {
             $gemini = $gemini->withSystemInstruction($systemInstruction);
        }

        // Gemini PHP client chat method expects history + last message
        // But generateContent is simpler for one-off if we format it right.
        // Let's stick to generateContent with manual formatting for now as previously working
        // OR try to use startChat if we want multi-turn.
        // For stateless Agent::chat, generateContent is fine.

        $prompt = '';
        foreach ($messages as $msg) {
            $roleLabel = ($msg['role'] === 'user') ? 'User' : 'Model';
            $prompt .= "{$roleLabel}: " . $msg['content'] . "\n";
        }
        $prompt .= "Model: ";

        $result = $gemini->generateContent($prompt);

        return $result->text();
    }

    public function embed(string $text): array
    {
        $this->ensureClient();

        $response = $this->client->embeddingModel()->embedContent($text);

        return $response->embedding->values;
    }

    public function image(string $prompt, array $options = []): ?string
    {
        $this->ensureClient();

        // Merge fluent config with method options to respect ->model() calls
        $options = array_merge($this->config, $options);

        $modelName = $options['model'] ?? 'gemini-2.0-flash';
        $apiKey = Settings::get('gemini_api_key');
        
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$apiKey}";
        
        // Ensure imageConfig is an object if present, or omit/default properly.
        $generationConfig = [
            "responseModalities" => ["TEXT", "IMAGE"],
        ];
        
        if (!empty($options['image_config'])) {
            $generationConfig['imageConfig'] = $options['image_config'];
        }

        $payload = [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $prompt]
                    ]
                ]
            ],
            "generationConfig" => $generationConfig
        ];

        try {
            $client = new \GuzzleHttp\Client();
            $response = $client->post($url, [
                'json' => $payload,
                'headers' => ['Content-Type' => 'application/json']
            ]);

            $json = json_decode($response->getBody(), true);
            
            if (isset($json['candidates'][0]['content']['parts'])) {
                foreach ($json['candidates'][0]['content']['parts'] as $part) {
                    if (isset($part['inlineData'])) {
                        return base64_decode($part['inlineData']['data']);
                    }
                }
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }
}
