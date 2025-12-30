<?php

require __DIR__ . '/vendor/autoload.php';

use HtmlProtectBot\TelegramBot;

// Load environment variables
$bot_token = getenv('BOT_TOKEN') ?: '7977282715:AAGC9jzwshgAWitqmU0Ui0GSbSnANB34x9k';
$count_file = getenv('COUNT_FILE') ?: 'count.txt';
$upload_dir = getenv('UPLOAD_DIR') ?: 'uploads';
$output_dir = getenv('OUTPUT_DIR') ?: 'outputs';

// Initialize bot
$bot = new TelegramBot($bot_token, $count_file, $upload_dir, $output_dir);

// Start polling
$bot->startPolling();

?>
