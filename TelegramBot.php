<?php

namespace HtmlProtectBot;

use GuzzleHttp\Client;

class TelegramBot
{
    private $token;
    private $api_url = "https://api.telegram.org/bot";
    private $client;
    private $count_file;
    private $upload_dir;
    private $output_dir;
    private $user_states = array();

    public function __construct($token, $count_file = "count.txt", $upload_dir = "uploads", $output_dir = "outputs")
    {
        $this->token = $token;
        $this->count_file = $count_file;
        $this->upload_dir = $upload_dir;
        $this->output_dir = $output_dir;
        $this->client = new Client();

        // Create directories if they don't exist
        if (!is_dir($this->upload_dir)) mkdir($this->upload_dir, 0755, true);
        if (!is_dir($this->output_dir)) mkdir($this->output_dir, 0755, true);
    }

    /**
     * Get next ID from counter file
     */
    public function nextId()
    {
        if (!file_exists($this->count_file)) {
            file_put_contents($this->count_file, "1");
            return 1;
        }
        $n = (int)file_get_contents($this->count_file);
        file_put_contents($this->count_file, (string)($n + 1));
        return $n;
    }

    /**
     * Send message to Telegram
     */
    public function sendMessage($chat_id, $text, $reply_markup = null)
    {
        $params = array(
            "chat_id" => $chat_id,
            "text" => $text,
            "parse_mode" => "HTML"
        );

        if ($reply_markup) {
            $params["reply_markup"] = json_encode($reply_markup);
        }

        try {
            $response = $this->client->post(
                $this->api_url . $this->token . "/sendMessage",
                array("form_params" => $params)
            );
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            echo "Error: " . $e->getMessage() . "\n";
            return null;
        }
    }

    /**
     * Send document to Telegram
     */
    public function sendDocument($chat_id, $file_path, $caption = null)
    {
        try {
            $multipart = array(
                array(
                    "name" => "chat_id",
                    "contents" => $chat_id
                ),
                array(
                    "name" => "document",
                    "contents" => fopen($file_path, "r"),
                    "filename" => basename($file_path)
                )
            );

            if ($caption) {
                $multipart[] = array(
                    "name" => "caption",
                    "contents" => $caption
                );
            }

            $response = $this->client->post(
                $this->api_url . $this->token . "/sendDocument",
                array("multipart" => $multipart)
            );
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            echo "Error: " . $e->getMessage() . "\n";
            return null;
        }
    }

    /**
     * Edit message text
     */
    public function editMessageText($chat_id, $message_id, $text, $reply_markup = null)
    {
        $params = array(
            "chat_id" => $chat_id,
            "message_id" => $message_id,
            "text" => $text,
            "parse_mode" => "HTML"
        );

        if ($reply_markup) {
            $params["reply_markup"] = json_encode($reply_markup);
        }

        try {
            $response = $this->client->post(
                $this->api_url . $this->token . "/editMessageText",
                array("form_params" => $params)
            );
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            echo "Error: " . $e->getMessage() . "\n";
            return null;
        }
    }

    /**
     * Answer callback query
     */
    public function answerCallbackQuery($callback_query_id, $text = null, $show_alert = false)
    {
        $params = array(
            "callback_query_id" => $callback_query_id,
            "show_alert" => $show_alert ? "true" : "false"
        );

        if ($text) {
            $params["text"] = $text;
        }

        try {
            $response = $this->client->post(
                $this->api_url . $this->token . "/answerCallbackQuery",
                array("form_params" => $params)
            );
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            echo "Error: " . $e->getMessage() . "\n";
            return null;
        }
    }

    /**
     * Get file from Telegram
     */
    public function getFile($file_id)
    {
        try {
            $response = $this->client->post(
                $this->api_url . $this->token . "/getFile",
                array("form_params" => array("file_id" => $file_id))
            );
            $data = json_decode($response->getBody(), true);
            if ($data["ok"]) {
                return $data["result"]["file_path"];
            }
            return null;
        } catch (\Exception $e) {
            echo "Error: " . $e->getMessage() . "\n";
            return null;
        }
    }

    /**
     * Download file from Telegram
     */
    public function downloadFile($file_path, $local_path)
    {
        try {
            $url = "https://api.telegram.org/file/bot" . $this->token . "/" . $file_path;
            $response = $this->client->get($url);
            file_put_contents($local_path, $response->getBody());
            return true;
        } catch (\Exception $e) {
            echo "Error: " . $e->getMessage() . "\n";
            return false;
        }
    }

    /**
     * Get updates from Telegram
     */
    public function getUpdates($offset = 0, $timeout = 30)
    {
        try {
            $response = $this->client->post(
                $this->api_url . $this->token . "/getUpdates",
                array("form_params" => array("offset" => $offset, "timeout" => $timeout))
            );
            $data = json_decode($response->getBody(), true);
            if ($data["ok"]) {
                return $data["result"];
            }
            return array();
        } catch (\Exception $e) {
            echo "Error: " . $e->getMessage() . "\n";
            return array();
        }
    }

    /**
     * Handle /start command
     */
    public function handleStart($chat_id)
    {
        $reply_markup = array(
            "inline_keyboard" => array(
                array(
                    array(
                        "text" => "🔐 Protect HTML",
                        "callback_data" => "protect"
                    )
                )
            )
        );

        $this->sendMessage(
            $chat_id,
            "🏠 Home\n\nএক ক্লিকে HTML Protect\n\nCredit By @BDALAMINHACKER",
            $reply_markup
        );
    }

    /**
     * Handle callback query
     */
    public function handleCallback($callback_query_id, $chat_id, $data, $message_id)
    {
        $this->answerCallbackQuery($callback_query_id);

        if ($data === "protect") {
            $this->user_states[$chat_id] = "protect";
            $this->sendMessage($chat_id, "📄 send your html\n\nCredit By @BDALAMINHACKER");
        }
    }

    /**
     * Handle file upload
     */
    public function handleDocument($chat_id, $file_id)
    {
        if (!isset($this->user_states[$chat_id]) || $this->user_states[$chat_id] !== "protect") {
            return;
        }

        // Send processing message
        $this->sendMessage($chat_id, "⏳ Processing your file, please wait...");

        // Get file path
        $file_path = $this->getFile($file_id);
        if (!$file_path) {
            $this->sendMessage($chat_id, "❌ Error: Could not download file");
            return;
        }

        // Download file
        $input_file = $this->upload_dir . "/input.html";
        if (!$this->downloadFile($file_path, $input_file)) {
            $this->sendMessage($chat_id, "❌ Error: Could not save file");
            return;
        }

        // Read HTML
        $html = file_get_contents($input_file);

        // Protect HTML
        $protected = HtmlProtector::protectHtml($html);

        // Save protected HTML
        $output_file = $this->output_dir . "/protected_" . $this->nextId() . ".html";
        file_put_contents($output_file, $protected);

        // Send protected file
        $this->sendDocument(
            $chat_id,
            $output_file,
            "✅ HTML Protected (Max Security)\n\nCredit By @BDALAMINHACKER"
        );

        // Cleanup
        if (file_exists($input_file)) unlink($input_file);
        if (file_exists($output_file)) unlink($output_file);

        // Clear user state
        unset($this->user_states[$chat_id]);
    }

    /**
     * Start polling
     */
    public function startPolling()
    {
        $offset = 0;
        echo "🤖 HTML Protect Bot Running (Polling mode)\n";

        while (true) {
            $updates = $this->getUpdates($offset, 30);

            if (count($updates) > 0) {
                foreach ($updates as $update) {
                    $update_id = $update["update_id"];
                    $offset = $update_id + 1;

                    // Handle /start command
                    if (isset($update["message"]["text"]) && $update["message"]["text"] === "/start") {
                        $this->handleStart($update["message"]["chat"]["id"]);
                    }
                    // Handle callback query
                    elseif (isset($update["callback_query"])) {
                        $this->handleCallback(
                            $update["callback_query"]["id"],
                            $update["callback_query"]["message"]["chat"]["id"],
                            $update["callback_query"]["data"],
                            $update["callback_query"]["message"]["message_id"]
                        );
                    }
                    // Handle document
                    elseif (isset($update["message"]["document"])) {
                        $this->handleDocument(
                            $update["message"]["chat"]["id"],
                            $update["message"]["document"]["file_id"]
                        );
                    }
                }
            }

            sleep(1);
        }
    }
}
?>
