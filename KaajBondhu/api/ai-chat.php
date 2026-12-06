<?php
/**
 * KaajBondhu - AI Assistant Endpoint (api/ai-chat.php)
 * Server-side OpenAI integration with strict safety rules, image validation,
 * category validation against MySQL categories, rate limiting, and honest fallback
 * when API credentials are not configured.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

$aiConfigFile = __DIR__ . '/../config/ai-config.php';
$aiConfig = file_exists($aiConfigFile) ? require $aiConfigFile : require __DIR__ . '/../config/ai-config.example.php';

$maxPerHour = (int)($aiConfig['requests_per_hour'] ?? KB_AI_RATE_LIMIT);
if (!kb_rate_limit_check('ai_chat', $maxPerHour, 3600)) {
    kb_json_response(false, 'Too many AI requests. Please wait a while before sending more messages, or search local workers directly.', null, 429);
}

$maxInput = (int)($aiConfig['max_input_length'] ?? KB_AI_MAX_INPUT);
$rawMessage = trim((string)($input['message'] ?? ''));
if (mb_strlen($rawMessage) > $maxInput) {
    kb_json_response(false, "Your message is too long (maximum {$maxInput} characters).", null, 422);
}
$message = trim(strip_tags($rawMessage));
$location = kb_clean((string)($input['location'] ?? ''), 120);
$convId = isset($input['conversation_id']) && ctype_digit((string)$input['conversation_id']) ? (int)$input['conversation_id'] : 0;

// Validate optional uploaded problem photograph
$uploadedImageName = null;
$uploadedImageMime = null;
$uploadedImagePath = null;
if (!empty($_FILES['problem_image']) && ($_FILES['problem_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $destDir = __DIR__ . '/../uploads/problem-images';
    [$ok, $err, $safeName, $mime] = kb_validate_image_upload($_FILES['problem_image'], $destDir);
    if (!$ok) {
        kb_json_response(false, $err, null, 422);
    }
    $uploadedImageName = $safeName;
    $uploadedImageMime = $mime;
    $uploadedImagePath = $destDir . '/' . $safeName;
}

if ($message === '' && $uploadedImageName === null) {
    kb_json_response(false, 'Please describe your problem or attach a clear photograph.', null, 422);
}

/** Deterministic safety & category helper (never fabricates workers, diagnoses, or prices). */
function kb_detect_safety_and_category(string $text): array {
    $lower = mb_strtolower($text);
    $safety = null;
    $cat = null;

    if (preg_match('/\b(gas leak|lpg|cylinder leak|gas smell|গ্যাস)\b/u', $lower)) {
        $safety = 'Possible gas hazard: Move everyone to fresh air immediately. Do NOT turn electrical switches on or off, do NOT light matches/flames, and contact emergency services or your gas distributor immediately.';
        $cat = 'other';
    } elseif (preg_match('/\b(shock|spark|burning smell|short circuit|live wire|switchboard|wiring|bulb|fan|ceiling fan|electric|electrician|inverter|mcb|fuse|বিদ্যুৎ|ফ্যান|বাল্ব)\b/u', $lower)) {
        $safety = 'Electrical safety: Turn off the main MCB/power switch before going near any fixture. Never touch bare or wet wires, and do not repair energized equipment yourself.';
        $cat = 'electrician';
    } elseif (preg_match('/\b(roof crack|beam crack|wall collapse|sinking|foundation|structural|deep crack|দেয়াল ফাটল)\b/u', $lower)) {
        $safety = 'Structural precaution: Keep clear of unstable walls, ceilings, or beams and arrange an inspection by a qualified mason or civil engineer before attempting repairs.';
        $cat = 'mason';
    } elseif (preg_match('/\b(tap|pipe|leak|water supply|bathroom|flush|tank|plumb|plumber|কল|পাইপ)\b/u', $lower)) {
        $safety = 'Water leakage precaution: Close the main or local water shut-off valve first, and keep water away from electrical outlets or switchboards.';
        $cat = 'plumber';
    } elseif (preg_match('/\b(door|lock|window|wood|chair|table|bed|almirah|furniture|carpenter|দরজা|কাঠ)\b/u', $lower)) {
        $cat = 'carpenter';
    } elseif (preg_match('/\b(paint|putty|primer|whitewash|wall colour|wall color|painter|রঙ)\b/u', $lower)) {
        $cat = 'painter';
    } elseif (preg_match('/\b(brick|plaster|tile|cement|boundary wall|mason|রাজমিস্ত্রি)\b/u', $lower)) {
        $cat = 'mason';
    } elseif (preg_match('/\b(bike|bicycle|cycle|motorcycle|pump|engine|motor|mechanic)\b/u', $lower)) {
        $cat = 'mechanic';
    } elseif (preg_match('/\b(farm|field|paddy|harvest|crop|irrigation|agricult|চাষ)\b/u', $lower)) {
        $cat = 'agriculture';
    } elseif (preg_match('/\b(clean|cleaning|sweep|sanitize|tank clean|পরিষ্কার)\b/u', $lower)) {
        $cat = 'cleaning';
    } elseif (preg_match('/\b(labour|labor|helper|digging|carrying|construction worker|শ্রমিক)\b/u', $lower)) {
        $cat = 'construction-labour';
    }

    return [$safety, $cat];
}

// Fetch valid active categories from DB
$dbCategories = kb_get_categories(true);
$validSlugs = [];
foreach ($dbCategories as $c) {
    $validSlugs[$c['slug']] = $c['category_name'];
}

[$ruleSafety, $ruleCategory] = kb_detect_safety_and_category($message);
if ($ruleCategory !== null && !isset($validSlugs[$ruleCategory])) {
    $ruleCategory = null;
}

$pdo = kb_pdo();
$user = kb_current_user();
$userId = $user ? (int)$user['id'] : null;

// Manage conversation record
kb_start_session();
$ownedConvs = $_SESSION['ai_conv_ids'] ?? [];
if ($convId > 0) {
    $chk = $pdo->prepare('SELECT id, user_id FROM ai_conversations WHERE id = ? LIMIT 1');
    $chk->execute([$convId]);
    $convRow = $chk->fetch();
    if (!$convRow) {
        $convId = 0;
    } elseif ($userId !== null && (int)$convRow['user_id'] !== $userId && !in_array($convId, $ownedConvs, true)) {
        $convId = 0;
    } elseif ($userId === null && !in_array($convId, $ownedConvs, true)) {
        $convId = 0;
    }
}

if ($convId === 0) {
    $titleSource = $message !== '' ? $message : 'Image problem inquiry';
    $title = mb_substr($titleSource, 0, 120);
    $insConv = $pdo->prepare('INSERT INTO ai_conversations (user_id, title) VALUES (?, ?)');
    $insConv->execute([$userId, $title]);
    $convId = (int)$pdo->lastInsertId();
    $ownedConvs[] = $convId;
    $_SESSION['ai_conv_ids'] = array_slice($ownedConvs, -20);
}

// Save user's message
$storedUserMsg = $message !== '' ? $message : '[Uploaded problem photograph]';
$insMsg = $pdo->prepare('INSERT INTO ai_messages (conversation_id, sender, message, category, image_path) VALUES (?, \'user\', ?, ?, ?)');
$insMsg->execute([$convId, $storedUserMsg, $ruleCategory, $uploadedImageName]);

$apiKey = trim((string)($aiConfig['api_key'] ?? ''));
$isEnabled = !empty($aiConfig['enabled']);

// Build find_worker_url helper
$buildWorkerUrl = function (?string $slug) use ($location): string {
    $q = [];
    if ($slug) $q['category'] = $slug;
    if ($location !== '') $q['location'] = $location;
    return kb_url('find-worker.php' . (!empty($q) ? '?' . http_build_query($q) : ''));
};

// Honest fallback when OpenAI API key is not configured
if (!$isEnabled || $apiKey === '') {
    $catSlug = $ruleCategory;
    $catName = $catSlug ? ($validSlugs[$catSlug] ?? 'Local') : 'Local';
    $configNotice = 'AI Assistant is not yet configured with an OpenAI API key on this server, so no AI-generated diagnosis or image analysis was performed.';
    if ($uploadedImageName !== null) {
        $fallbackAnswer = 'Your photograph was validated and saved securely, but automated AI vision analysis requires configuring an OpenAI API key in config/ai-config.php. Please do not attempt risky repairs based on guesswork—use the button below to search local professionals.';
    } elseif ($catSlug) {
        $fallbackAnswer = "Based on keywords in your message, this looks related to {$catName}. Live AI step-by-step guidance will become active once an OpenAI API key is configured. Meanwhile, you can directly browse local {$catName} workers below.";
    } else {
        $fallbackAnswer = 'Live AI guidance requires configuring an OpenAI API key in config/ai-config.php. Meanwhile, you can search available local workers directly by category and village/PIN.';
    }

    $findUrl = $buildWorkerUrl($catSlug);
    $ctaLabel = $catSlug ? 'Find Available ' . $catName . ' Workers' : 'Find Available Local Workers';

    $insAi = $pdo->prepare('INSERT INTO ai_messages (conversation_id, sender, message, category, safety_warning) VALUES (?, \'assistant\', ?, ?, ?)');
    $insAi->execute([$convId, $configNotice . ' ' . $fallbackAnswer, $catSlug, $ruleSafety]);

    $payload = [
        'configured' => false,
        'config_notice' => $configNotice,
        'conversation_id' => $convId,
        'answer' => $fallbackAnswer,
        'category' => $catSlug,
        'professional_help' => true,
        'safety_warning' => $ruleSafety,
        'find_worker_url' => $findUrl,
        'cta_label' => $ctaLabel,
    ];
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['success' => true, 'message' => $configNotice, 'data' => $payload], $payload), JSON_UNESCAPED_UNICODE);
    exit;
}

// Fetch recent conversation context (up to 6 prior turns)
$histStmt = $pdo->prepare('SELECT sender, message FROM ai_messages WHERE conversation_id = ? ORDER BY id DESC LIMIT 7');
$histStmt->execute([$convId]);
$historyRows = array_reverse($histStmt->fetchAll());
// Pop the message we just inserted so we can format it with optional vision attachment
array_pop($historyRows);

$slugListStr = implode(', ', array_keys($validSlugs));
$systemPrompt = <<<PROMPT
You are the KaajBondhu AI Assistant helping rural and small-town residents in India understand everyday household, farm, and repair issues safely and connect with local skilled workers.

STRICT RULES:
1. Respond in simple, polite, clear language. Match the user's language (English or Bengali) when possible.
2. SAFETY FIRST:
   - Electrical problems: NEVER encourage touching live wires or repairing energized equipment; tell them to turn off the main switch/MCB and call an electrician.
   - Gas leaks: Tell them to move outdoors to safety immediately, NEVER operate electrical switches or flames, and call emergency services / qualified LPG technician.
   - Structural damage: Recommend inspection by a qualified mason/engineer before entering or repairing dangerous areas.
   - Water leaks: Only suggest safe basic steps like closing the water shut-off valve.
3. State uncertainty clearly. NEVER claim a definitive professional diagnosis, especially from a single photo. If an image is unclear or insufficient, say so plainly.
4. NEVER invent worker names, phone numbers, worker availability, or exact service prices.
5. Choose "category" ONLY from this exact list of slugs: [{$slugListStr}] or null if none fit.
6. Return ONLY valid JSON with these exact keys:
{
  "answer": "Plain helpful initial guidance in 2-5 short sentences",
  "category": "one slug from the allowed list or null",
  "professional_help": true,
  "safety_warning": "Short clear safety warning string, or null"
}
PROMPT;

$messagesPayload = [
    ['role' => 'system', 'content' => $systemPrompt],
];
foreach ($historyRows as $hr) {
    $role = $hr['sender'] === 'assistant' ? 'assistant' : 'user';
    $messagesPayload[] = ['role' => $role, 'content' => mb_substr((string)$hr['message'], 0, 800)];
}

$visionEnabled = !empty($aiConfig['vision_enabled']);
if ($uploadedImagePath && is_file($uploadedImagePath) && $visionEnabled) {
    $b64 = base64_encode((string)file_get_contents($uploadedImagePath));
    $userContent = [
        ['type' => 'text', 'text' => $message !== '' ? $message : 'Please cautiously inspect this problem photograph, explain possible issues and safety precautions, note any visual uncertainty, and suggest the right worker category.'],
        ['type' => 'image_url', 'image_url' => ['url' => "data:{$uploadedImageMime};base64,{$b64}", 'detail' => 'low']],
    ];
    $messagesPayload[] = ['role' => 'user', 'content' => $userContent];
} else {
    $note = ($uploadedImagePath && !$visionEnabled)
        ? "\n(Note: User attached an image, but vision mode is disabled in server configuration; state clearly that the image could not be visually inspected.)"
        : '';
    $messagesPayload[] = ['role' => 'user', 'content' => ($message !== '' ? $message : 'User needs local worker help.') . $note];
}

$reqBody = json_encode([
    'model' => (string)($aiConfig['model'] ?? 'gpt-4o-mini'),
    'messages' => $messagesPayload,
    'max_tokens' => (int)($aiConfig['max_output_tokens'] ?? 700),
    'temperature' => 0.3,
    'response_format' => ['type' => 'json_object'],
], JSON_UNESCAPED_UNICODE);

$ch = curl_init((string)($aiConfig['endpoint'] ?? 'https://api.openai.com/v1/chat/completions'));
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey,
    ],
    CURLOPT_POSTFIELDS => $reqBody,
    CURLOPT_TIMEOUT => (int)($aiConfig['timeout_seconds'] ?? 30),
    CURLOPT_CONNECTTIMEOUT => 10,
]);

$rawResp = curl_exec($ch);
$curlErr = curl_error($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($rawResp === false || $httpCode < 200 || $httpCode >= 300) {
    error_log("[KaajBondhu AI] HTTP {$httpCode} Err: {$curlErr}");
    $errMsg = $httpCode === 429
        ? 'The AI service is temporarily rate-limited. Please try again shortly or search local workers directly.'
        : 'The AI service is temporarily unavailable. You can still search local workers directly below.';
    $findUrl = $buildWorkerUrl($ruleCategory);
    kb_json_response(false, $errMsg, [
        'conversation_id' => $convId,
        'safety_warning' => $ruleSafety,
        'find_worker_url' => $findUrl,
        'professional_help' => true,
    ], 503);
}

$decoded = json_decode((string)$rawResp, true);
$contentStr = $decoded['choices'][0]['message']['content'] ?? '';
$aiJson = is_string($contentStr) ? json_decode($contentStr, true) : null;

$answer = is_array($aiJson) && !empty($aiJson['answer'])
    ? trim(strip_tags((string)$aiJson['answer']))
    : trim(strip_tags((string)$contentStr));
if ($answer === '') {
    $answer = 'I could not generate detailed guidance for this problem. For safety, please consult a qualified local professional.';
}

$aiCat = is_array($aiJson) && !empty($aiJson['category']) ? trim((string)$aiJson['category']) : null;
// Never trust AI category blindly — validate against actual DB categories!
if ($aiCat !== null && !isset($validSlugs[$aiCat])) {
    $aiCat = $ruleCategory;
}
if ($aiCat === null) {
    $aiCat = $ruleCategory;
}

$profHelp = is_array($aiJson) && array_key_exists('professional_help', $aiJson)
    ? (bool)$aiJson['professional_help']
    : true;
$safetyWarn = is_array($aiJson) && !empty($aiJson['safety_warning'])
    ? trim(strip_tags((string)$aiJson['safety_warning']))
    : $ruleSafety;
if ($ruleSafety && !$safetyWarn) {
    $safetyWarn = $ruleSafety;
}

$catName = $aiCat ? ($validSlugs[$aiCat] ?? 'Local') : 'Local';
$findUrl = $buildWorkerUrl($aiCat);
$ctaLabel = $aiCat ? 'Find Available ' . $catName . ' Workers' : 'Find Available Workers';

$insAi = $pdo->prepare('INSERT INTO ai_messages (conversation_id, sender, message, category, safety_warning) VALUES (?, \'assistant\', ?, ?, ?)');
$insAi->execute([$convId, $answer, $aiCat, $safetyWarn]);

$payload = [
    'configured' => true,
    'conversation_id' => $convId,
    'answer' => $answer,
    'category' => $aiCat,
    'professional_help' => $profHelp,
    'safety_warning' => $safetyWarn,
    'find_worker_url' => $findUrl,
    'cta_label' => $ctaLabel,
];

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(array_merge(['success' => true, 'message' => 'AI response generated.', 'data' => $payload], $payload), JSON_UNESCAPED_UNICODE);
exit;
