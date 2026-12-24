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
<?php if ($faq_items && in_array($current_script,['index.php','faq.php'],true)): ?>
<script type="application/ld+json"><?php echo json_encode([
    '@context'=>'https://schema.org','@type'=>'FAQPage','mainEntity'=>array_map(static function (array $faq): array {
        return ['@type'=>'Question','name'=>$faq['question'],'acceptedAnswer'=>['@type'=>'Answer','text'=>$faq['answer']]];
    },$faq_items),
],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR); ?></script>
<?php endif; ?>
