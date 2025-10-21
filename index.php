<?php
require_once 'vendor/autoload.php';
require_once 'config.php';
require_once 'functions.php';

use TelegramBot\Api\BotApi;
use TelegramBot\Api\Types\Update;

$bot = new BotApi(BOT_TOKEN);
$content = file_get_contents("php://input");
$update = json_decode($content, true);

if (!$update) exit;

$message = $update['message'] ?? null;
$callback = $update['callback_query'] ?? null;

$userId = $message['from']['id'] ?? $callback['from']['id'] ?? null;
$chatId = $message['chat']['id'] ?? $callback['message']['chat']['id'] ?? null;
$text = $message['text'] ?? $callback['data'] ?? '';

$stepFile = __DIR__ . "/sessions/{$userId}.step";
@mkdir(__DIR__ . "/sessions");

function setStep($userId, $step) {
    global $stepFile;
    file_put_contents($stepFile, $step);
}

function getStep($userId) {
    global $stepFile;
    return file_exists($stepFile) ? trim(file_get_contents($stepFile)) : null;
}

function clearStep($userId) {
    global $stepFile;
    if (file_exists($stepFile)) unlink($stepFile);
}

if ($text === "/start") {
    $keyboard = [
        'inline_keyboard' => [[['text' => "🚀 Start", 'callback_data' => 'start_verification']]]
    ];
    $bot->sendMessage($chatId, "👋 Welcome! Click the button to proceed.", null, false, null, json_encode($keyboard));
    exit;
}

if ($callback && $text === "start_verification") {
    $keyboard = [
        'inline_keyboard' => [[
            ['text' => "✅ Yes", 'callback_data' => 'guest_yes'],
            ['text' => "❌ No", 'callback_data' => 'guest_no']
        ]]
    ];
    $bot->sendMessage($chatId, "Start Now!", null, false, null, json_encode($keyboard));
    exit;
}

if ($callback && $text === "guest_no") {
    $bot->sendMessage($chatId, "❌ Access denied.");
    exit;
}

if ($callback && $text === "guest_yes") {
    $question = getSecurityQuestion();
    setStep($userId, "awaiting_answer");
    $bot->sendMessage($chatId, "🔐 Security Question:\n" . $question);
    exit;
}

if (getStep($userId) === "awaiting_answer") {
    if (checkSecurityAnswer($text)) {
        setStep($userId, "verified_" . time());
        $bot->sendMessage($chatId, "✅ Verified! Send student name or register number:");
    } else {
        $bot->sendMessage($chatId, "❌ Wrong answer. Try again.");
    }
    exit;
}

$step = getStep($userId);
if (strpos($step, "verified_") === 0) {
    $time = (int) explode("_", $step)[1];
    if (time() - $time > 1800 && !isAdmin($userId)) {
        clearStep($userId);
        $bot->sendMessage($chatId, "⏱️ Session expired. Use /start again.");
        exit;
    }
    $result = findStudentData($text, isAdmin($userId));
    $bot->sendMessage($chatId, $result);
    exit;
}