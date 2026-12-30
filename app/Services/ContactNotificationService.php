<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ContactNotificationService
{
    private string $url;
    private string $token;

    public function __construct()
    {
        $this->url   = rtrim(config('services.contact.url', ''), '/');
        $this->token = config('services.contact.token', '');
    }

    /**
     * Envoyer une notification via le contact_service
     * Le contact_service applique la config (mail/WA) du service emetteur
     */
    public function envoyer(
        string $serviceSlug,
        string $email,
        ?string $whatsapp,
        string $sujet,
        string $contenu,
        ?int $userId = null
    ): bool {
        if (! $this->url || ! $this->token) {
            // Fallback : envoyer directement par mail si contact_service non configure
            try {
                \Illuminate\Support\Facades\Mail::raw($contenu, function ($m) use ($email, $sujet) {
                    $m->to($email)->subject($sujet);
                });
            } catch (\Exception $e) {
                Log::error("ContactNotificationService fallback mail: {$e->getMessage()}");
            }
            return false;
        }

        try {
            $response = Http::withHeaders(['X-Interne-Token' => $this->token])
                ->timeout(10)
                ->post("{$this->url}/api/interne/notifier", [
                    'service_slug' => $serviceSlug,
                    'email'        => $email,
                    'whatsapp'     => $whatsapp,
                    'sujet'        => $sujet,
                    'contenu'      => $contenu,
                    'user_id'      => $userId,
                ]);

            return $response->successful();

        } catch (\Exception $e) {
            Log::error("ContactNotificationService: {$e->getMessage()}");
            // Fallback mail direct si contact_service injoignable
            try {
                \Illuminate\Support\Facades\Mail::raw($contenu, function ($m) use ($email, $sujet) {
                    $m->to($email)->subject($sujet);
                });
            } catch (\Exception $e2) {
                Log::error("Fallback mail aussi echoue: {$e2->getMessage()}");
            }
            return false;
        }
    }
}
