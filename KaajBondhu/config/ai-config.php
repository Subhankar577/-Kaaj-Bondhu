<?php
/**
 * KaajBondhu - AI Configuration (LOCAL / PRIVATE - do not publish with a real key)
 * Copy ai-config.example.php to this file and set your OpenAI API key.
 * If the key is empty, the AI assistant shows a clear "not configured" message
 * and the rest of the website keeps working normally.
 */
declare(strict_types=1);

return [
    'enabled' => true,
    'api_key' => getenv('KB_AI_API_KEY') ?: '',
    'model' => getenv('KB_AI_MODEL') ?: 'gpt-4o-mini',
    'endpoint' => getenv('KB_AI_ENDPOINT') ?: 'https://api.openai.com/v1/chat/completions',
    'timeout_seconds' => 30,
    'max_input_length' => 2000,
    'max_output_tokens' => 700,
    'requests_per_hour' => 20,
    'vision_enabled' => true,
];
