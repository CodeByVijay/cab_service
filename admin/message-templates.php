<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/notifications.php';
require_once __DIR__ . '/includes/billing-fields.php';

$active_menu    = 'notifications';
$active_submenu = 'message-templates';
$page_heading   = 'Message Templates';
$breadcrumbs    = ['Notifications', 'Message Templates'];
$staff          = cab_require_admin('notifications.message-templates.view');
$actor          = (int) $staff['id'];
$db             = cab_pdo();
$canCreate      = cab_admin_can($db, $actor, 'notifications.message-templates.create');
$canEdit        = cab_admin_can($db, $actor, 'notifications.message-templates.edit');
$canPublish     = cab_admin_can($db, $actor, 'notifications.message-templates.publish');

$extra_css = ['assets/css/modules.css', 'assets/css/billing.css'];
$extra_js  = ['assets/js/modules.js', 'assets/js/notifications.js'];
$pageUrl   = admin_page_url('message-templates.php');

$channels   = notif_channels();
$recipients = notif_recipients();
$languages  = notif_languages();
$variables  = notif_template_variables();
$events     = notif_events_list($db);

$mode = $_GET['action'] ?? 'list';
$id   = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$id   = ($id === false || $id === null) ? null : (int) $id;
if ($id !== null && $mode === 'list') {
    $mode = 'view';
}
if (!in_array($mode, ['list', 'add', 'edit', 'view'], true)) {
    $mode = 'list';
}

$record = $id !== null ? notif_template_find($db, $id) : null;
if ($id !== null && !$record) {
    http_response_code(404);
    exit('Template not found.');
}
if (($mode === 'add' && !$canCreate) || ($mode === 'edit' && !$canEdit)) {
    http_response_code(403);
    exit('Access denied.');
}

$error  = '';
$notice = $_SESSION['template_notice'] ?? '';
unset($_SESSION['template_notice']);
$input  = $record ?: ['channel' => 'email', 'recipient_type' => 'customer', 'language' => 'en', 'body_format' => 'text', 'is_active' => 1];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    $operation = $_POST['operation'] ?? '';
    try {
        if ($operation === 'save') {
            if (($id === null && !$canCreate) || ($id !== null && !$canEdit)) {
                http_response_code(403);
                exit('Access denied.');
            }
            $input = array_filter($_POST, 'is_string');
            $input['is_active'] = !empty($_POST['is_active']) ? 1 : 0;
            $savedId = notif_template_save($db, $id, $input, $actor);
            $_SESSION['template_notice'] = $id === null ? 'Template created.' : 'Template updated.';
            header('Location: ' . $pageUrl . '?id=' . $savedId, true, 303);
            exit;
        } elseif ($operation === 'duplicate' && $id !== null && $canCreate) {
            $newId = notif_template_duplicate($db, $id, $actor);
            $_SESSION['template_notice'] = 'Template duplicated as inactive copy.';
            header('Location: ' . $pageUrl . '?id=' . $newId . '&action=edit', true, 303);
            exit;
        } elseif ($operation === 'toggle' && $id !== null && $canPublish) {
            notif_template_toggle($db, $id, (int) ($_POST['is_active'] ?? 0), $actor);
            $_SESSION['template_notice'] = 'Template status updated.';
            header('Location: ' . $pageUrl . '?id=' . $id, true, 303);
            exit;
        }
    } catch (DomainException $failure) {
        http_response_code(422);
        $error = $failure->getMessage();
    }
}

$filters = [
    'q'              => is_string($_GET['q'] ?? null) ? $_GET['q'] : '',
    'event_key'      => is_string($_GET['event_key'] ?? null) ? $_GET['event_key'] : '',
    'channel'        => is_string($_GET['channel'] ?? null) ? $_GET['channel'] : '',
    'recipient_type' => is_string($_GET['recipient_type'] ?? null) ? $_GET['recipient_type'] : '',
    'language'       => is_string($_GET['language'] ?? null) ? $_GET['language'] : '',
    'status'         => is_string($_GET['status'] ?? null) ? $_GET['status'] : '',
];
$templates = $mode === 'list' ? notif_templates_list($db, $filters) : [];
$samples   = notif_sample_values($site);

require __DIR__ . '/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title"><?php echo e($mode === 'add' ? 'Add Template' : ($mode === 'edit' ? 'Edit Template' : ($mode === 'view' ? $record['name'] : 'Message Templates'))); ?></h1>
      <p class="mod-head__sub">Database-connected Email, WhatsApp, SMS &amp; In-app templates with safe placeholders (EN &amp; HI). No PHP/JS is executed inside templates.</p>
    </div>
    <?php if ($mode === 'list' && $canCreate): ?>
      <a href="<?php echo e($pageUrl . '?action=add'); ?>" class="adm-btn adm-btn--primary adm-btn--sm"><i data-lucide="plus" aria-hidden="true"></i><span>Add Template</span></a>
    <?php elseif ($mode !== 'list'): ?>
      <a href="<?php echo e($pageUrl); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">&larr; Back to Templates</a>
    <?php endif; ?>
  </div>

  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>

  <?php if ($mode === 'list'): ?>
    <form class="adm-card" method="get"><div class="adm-card__body mod-form-grid mod-form-grid--3">
      <label class="adm-field"><span class="adm-label">Search</span>
        <input type="search" class="adm-input" name="q" value="<?php echo e($filters['q']); ?>" placeholder="Name, event, subject...">
      </label>
      <label class="adm-field"><span class="adm-label">Channel</span>
        <select class="adm-input" name="channel"><option value="">All Channels</option><?php foreach ($channels as $k => $v): ?><option value="<?php echo e($k); ?>" <?php echo $filters['channel'] === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option><?php endforeach; ?></select>
      </label>
      <label class="adm-field"><span class="adm-label">Recipient</span>
        <select class="adm-input" name="recipient_type"><option value="">All Recipients</option><?php foreach ($recipients as $k => $v): ?><option value="<?php echo e($k); ?>" <?php echo $filters['recipient_type'] === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option><?php endforeach; ?></select>
      </label>
      <label class="adm-field"><span class="adm-label">Language</span>
        <select class="adm-input" name="language"><option value="">All Languages</option><?php foreach ($languages as $k => $v): ?><option value="<?php echo e($k); ?>" <?php echo $filters['language'] === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option><?php endforeach; ?></select>
      </label>
      <label class="adm-field"><span class="adm-label">Status</span>
        <select class="adm-input" name="status"><option value="">All</option><option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Active</option><option value="inactive" <?php echo $filters['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option></select>
      </label>
      <div class="mod-form-actions">
        <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Filter</button>
        <a href="<?php echo e($pageUrl); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Clear</a>
      </div>
    </div></form>

    <?php if (!$templates): ?>
      <div class="adm-card mod-empty"><strong>No templates found.</strong> Apply <code>database/notification_management.sql</code> to load starter EN &amp; HI templates.</div>
    <?php else: ?>
      <div class="mod-media-grid">
        <?php foreach ($templates as $t): ?>
        <article class="adm-card"><div class="adm-card__body mod-stack" style="gap:0.55rem;">
          <div class="mod-record-card__top">
            <div>
              <div class="mod-record-card__title"><?php echo e($t['name']); ?></div>
              <span class="mod-record-card__sub"><?php echo e($t['event_key'] . ' · ' . ucfirst($t['recipient_type'] ?? 'customer') . ' · ' . ($languages[$t['language']] ?? $t['language'])); ?></span>
            </div>
            <span class="adm-badge adm-badge--<?php echo !empty($t['is_active']) ? 'success' : 'neutral'; ?>"><?php echo e($channels[$t['channel']] ?? $t['channel']); ?></span>
          </div>
          <?php if ($t['subject'] !== ''): ?><div style="font-size:0.78rem;color:var(--adm-muted);"><strong>Subject:</strong> <?php echo e($t['subject']); ?></div><?php endif; ?>
          <p style="font-size:0.84375rem;color:var(--adm-text-secondary);background:var(--adm-surface-subtle);padding:0.65rem;border-radius:8px;border:1px solid var(--adm-border-subtle);overflow-wrap:anywhere;"><?php echo e(mb_substr(strip_tags($t['body']), 0, 180, 'UTF-8')); ?></p>
          <div class="mod-form-actions">
            <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl . '?id=' . $t['id']); ?>">Preview</a>
            <?php if ($canEdit): ?><a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e($pageUrl . '?id=' . $t['id'] . '&action=edit'); ?>">Edit</a><?php endif; ?>
          </div>
        </div></article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php elseif ($mode === 'view'): ?>
    <section class="adm-card"><div class="adm-card__body mod-stack">
      <div class="mod-form-actions">
        <span class="adm-badge adm-badge--<?php echo !empty($record['is_active']) ? 'success' : 'neutral'; ?>"><?php echo !empty($record['is_active']) ? 'Active' : 'Inactive'; ?></span>
        <span class="adm-badge adm-badge--neutral"><?php echo e($channels[$record['channel']] ?? $record['channel']); ?></span>
        <span class="adm-badge adm-badge--neutral"><?php echo e(ucfirst($record['recipient_type'] ?? 'customer')); ?></span>
        <span class="adm-badge adm-badge--neutral"><?php echo e($languages[$record['language']] ?? $record['language']); ?></span>
      </div>
      <?php if ($record['subject'] !== ''): ?>
        <div><span class="adm-label">Subject Preview (Sample Values)</span><p><strong><?php echo e(notif_render_preview($record['subject'], $samples)); ?></strong></p></div>
      <?php endif; ?>
      <div>
        <span class="adm-label">Message Preview (Sample Values — Not Sent)</span>
        <?php if ($record['channel'] === 'email' && ($record['body_format'] ?? 'text') === 'html'): ?>
          <iframe title="HTML email preview" sandbox="" style="width:100%;min-height:460px;border:1px solid var(--adm-border-subtle);border-radius:8px;background:#FFFFFF;" srcdoc="<?php echo e(notif_sanitize_html_email(notif_render_preview($record['body'], $samples))); ?>"></iframe>
        <?php else: ?>
          <div style="white-space:pre-wrap;overflow-wrap:anywhere;background:var(--adm-surface-subtle);padding:0.9rem;border-radius:8px;border:1px solid var(--adm-border-subtle);"><?php echo e(notif_render_preview($record['body'], $samples)); ?></div>
        <?php endif; ?>
      </div>
      <?php if ($record['provider_template_name'] !== ''): ?>
        <p style="font-size:0.8125rem;color:var(--adm-muted);">Provider Template: <strong><?php echo e($record['provider_template_name']); ?></strong> (<?php echo e($record['provider_template_lang'] ?: $record['language']); ?>)</p>
      <?php endif; ?>
      <div class="mod-form-actions">
        <?php if ($canEdit): ?><a class="adm-btn adm-btn--primary adm-btn--sm" href="<?php echo e($pageUrl . '?id=' . $record['id'] . '&action=edit'); ?>">Edit Template</a><?php endif; ?>
        <?php if ($canCreate): ?>
          <form method="post"><?php billing_hidden(); ?><input type="hidden" name="operation" value="duplicate"><button class="adm-btn adm-btn--soft adm-btn--sm">Duplicate</button></form>
        <?php endif; ?>
        <?php if ($canPublish): ?>
          <form method="post"><?php billing_hidden(); ?><input type="hidden" name="operation" value="toggle"><input type="hidden" name="is_active" value="<?php echo !empty($record['is_active']) ? '0' : '1'; ?>"><button class="adm-btn adm-btn--ghost adm-btn--sm"><?php echo !empty($record['is_active']) ? 'Deactivate' : 'Activate'; ?></button></form>
        <?php endif; ?>
      </div>
    </div></section>

  <?php else: ?>
    <form method="post" class="adm-card" data-template-form><div class="adm-card__body mod-stack">
      <?php billing_hidden(); ?>
      <input type="hidden" name="operation" value="save">
      <div class="mod-form-grid mod-form-grid--3">
        <label class="adm-field"><span class="adm-label">Template Name *</span>
          <input type="text" class="adm-input" name="name" maxlength="120" value="<?php echo e($input['name'] ?? ''); ?>" placeholder="Enter template name" required>
        </label>
        <label class="adm-field"><span class="adm-label">Business Event *</span>
          <select class="adm-input" name="event_key" data-searchable="true" required>
            <option value="">Select event</option>
            <?php foreach ($events as $ev): ?>
              <option value="<?php echo e($ev['event_key']); ?>" <?php echo ($input['event_key'] ?? '') === $ev['event_key'] ? 'selected' : ''; ?>><?php echo e($ev['label']); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="adm-field"><span class="adm-label">Channel *</span>
          <select class="adm-input" name="channel" required>
            <?php foreach ($channels as $k => $v): ?><option value="<?php echo e($k); ?>" <?php echo ($input['channel'] ?? 'email') === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option><?php endforeach; ?>
          </select>
        </label>
        <label class="adm-field"><span class="adm-label">Recipient Type *</span>
          <select class="adm-input" name="recipient_type" required>
            <?php foreach ($recipients as $k => $v): ?><option value="<?php echo e($k); ?>" <?php echo ($input['recipient_type'] ?? 'customer') === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option><?php endforeach; ?>
          </select>
        </label>
        <label class="adm-field"><span class="adm-label">Language *</span>
          <select class="adm-input" name="language" required>
            <?php foreach ($languages as $k => $v): ?><option value="<?php echo e($k); ?>" <?php echo ($input['language'] ?? 'en') === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option><?php endforeach; ?>
          </select>
        </label>
        <label class="adm-checkbox-label vc-toggle">
          <input type="checkbox" class="adm-checkbox" name="is_active" value="1" <?php echo !empty($input['is_active']) ? 'checked' : ''; ?>>
          <span class="vc-toggle__track" aria-hidden="true"></span><span>Active</span>
        </label>
      </div>

      <div class="mod-form-grid mod-form-grid--3" data-tpl-field="email">
        <label class="adm-field mod-span-2"><span class="adm-label">Email Subject<span data-required-mark aria-hidden="true"> *</span></span>
          <input type="text" class="adm-input" name="subject" maxlength="200" value="<?php echo e($input['subject'] ?? ''); ?>" placeholder="Enter email subject line">
        </label>
        <label class="adm-field"><span class="adm-label">Body Format</span>
          <select class="adm-input" name="body_format">
            <option value="text" <?php echo ($input['body_format'] ?? 'text') === 'text' ? 'selected' : ''; ?>>Plain Text</option>
            <option value="html" <?php echo ($input['body_format'] ?? 'text') === 'html' ? 'selected' : ''; ?>>Safe Email HTML</option>
          </select>
        </label>
      </div>

      <div class="mod-form-grid mod-form-grid--3" data-tpl-field="whatsapp" hidden>
        <label class="adm-field"><span class="adm-label">Provider Template Name</span>
          <input type="text" class="adm-input" name="provider_template_name" maxlength="120" value="<?php echo e($input['provider_template_name'] ?? ''); ?>" placeholder="Enter approved provider template name">
        </label>
        <label class="adm-field"><span class="adm-label">Provider Template Language</span>
          <input type="text" class="adm-input" name="provider_template_lang" maxlength="20" value="<?php echo e($input['provider_template_lang'] ?? ''); ?>" placeholder="en / hi">
        </label>
      </div>

      <label class="adm-field"><span class="adm-label">Message Body *</span>
        <textarea class="mod-textarea mod-textarea--lg" name="body" rows="6" placeholder="Enter message content using available variables below" required><?php echo e($input['body'] ?? ''); ?></textarea>
      </label>

      <div>
        <span class="adm-label">Insert Safe Variable</span>
        <div style="display:flex;flex-wrap:wrap;gap:0.4rem;margin-top:0.4rem;">
          <?php foreach ($variables as $key => $desc): ?>
            <button type="button" class="adm-badge adm-badge--neutral" style="font-family:monospace;cursor:pointer;min-height:32px;" data-insert-var="<?php echo e($key); ?>" title="<?php echo e($desc); ?>">{{<?php echo e($key); ?>}}</button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="mod-form-actions">
        <button type="submit" class="adm-btn adm-btn--primary"><?php echo $mode === 'add' ? 'Create Template' : 'Save Template'; ?></button>
        <button type="reset" class="adm-btn adm-btn--ghost">Reset</button>
      </div>
    </div></form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
