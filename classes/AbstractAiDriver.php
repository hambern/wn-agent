<?php namespace Hambern\Agent\Classes;

use Hambern\Agent\Classes\Contracts\AiDriver;

abstract class AbstractAiDriver implements AiDriver
{
    protected $config = [];
    protected $systemPrompt = null;

    public function temperature(float $temp)
    {
        $this->config['temperature'] = $temp;
        return $this;
    }

    public function model(string $model)
    {
        $this->config['model'] = $model;
        return $this;
    }

    public function maxTokens(int $tokens)
    {
        $this->config['max_tokens'] = $tokens;
        return $this;
    }

    public function system(string $prompt)
    {
        $this->systemPrompt = $prompt;
        return $this;
    }

    public function chat(array|string $messages, array $options = []): string
    {
        // Normalize input string to message array
        if (is_string($messages)) {
            $messages = [['role' => 'user', 'content' => $messages]];
        }

        // Add system prompt if configured and not present
        if ($this->systemPrompt && !$this->hasSystemMessage($messages)) {
            array_unshift($messages, ['role' => 'system', 'content' => $this->systemPrompt]);
        }

        // Merge fluent config with method options (method options take precedence)
        $finalOptions = array_merge($this->config, $options);

        // Reset fluent state after request? 
        // Typically fluent builders reset, but for a driver instance in a manager...
        // If the driver is a singleton, we might have issues. 
        // Winter/Laravel Manager creates a singleton instance of the driver.
        // So yes, we should probably NOT reset or we should rely on the user to re-configure.
        // But for "one-off" requests: Agent::temperature(0)->chat() -> next call Agent::chat() might prefer defaults.
        // Let's reset the temporary config after chat.
        
        $response = $this->performChat($messages, $finalOptions);
        
        $this->resetConfig();

        return $response;
    }

    abstract protected function performChat(array $messages, array $options): string;

    protected function hasSystemMessage(array $messages): bool
    {
        foreach ($messages as $msg) {
            if (isset($msg['role']) && $msg['role'] === 'system') {
                return true;
            }
        }
        return false;
    }

    protected function resetConfig()
    {
        $this->config = [];
        $this->systemPrompt = null;
    }

    /**
     * Generate an image from a text prompt.
     * Returns the binary image data or null if failed/unsupported.
     *
     * @param string $prompt
     * @param array $options
     * @return string|null
     */
    abstract public function image(string $prompt, array $options = []): ?string;
}
