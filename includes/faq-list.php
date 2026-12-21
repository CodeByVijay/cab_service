<div class="faq-accordion">
  <?php foreach ($faq_items as $faq): ?>
    <details class="faq-item" name="booking-faq">
      <summary class="faq-trigger">
        <span><?php echo e($faq['question']); ?></span>
        <span class="faq-icon" aria-hidden="true"></span>
      </summary>
      <div class="faq-answer"><p><?php echo e($faq['answer']); ?></p></div>
    </details>
  <?php endforeach; ?>
</div>
