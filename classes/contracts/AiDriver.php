<?php namespace Hambern\Agent\Classes\Contracts;

interface AiDriver
{
    /**
     * Send a chat message to the AI.
     *
     * @param array $messages An array of messages (e.g., [['role' => 'user', 'content' => 'hello']])
     * @param array $options Optional parameters (temperature, max_tokens, etc.)
     * @return string The response content
     */
    public function chat(array|string $messages, array $options = []): string;

    /**
     * Generate embeddings for a given text.
     *
     * @param string $text
     * @return array
     */
    public function embed(string $text): array;

    /**
     * Generate an image from a text prompt.
     *
     * @param string $prompt
     * @param array $options
     * @return string|null
     */
    public function image(string $prompt, array $options = []): ?string;

    /**
     * Generate audio from text (Text-to-Speech).
     *
     * @param string $text
     * @param array $options
     * @return string|null
     */
    public function speak(string $text, array $options = []): ?string;
}
