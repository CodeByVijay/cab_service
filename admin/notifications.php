<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/notifications.php';
require_once __DIR__ . '/includes/billing-fields.php';

$active_menu    = 'notifications';
$active_submenu = 'notification-overview';
$page_heading   = 'Notification Overview';
$breadcrumbs    = ['Notifications', 'Notification Overview'];
$staff          = cab_require_admin('notifications.notification-overview.view');
$actor          = (int) $staff['id'];
$db             = cab_pdo();
$canRetry       = cab_admin_can($db, $actor, 'notifications.notification-overview.retry');

$extra_css = ['assets/css/modules.css'];
$extra_js  = ['assets/js/modules.js'];
$pageUrl   = admin_page_url('notifications.php');

$channels   = notif_channels();
$recipients = notif_recipients();
$statuses   = notif_statuses();
$events     = notif_events_list($db);
$tones      = ['pending' => 'warning', 'processing' => 'info', 'accepted' => 'success', 'sent' => 'success', 'failed' => 'danger', 'skipped' => 'neutral', 'cancelled' => 'neutral'];
$notice     = $_SESSION['notif_overview_notice'] ?? '';
$error      = $_SESSION['notif_overview_error'] ?? '';
unset($_SESSION['notif_overview_notice'], $_SESSION['notif_overview_error']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!$canRetry || !cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    $retryId = filter_var($_POST['retry_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($retryId) {
        try {
            notif_queue_retry_row($db, (int) $retryId, $actor);
            $_SESSION['notif_overview_notice'] = 'Notification #' . (int) $retryId . ' queued for retry.';
        } catch (DomainException $e) {
            $_SESSION['notif_overview_error'] = $e->getMessage();
        }
        header('Location: ' . $pageUrl . '?id=' . (int) $retryId, true, 303);
        exit;
    }
}

$detailId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$detail   = ($detailId !== false && $detailId !== null) ? notif_queue_find($db, (int) $detailId) : null;
if ($detailId !== false && $detailId !== null && !$detail) {
    http_response_code(404);
    exit('Notification record not found.');
}

$filters = [
    'q'              => is_string($_GET['q'] ?? null) ? $_GET['q'] : '',
    'event_key'      => is_string($_GET['event_key'] ?? null) ? $_GET['event_key'] : '',
    'channel'        => is_string($_GET['channel'] ?? null) ? $_GET['channel'] : '',
    'recipient_type' => is_string($_GET['recipient_type'] ?? null) ? $_GET['recipient_type'] : '',
    'status'         => is_string($_GET['status'] ?? null) ? $_GET['status'] : '',
    'date_from'      => is_string($_GET['date_from'] ?? null) ? $_GET['date_from'] : '',
    'date_to'        => is_string($_GET['date_to'] ?? null) ? $_GET['date_to'] : '',
];
$summary = notif_queue_summary($db);
$list    = $detail ? ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'size' => 25] : notif_queue_list($db, $filters, (int) ($_GET['page'] ?? 1), (int) ($_GET['size'] ?? 25));

require __DIR__ . '/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title"><?php echo $detail ? 'Notification #' . (int) $detail['id'] : 'Notification Overview'; ?></h1>
      <p class="mod-head__sub">Live notification queue and delivery history. "Accepted by Provider" means the SMTP server or API accepted the request, not confirmed recipient delivery.</p>
    </div>
    <?php if ($detail): ?>
      <a href="<?php echo e($pageUrl); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">&larr; Back to Overview</a>
    <?php else: ?>
      <a href="<?php echo e(admin_page_url('notification-settings.php')); ?>" class="adm-btn adm-btn--soft adm-btn--sm">Settings</a>
    <?php endif; ?>
  </div>

  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if (!empty($list['migration_missing'])): ?>
    <div class="adm-alert adm-alert--warning" role="alert">Notification tables are not installed yet. Apply <code>database/notification_management.sql</code> to enable live records.</div>
  <?php endif; ?>

  <?php if ($detail): ?>
    <section class="adm-card"><div class="adm-card__body mod-stack">
      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;">
        <span class="adm-badge adm-badge--<?php echo e($tones[$detail['status']] ?? 'neutral'); ?>"><?php echo e($statuses[$detail['status']] ?? ucfirst($detail['status'])); ?></span>
        <?php if ($canRetry && $detail['status'] === 'failed' && in_array($detail['channel'], ['email', 'whatsapp'], true)): ?>
          <form method="post" style="margin:0;">
            <?php billing_hidden(); ?>
            <input type="hidden" name="retry_id" value="<?php echo (int) $detail['id']; ?>">
            <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Retry Notification</button>
          </form>
        <?php endif; ?>
      </div>
      <dl class="mod-form-grid mod-form-grid--3">
        <div><dt class="adm-label">Event</dt><dd><?php echo e($detail['event_key']); ?></dd></div>
        <div><dt class="adm-label">Channel</dt><dd><?php echo e($channels[$detail['channel']] ?? $detail['channel']); ?></dd></div>
        <div><dt class="adm-label">Recipient</dt><dd><?php echo e(ucfirst($detail['recipient_type']) . ($detail['recipient_name'] ? ' · ' . $detail['recipient_name'] : '')); ?></dd></div>
        <div><dt class="adm-label">Contact</dt><dd><?php echo e($detail['recipient_contact'] ?: '—'); ?></dd></div>
        <div><dt class="adm-label">Scheduled At</dt><dd><?php echo $detail['scheduled_at'] ? e(substr($detail['scheduled_at'], 0, 19) . ' UTC') : 'Immediate'; ?></dd></div>
        <div><dt class="adm-label">Sent At</dt><dd><?php echo $detail['sent_at'] ? e(substr($detail['sent_at'], 0, 19) . ' UTC') : 'Not sent'; ?></dd></div>
        <div><dt class="adm-label">Retries</dt><dd><?php echo (int) $detail['retry_count']; ?></dd></div>
        <div><dt class="adm-label">Failure Reason</dt><dd><?php echo e($detail['failure_reason'] ?: '—'); ?></dd></div>
      </dl>
      <?php if ($detail['subject'] !== ''): ?>
        <div><strong class="adm-label">Subject</strong><p><?php echo e($detail['subject']); ?></p></div>
      <?php endif; ?>
      <div>
        <strong class="adm-label">Rendered Message Preview</strong>
        <pre style="white-space:pre-wrap;overflow-wrap:anywhere;background:var(--adm-surface-subtle);padding:0.85rem;border-radius:8px;border:1px solid var(--adm-border-subtle);font-family:inherit;font-size:0.875rem;"><?php echo e($detail['rendered_body']); ?></pre>
      </div>
    </div></section>

    <section class="adm-card"><div class="adm-card__body mod-stack">
      <h2 class="adm-card__title">Delivery Attempts</h2>
      <?php if (empty($detail['attempts'])): ?>
        <p style="font-size:0.875rem;color:var(--adm-muted);">No delivery attempts recorded yet.</p>
      <?php else: ?>
        <div class="adm-table-wrap">
          <table class="adm-table">
            <thead><tr><th>#</th><th>Status</th><th>Response</th><th>Failure Reason</th><th>Attempted At (UTC)</th></tr></thead>
            <tbody>
              <?php foreach ($detail['attempts'] as $att): ?>
              <tr>
                <td><?php echo (int) $att['attempt_number']; ?></td>
                <td><span class="adm-badge adm-badge--<?php echo e($tones[$att['status']] ?? 'neutral'); ?>"><?php echo e(ucfirst($att['status'])); ?></span></td>
                <td><?php echo e($att['response_summary'] ?: '—'); ?></td>
                <td><?php echo e($att['failure_reason'] ?: '—'); ?></td>
                <td style="white-space:nowrap;"><?php echo e(substr($att['attempted_at'], 0, 19)); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div></section>
  <?php else: ?>
    <div class="mod-form-grid mod-form-grid--3">
      <div class="adm-card"><div class="adm-card__body"><span class="adm-label">Total Queued</span><div style="font-size:1.5rem;font-weight:800;"><?php echo (int) $summary['total']; ?></div></div></div>
      <div class="adm-card"><div class="adm-card__body"><span class="adm-label">Pending</span><div style="font-size:1.5rem;font-weight:800;"><?php echo (int) $summary['pending']; ?></div></div></div>
      <div class="adm-card"><div class="adm-card__body"><span class="adm-label">Accepted / Sent / Failed</span><div style="font-size:1.5rem;font-weight:800;"><?php echo (int) ($summary['accepted'] + $summary['sent']); ?> / <?php echo (int) $summary['failed']; ?></div></div></div>
    </div>

    <form class="adm-card" method="get"><div class="adm-card__body mod-form-grid mod-form-grid--3">
      <label class="adm-field"><span class="adm-label">Search</span>
        <input type="search" class="adm-input" name="q" value="<?php echo e($filters['q']); ?>" placeholder="Recipient, event, subject...">
      </label>
      <label class="adm-field"><span class="adm-label">Event</span>
        <select class="adm-input" name="event_key" data-searchable="true">
          <option value="">All Events</option>
          <?php foreach ($events as $ev): ?>
            <option value="<?php echo e($ev['event_key']); ?>" <?php echo $filters['event_key'] === $ev['event_key'] ? 'selected' : ''; ?>><?php echo e($ev['label']); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="adm-field"><span class="adm-label">Channel</span>
        <select class="adm-input" name="channel">
          <option value="">All Channels</option>
          <?php foreach ($channels as $k => $v): ?>
            <option value="<?php echo e($k); ?>" <?php echo $filters['channel'] === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="adm-field"><span class="adm-label">Recipient</span>
        <select class="adm-input" name="recipient_type">
          <option value="">All Recipients</option>
          <?php foreach ($recipients as $k => $v): ?>
            <option value="<?php echo e($k); ?>" <?php echo $filters['recipient_type'] === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="adm-field"><span class="adm-label">Status</span>
        <select class="adm-input" name="status">
          <option value="">All Statuses</option>
          <?php foreach ($statuses as $k => $v): ?>
            <option value="<?php echo e($k); ?>" <?php echo $filters['status'] === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="adm-field"><span class="adm-label">Date From</span>
        <input type="date" class="adm-input" name="date_from" value="<?php echo e($filters['date_from']); ?>">
      </label>
      <label class="adm-field"><span class="adm-label">Date To</span>
        <input type="date" class="adm-input" name="date_to" value="<?php echo e($filters['date_to']); ?>">
      </label>
      <div class="mod-form-actions">
        <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Filter</button>
        <a href="<?php echo e($pageUrl); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Clear</a>
      </div>
    </div></form>

    <?php if (!$list['rows']): ?>
      <div class="adm-card mod-empty"><strong>No notifications found.</strong><p style="font-size:0.84375rem;color:var(--adm-muted);margin-top:0.25rem;">Notifications appear here automatically as bookings, payments, invoices, and refunds are processed.</p></div>
    <?php else: ?>
      <div class="adm-card adm-table-wrap mod-desktop-view">
        <table class="adm-table">
          <thead><tr><th>ID</th><th>Event</th><th>Channel</th><th>Recipient</th><th>Status</th><th>Created (UTC)</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($list['rows'] as $row): ?>
            <tr>
              <td>#<?php echo (int) $row['id']; ?></td>
              <td><?php echo e($row['event_key']); ?></td>
              <td><?php echo e($channels[$row['channel']] ?? $row['channel']); ?></td>
              <td><?php echo e(ucfirst($row['recipient_type']) . ($row['recipient_name'] ? ' · ' . $row['recipient_name'] : '')); ?></td>
              <td><span class="adm-badge adm-badge--<?php echo e($tones[$row['status']] ?? 'neutral'); ?>"><?php echo e($statuses[$row['status']] ?? ucfirst($row['status'])); ?></span></td>
              <td style="white-space:nowrap;"><?php echo e(substr($row['created_at'], 0, 16)); ?></td>
              <td><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl . '?id=' . $row['id']); ?>">View</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="mod-mobile-view mod-stack">
        <?php foreach ($list['rows'] as $row): ?>
        <article class="adm-card"><div class="adm-card__body mod-stack">
          <div style="display:flex;justify-content:space-between;gap:0.5rem;">
            <strong><?php echo e($row['event_key']); ?></strong>
            <span class="adm-badge adm-badge--<?php echo e($tones[$row['status']] ?? 'neutral'); ?>"><?php echo e($statuses[$row['status']] ?? ucfirst($row['status'])); ?></span>
          </div>
          <p style="font-size:0.8125rem;color:var(--adm-muted);"><?php echo e(($channels[$row['channel']] ?? $row['channel']) . ' · ' . ucfirst($row['recipient_type']) . ($row['recipient_name'] ? ' · ' . $row['recipient_name'] : '')); ?></p>
          <div><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl . '?id=' . $row['id']); ?>">View Details</a></div>
        </div></article>
        <?php endforeach; ?>
      </div>
      <nav class="mod-pagination" aria-label="Notification pages">
        <span><?php echo (int) $list['total']; ?> notification(s) · Page <?php echo (int) $list['page']; ?> of <?php echo (int) $list['pages']; ?></span>
        <div class="mod-pagination__btns">
          <?php if ($list['page'] > 1): ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl . '?' . http_build_query($filters + ['size' => $list['size'], 'page' => $list['page'] - 1])); ?>">Previous</a><?php endif; ?>
          <?php if ($list['page'] < $list['pages']): ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl . '?' . http_build_query($filters + ['size' => $list['size'], 'page' => $list['page'] + 1])); ?>">Next</a><?php endif; ?>
        </div>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
