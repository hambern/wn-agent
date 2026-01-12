# AI Agent Plugin for Winter CMS

This plugin provides a unified, backend-agnostic interface for communicating with AI services within Winter CMS. It currently supports **OpenAI** and **Google Gemini**, with a driver-based architecture that allows for easy extension.

## Features

-   **Unified API**: Switch between AI providers without changing your business logic.
-   **Driver-based**: Easily extendable to support other AI services (Anthropic, Ollama, etc.).
-   **Backend Settings**: Configure API keys and default drivers directly in the Winter CMS backend.
-   **Fluent Interface**: Logical and flexible API for building requests.
-   **System Prompts**: Native support for system instructions across drivers.

## Installation

1.  Install the plugin (dependencies are automatically managed via Composer).
2.  Run `composer update` in your project root to ensure `openai-php/client` and `google-gemini-php/client` are installed.

## Configuration

1.  Navigate to **Settings > AI > AI Agent** in the Backend.
2.  Select your **Default Driver** (OpenAI or Google Gemini).
3.  Enter the required **API Key** for the selected service.
    -   *Optional*: Enter Organization ID for OpenAI if applicable.

## Usage

### Basic Usage

Use the global `Agent` facade to send messages. You can now pass a simple string or an array of messages.

```php
use Agent;

// Simple string
$response = Agent::chat('Hello, how are you?');
echo $response;

// Fluent configuration
$response = Agent::model('gemini-2.0-flash')
    ->temperature(0.5)
    ->system('You are a helpful coding assistant.')
    ->chat('How do I create a plugin?');
```

### Advanced Usage (Chat History)

You can still pass an array of messages for full control over the conversation history.

```php
$messages = [
    ['role' => 'user', 'content' => 'What is Winter CMS?'],
    ['role' => 'assistant', 'content' => 'Winter CMS is...'],
    ['role' => 'user', 'content' => 'Is it based on Laravel?'],
];

$response = Agent::chat($messages);
```

### Switching Drivers On-the-Fly

```php
// Use OpenAI
$response = Agent::driver('openai')
    ->model('gpt-4')
    ->chat('Hello via OpenAI');

// Use Google Gemini
$response = Agent::driver('gemini')
    ->system('Be concise')
    ->chat('Hello via Gemini');
```

### Image Generation

Generate images from text prompts. The method returns the raw binary image data.

```php
// Basic usage
$blob = Agent::driver('gemini')
    ->model('gemini-2.5-flash-image')
    ->image('A futuristic city skyline');

file_put_contents('city.png', $blob);
```

**Configuration (Aspect Ratio, Size, etc.)**:

You can pass an options array as the second argument to control model-specific parameters.

```php
// Google Gemini Example
$blob = Agent::driver('gemini')->image('Portrait of a cat', [
    'image_config' => [
        'aspectRatio' => '16:9' // 1:1, 16:9, 4:3, etc.
    ]
]);

// OpenAI (DALL-E) Example
$blob = Agent::driver('openai')->image('A cute robot', [
    'model' => 'dall-e-3',
    'size' => '1024x1024'
]);
```

### Audio Generation (Text-to-Speech)

Generate audio from text prompts. The method returns raw binary audio data (e.g., WAV/MP3).

```php
// Basic usage
$audioData = Agent::driver('gemini')->speak('Hello world!');
file_put_contents('hello.wav', $audioData);
```

**Configuration (Voice, Model):**

```php
// Google Gemini Example
$audioData = Agent::driver('gemini')->speak('Welcome to the future.', [
    'voice' => 'Kore', // Voices: Kore, Puck, Zephyr, etc.
    'model' => 'gemini-2.5-flash-preview-tts',
]);

// OpenAI Example
$audioData = Agent::driver('openai')->speak('Hello there.', [
    'model' => 'tts-1',
    'voice' => 'alloy',
]);
```

### Embeddings

Generate vector embeddings for text, useful for semantic search or RAG applications:

```php
$vectors = Agent::embed('This is a sentence to embed.');
// Returns an array of floats
```

## Adding New Drivers

This plugin uses a manager pattern. To add a new driver:

1.  Create a class that extends `Hambern\Agent\Classes\AbstractAiDriver`.
2.  Implement `performChat(array $messages, array $options): string`, `embed(string $text): array`, `image(string $prompt, array $options): ?string` and `speak(string $text, array $options): ?string`.
3.  Register your driver in the `AgentManager`.
