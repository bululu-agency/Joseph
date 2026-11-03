<?php
/**
 * Root shim for shared hosts that cannot set public/ as the document root.
 * It simply hands the request to public/index.php, which does the real work.
 */
require __DIR__ . '/public/index.php';
