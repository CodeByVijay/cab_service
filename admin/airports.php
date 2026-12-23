<?php

$b2Module = ($_GET['tab'] ?? '') === 'terminals' ? 'terminals' : 'airports';
require __DIR__ . '/includes/b2/page.php';
