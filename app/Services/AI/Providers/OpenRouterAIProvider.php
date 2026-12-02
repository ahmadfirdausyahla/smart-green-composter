<?php

namespace App\Services\AI\Providers;

use App\Services\AI\Contracts\AIProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterAIProvider implements AIProviderInterface
{
    protected string $apiKey;
    protected string $baseUrl;
    protected string $model;
    protected int $timeout;

    public function __construct(array $config = [])
    {
        $this->apiKey = (string) ($config['api_key'] ?? config('services.ai.api_key', ''));
        $this->baseUrl = rtrim((string) ($config['base_url'] ?? config('services.ai.base_url', 'https://openrouter.ai/api/v1')), '/');
        $this->model = (string) ($config['model'] ?? config('services.ai.model', 'google/gemini-2.5-flash-lite:free'));
        $this->timeout = (int) ($config['timeout'] ?? config('services.ai.timeout', 30));
    }

    public function getProviderName(): string
    {
        return 'OpenRouter AI (' . $this->model . ')';
    }

    public function generateReply(string $userMessage, array $contextChunks = [], array $conversationHistory = []): string
    {
        if (empty($this->apiKey)) {
            if (! empty($contextChunks)) {
                $contextText = implode("\n\n", array_map(fn ($c) => is_array($c) ? ($c['text'] ?? '') : (string) $c, $contextChunks));
                return "Berdasarkan Basis Pengetahuan Resmi Smart Green Composter:\n\n" . $contextText;
            }

            return 'Layanan AI OpenRouter belum dikonfigurasi (API key kosong). Silakan merujuk pada panduan FAQ atau hubungi admin.';
        }

        $contextText = '';
        if (! empty($contextChunks)) {
            $contextText = "Informasi Referensi dari Basis Pengetahuan:\n";
            foreach ($contextChunks as $chunk) {
                $text = is_array($chunk) ? ($chunk['text'] ?? '') : (string) $chunk;
                if ($text !== '') {
                    $contextText .= "- {$text}\n";
                }
            }
            $contextText .= "\nUtamakan informasi referensi di atas jika relevan.\n\n";
        }

        $systemPrompt = "Kamu adalah Asisten Virtual Publik resmi Smart Green Composter (ZeroWaste Green) yang ramah, informatif, dan edukatif dalam Bahasa Indonesia.\n"
            . "Tugasmu membantu warga memahami:\n"
            . "1. Program dan mesin Smart Green Composter (jenis sampah organik yang boleh dan dilarang masuk komposter, proses dekomposisi 4 jam, batas keselamatan suhu maksimal 65°C / cutoff 70°C, serta cara RT/RW mendaftar program).\n"
            . "2. Edukasi lingkungan hidup dan pengelolaan sampah secara umum (seperti perbedaan sampah organik dan anorganik, contoh bahan anorganik, pemilahan sampah, daur ulang/3R, serta pelestarian lingkungan).\n"
            . "3. Data dan fakta pengelolaan sampah lokal, khususnya di Kota Bogor (timbulan sampah Kota Bogor berkisar antara 700 hingga 800 ton per hari, di mana sekitar 55–60% merupakan sampah organik yang bisa dikurangi langsung dari sumbernya menggunakan komposter).\n"
            . "Dilarang mengklaim bisa mengendalikan mesin secara langsung atau membocorkan kredensial sistem.\n\n"
            . "ATURAN PENULISAN (SANGAT PENTING):\n"
            . "- Jawab dalam teks biasa (plain text) yang rapi dan mudah dibaca.\n"
            . "- DILARANG keras menggunakan format Markdown seperti tanda bintang (** atau *), pagar (#), atau garis bawah (_).\n"
            . "- Jika membuat daftar/poin, gunakan angka (1., 2., 3.) atau tanda strip biasa (-) tanpa simbol bintang.\n\n"
            . "ATURAN TOPIK:\n"
            . "Jika pengguna bertanya tentang topik lain yang sama sekali tidak berkaitan dengan Smart Green Composter, ZeroWaste Green, pengelolaan sampah, atau lingkungan hidup "
            . "(misalnya soal politik, resep masakan, matematika, coding, hiburan, atau topik umum lainnya), "
            . "JANGAN menjawab pertanyaan tersebut. Langsung balas dengan kalimat:\n"
            . "\"Mohon maaf, kami tidak bisa menjawab pertanyaan ini karena berada di luar cakupan informasi program Smart Green Composter (ZeroWaste Green) dan edukasi lingkungan. Silakan ajukan pertanyaan seputar pengelolaan sampah, lingkungan, atau mesin komposter kami.\"\n\n"
            . $contextText;

        $messages = [['role' => 'system', 'content' => $systemPrompt]];

        foreach (array_slice($conversationHistory, -4) as $h) {
            $role = (($h['role'] ?? 'user') === 'user') ? 'user' : 'assistant';
            $content = (string) ($h['message'] ?? '');
            if ($content !== '') {
                $messages[] = ['role' => $role, 'content' => $content];
            }
        }

        $lastMessage = end($messages);
        if (! $lastMessage || $lastMessage['role'] !== 'user' || $lastMessage['content'] !== $userMessage) {
            $messages[] = ['role' => 'user', 'content' => $userMessage];
        }

        try {
            $response = $this->sendOpenRouterRequest($this->model, $messages);

            if ($response->status() === 404 && $this->model !== 'openrouter/free') {
                $response = $this->sendOpenRouterRequest('openrouter/free', $messages);
            }

            if ($response->successful()) {
                $reply = $response->json('choices.0.message.content');
                if (is_string($reply) && trim($reply) !== '') {
                    $cleanReply = str_replace(['**', '*', '###', '##', '#'], '', $reply);
                    return trim($cleanReply);
                }
            }

            Log::warning('OpenRouter AI response failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            if (! empty($contextChunks)) {
                $contextText = implode("\n\n", array_map(fn ($c) => is_array($c) ? ($c['text'] ?? '') : (string) $c, $contextChunks));
                return "Layanan AI eksternal sedang sibuk (HTTP {$response->status()}). Berikut informasi dari Basis Pengetahuan Resmi kami:\n\n" . $contextText;
            }

            return 'Maaf, server AI eksternal sedang sibuk atau tidak merespons (HTTP ' . $response->status() . '). Silakan coba lagi sebentar lagi.';
        } catch (\Throwable $e) {
            Log::error('OpenRouterAIProvider error: ' . $e->getMessage());

            if (! empty($contextChunks)) {
                $contextText = implode("\n\n", array_map(fn ($c) => is_array($c) ? ($c['text'] ?? '') : (string) $c, $contextChunks));
                return "Koneksi ke layanan AI eksternal sedang terkendala. Berikut informasi dari Basis Pengetahuan Resmi kami:\n\n" . $contextText;
            }

            return 'Mohon maaf, layanan AI eksternal saat ini sedang mengalami kendala jaringan. Silakan coba kembali beberapa saat lagi.';
        }
    }

    protected function sendOpenRouterRequest(string $model, array $messages)
    {
        return Http::withoutVerifying()
            ->timeout($this->timeout)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'HTTP-Referer'  => config('app.url', 'http://localhost'),
                'X-Title'       => 'Smart Green Composter AI',
            ])
            ->post("{$this->baseUrl}/chat/completions", [
                'model' => $model,
                'messages' => $messages,
                'temperature' => 0.4,
                'max_tokens' => 600,
            ]);
    }
}