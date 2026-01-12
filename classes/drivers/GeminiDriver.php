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
        $apiKey = Settings::get('gemini_api_key');

        $model = $options['model'] ?? 'gemini-flash-lite-latest';
        
        // Strip models/ prefix if present to avoid double prefix in URL
        if (strpos($model, 'models/') === 0) {
            $model = substr($model, 7);
        }
        
        // Prepare content and system instruction
        $content = [];
        $systemInstruction = null;

        foreach ($messages as $msg) {
            if ($msg['role'] === 'system') {
                $systemInstruction = ['parts' => [['text' => $msg['content']]]];
            } else {
                // OpenAI 'assistant' role maps to Gemini 'model' role
                $role = ($msg['role'] === 'assistant') ? 'model' : 'user';
                $content[] = [
                    'role' => $role,
                    'parts' => [['text' => $msg['content']]]
                ];
            }
        }

        // Handle temperature and other config
        $generationConfig = [];
        if (isset($options['temperature'])) {
            $generationConfig['temperature'] = $options['temperature'];
        }
        if (isset($options['max_tokens'])) {
            $generationConfig['maxOutputTokens'] = $options['max_tokens'];
        }

        $payload = [
            'contents' => $content,
            'generationConfig' => (object)$generationConfig // Ensure object
        ];

        if ($systemInstruction) {
            $payload['systemInstruction'] = $systemInstruction;
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        try {
            $client = new \GuzzleHttp\Client();
            $response = $client->post($url, [
                'json' => $payload,
                'headers' => ['Content-Type' => 'application/json']
            ]);

            $json = json_decode($response->getBody(), true);
            
            // Extract text from candidates
            // Structure: candidates[0].content.parts[0].text
            if (isset($json['candidates'][0]['content']['parts'][0]['text'])) {
                return $json['candidates'][0]['content']['parts'][0]['text'];
            }
            
            // Fallback for unexpected structure
            return '';

        } catch (\GuzzleHttp\Exception\ClientException $e) {
             throw new \Exception("Gemini API Error: " . $e->getResponse()->getBody()->getContents());
        } catch (\Throwable $e) {
            throw new \Exception("Gemini Request Failed: " . $e->getMessage());
        }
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

    public function speak(string $text, array $options = []): ?string
    {
        $this->ensureClient();

        // Merge fluent config
        $options = array_merge($this->config, $options);
        $apiKey = Settings::get('gemini_api_key');

        $model = $options['model'] ?? 'gemini-2.5-flash-preview-tts';
        
        // Strip models/ prefix if present
        if (strpos($model, 'models/') === 0) {
            $model = substr($model, 7);
        }

        $voiceName = $options['voice'] ?? 'Kore';

        $payload = [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $text]
                    ]
                ]
            ],
            "generationConfig" => [
                "responseModalities" => ["AUDIO"],
                "speechConfig" => [
                    "voiceConfig" => [
                        "prebuiltVoiceConfig" => [
                            "voiceName" => $voiceName
                        ]
                    ]
                ]
            ]
        ];

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        try {
            $client = new \GuzzleHttp\Client();
            $response = $client->post($url, [
                'json' => $payload,
                'headers' => ['Content-Type' => 'application/json']
            ]);

            $json = json_decode($response->getBody(), true);
            
            // Extract inline audio data
            if (isset($json['candidates'][0]['content']['parts'][0]['inlineData']['data'])) {
                return base64_decode($json['candidates'][0]['content']['parts'][0]['inlineData']['data']);
            }

        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }
}
