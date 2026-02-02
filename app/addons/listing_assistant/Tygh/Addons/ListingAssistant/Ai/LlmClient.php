<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - LlmClient                                         *
 *  API client for LLM providers (OpenAI, Claude).                        *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Ai;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Registry;

class LlmClient
{
    /** @var string LLM provider: openai or claude */
    protected $provider;

    /** @var string API key */
    protected $api_key;

    /** @var string Model identifier */
    protected $model;

    /**
     * Constructor reads settings from Registry.
     */
    public function __construct()
    {
        $this->provider = Registry::get('addons.listing_assistant.llm_provider') ?: 'openai';
        $this->api_key = Registry::get('addons.listing_assistant.llm_api_key') ?: '';
        $this->model = Registry::get('addons.listing_assistant.llm_model') ?: 'gpt-4o';
    }

    /**
     * Send a completion request to the configured LLM provider.
     *
     * @param string $prompt  The prompt text.
     * @param array  $options Additional options:
     *   - max_tokens (int)
     *   - temperature (float)
     *   - system_message (string)
     *
     * @return string Raw completion text.
     *
     * @throws \RuntimeException If API call fails.
     */
    public function complete($prompt, array $options = [])
    {
        if (empty($this->api_key)) {
            throw new \RuntimeException('LLM API key is not configured');
        }

        switch ($this->provider) {
            case 'openai':
                return $this->completeOpenAi($prompt, $options);

            case 'claude':
                return $this->completeClaude($prompt, $options);

            default:
                throw new \RuntimeException('Unsupported LLM provider: ' . $this->provider);
        }
    }

    /**
     * Check if the client is properly configured with an API key.
     *
     * @return bool
     */
    public function isConfigured()
    {
        return !empty($this->api_key);
    }

    /**
     * Send a completion to OpenAI API.
     *
     * @param string $prompt  Prompt text.
     * @param array  $options Options.
     *
     * @return string
     *
     * @throws \RuntimeException
     */
    protected function completeOpenAi($prompt, array $options)
    {
        $url = 'https://api.openai.com/v1/chat/completions';

        $max_tokens = isset($options['max_tokens']) ? (int) $options['max_tokens'] : 1000;
        $temperature = isset($options['temperature']) ? (float) $options['temperature'] : 0.7;
        $system_message = isset($options['system_message'])
            ? $options['system_message']
            : 'You are a helpful e-commerce listing optimization assistant. Provide structured, actionable content.';

        $payload = [
            'model'       => $this->model,
            'messages'    => [
                ['role' => 'system', 'content' => $system_message],
                ['role' => 'user', 'content' => $prompt],
            ],
            'max_tokens'  => $max_tokens,
            'temperature' => $temperature,
        ];

        $response = $this->httpPost($url, $payload, [
            'Authorization: Bearer ' . $this->api_key,
            'Content-Type: application/json',
        ]);

        $data = json_decode($response, true);

        if (empty($data['choices'][0]['message']['content'])) {
            throw new \RuntimeException('OpenAI API returned empty response');
        }

        return trim($data['choices'][0]['message']['content']);
    }

    /**
     * Send a completion to Anthropic Claude API.
     *
     * @param string $prompt  Prompt text.
     * @param array  $options Options.
     *
     * @return string
     *
     * @throws \RuntimeException
     */
    protected function completeClaude($prompt, array $options)
    {
        $url = 'https://api.anthropic.com/v1/messages';

        $max_tokens = isset($options['max_tokens']) ? (int) $options['max_tokens'] : 1000;
        $temperature = isset($options['temperature']) ? (float) $options['temperature'] : 0.7;
        $system_message = isset($options['system_message'])
            ? $options['system_message']
            : 'You are a helpful e-commerce listing optimization assistant. Provide structured, actionable content.';

        $payload = [
            'model'      => $this->model,
            'max_tokens' => $max_tokens,
            'system'     => $system_message,
            'messages'   => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ];

        if ($temperature !== null) {
            $payload['temperature'] = $temperature;
        }

        $response = $this->httpPost($url, $payload, [
            'x-api-key: ' . $this->api_key,
            'anthropic-version: 2023-06-01',
            'Content-Type: application/json',
        ]);

        $data = json_decode($response, true);

        if (empty($data['content'][0]['text'])) {
            throw new \RuntimeException('Claude API returned empty response');
        }

        return trim($data['content'][0]['text']);
    }

    /**
     * Perform an HTTP POST request.
     *
     * @param string $url     Request URL.
     * @param array  $payload Request body (will be JSON encoded).
     * @param array  $headers HTTP headers.
     *
     * @return string Response body.
     *
     * @throws \RuntimeException On HTTP error.
     */
    protected function httpPost($url, array $payload, array $headers)
    {
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new \RuntimeException('HTTP request failed: ' . $error);
        }

        if ($http_code >= 400) {
            $error_data = json_decode($response, true);
            $error_msg = isset($error_data['error']['message'])
                ? $error_data['error']['message']
                : (isset($error_data['error']['type']) ? $error_data['error']['type'] : 'Unknown error');
            throw new \RuntimeException("LLM API error (HTTP {$http_code}): {$error_msg}");
        }

        return $response;
    }
}
