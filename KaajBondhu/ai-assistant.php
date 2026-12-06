<?php
/**
 * KaajBondhu - AI Problem Solving Assistant (ai-assistant.php)
 */
declare(strict_types=1);

$pageTitle = 'AI Problem-Solving Assistant';
$pageJs = 'assets/js/ai-assistant.js';
require_once __DIR__ . '/includes/header.php';

$aiCfgFile = __DIR__ . '/config/ai-config.php';
$aiCfg = file_exists($aiCfgFile) ? require $aiCfgFile : require __DIR__ . '/config/ai-config.example.php';
$aiConfigured = !empty($aiCfg['enabled']) && trim((string)($aiCfg['api_key'] ?? '')) !== '';
$prefillLocation = kb_clean((string)($_GET['location'] ?? ''), 120);

$suggestedQuestions = [
    'My bathroom tap is leaking.',
    'My bulb is not working.',
    'My ceiling fan has stopped.',
    'I need a plumber.',
    'I need an electrician.',
    'My door is damaged.',
    'I need a painter.',
];
?>

<section class="section" style="padding-top:32px">
  <div class="container">
    <div class="section-title" style="margin-bottom:18px">
      <h1 style="margin:0">KaajBondhu AI Assistant</h1>
      <p>Describe an everyday household or repair problem (or attach a photo) to receive safe initial precautions and connect with the right local worker.</p>
    </div>

    <?php if (!$aiConfigured): ?>
      <div class="alert alert-info" style="max-width:860px;margin:0 auto 16px">
        <strong>AI Configuration Notice:</strong> No OpenAI API key is currently set in <code>config/ai-config.php</code> (or <code>KB_AI_API_KEY</code>). Live AI generation and photo vision analysis are inactive until configured, though safety alerts and category worker matching remain available.
      </div>
    <?php endif; ?>

    <div class="chat-shell">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding:12px 18px;border-bottom:1px solid var(--border);background:#fff">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
          <label for="aiLocationInput" style="font-size:.88rem">Your Village / PIN (optional):</label>
          <input type="text" id="aiLocationInput" value="<?= kb_e($prefillLocation) ?>" placeholder="e.g. Debra or 721126" style="width:210px;padding:7px 10px;font-size:.9rem">
        </div>
        <button type="button" id="clearChatBtn" class="btn btn-outline btn-sm">Clear Conversation</button>
      </div>

      <div class="chat-messages" id="chatMessages" aria-live="polite">
        <div class="msg msg-ai">
          <div>Namaskar! Describe your household or local repair problem in simple words (English or Bengali), or attach a clear photograph of the issue. I will share safe initial precautions and direct you to relevant available workers.</div>
          <span class="msg-time"><?= date('h:i A') ?></span>
        </div>
      </div>

      <div class="suggestions" aria-label="Suggested example questions">
        <?php foreach ($suggestedQuestions as $sq): ?>
          <button type="button" class="chip" data-suggest="<?= kb_e($sq) ?>"><?= kb_e($sq) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="img-preview" id="imgPreviewWrap">
        <img id="imgPreviewEl" alt="Selected problem preview">
        <span id="imgPreviewName" class="hint" style="flex:1"></span>
        <button type="button" id="removeImgBtn" class="btn btn-outline btn-sm">Remove Photo</button>
      </div>

      <form id="aiChatForm" class="chat-input" method="post" action="<?= kb_e(kb_url('api/ai-chat.php')) ?>" enctype="multipart/form-data" data-api="<?= kb_e(kb_url('api/ai-chat.php')) ?>">
        <?= kb_csrf_field() ?>
        <input type="hidden" id="aiConversationId" name="conversation_id" value="">

        <label for="aiImageInput" class="btn btn-outline btn-sm" style="cursor:pointer;margin:0" title="Attach problem photo (JPG, PNG, WebP up to 2 MB)">
          📷 Photo
        </label>
        <input type="file" id="aiImageInput" name="problem_image" accept="image/jpeg,image/png,image/webp" class="sr-only">

        <label class="sr-only" for="aiMessageInput">Describe your problem</label>
        <input type="text" id="aiMessageInput" name="message" maxlength="2000" placeholder="Type your problem here (e.g. My bathroom tap is leaking)…">

        <button type="submit" id="aiSendBtn" class="btn btn-primary btn-sm">Send</button>
      </form>
    </div>

    <p class="hint" style="max-width:860px;margin:12px auto 0;text-align:center">
      <strong>Safety Disclaimer:</strong> AI guidance is general informational assistance and is never a substitute for professional inspection. Never touch live electrical wires, ignore gas odours, or enter structurally unsafe spaces.
    </p>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
