<?php
/**
 * KaajBondhu - AI Configuration (EXAMPLE - copy to ai-config.php and fill in your key)
 * NEVER commit ai-config.php with a real key to a public repository.
 * On Hostinger, you can also set these via environment variables:
 *   KB_AI_API_KEY, KB_AI_MODEL, KB_AI_ENDPOINT
 */
declare(strict_types=1);

return [
    'enabled' => true,
    'api_key' => getenv('KB_AI_API_KEY') ?: '',          // e.g. sk-...
    'model' => getenv('KB_AI_MODEL') ?: 'gpt-4o-mini',   // configurable; change if unavailable
    'endpoint' => getenv('KB_AI_ENDPOINT') ?: 'https://api.openai.com/v1/chat/completions',
    'timeout_seconds' => 30,
    'max_input_length' => 2000,
    'max_output_tokens' => 700,
    'requests_per_hour' => 20,
    'vision_enabled' => true, // set false if your model/plan does not support images
];
