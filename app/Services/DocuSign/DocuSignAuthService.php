<?php

namespace App\Services\DocuSign;

use DocuSign\eSign\Client\ApiClient;
use DocuSign\eSign\Configuration;
use Illuminate\Support\Facades\Cache;

class DocuSignAuthService
{
    public function getApiClient(): ApiClient
    {
        $accessToken = $this->getAccessToken();

        $config = new Configuration();
        $config->setHost(config('docusign.base_uri'));
        $config->addDefaultHeader('Authorization', 'Bearer ' . $accessToken);

        return new ApiClient($config);
    }

    private function getAccessToken(): string
    {
        // Cacheamos el token por 55 minutos (expira en 60)
        // Así no pedimos un token nuevo en cada request
        return Cache::remember('docusign_token', 55 * 60, function () {
            return $this->solicitarToken();
        });
    }

    private function solicitarToken(): string
    {
        $privateKeyPath = storage_path('app/' . config('docusign.private_key_path'));

        if (!file_exists($privateKeyPath)) {
            throw new \RuntimeException(
                'Llave privada de DocuSign no encontrada en: ' . $privateKeyPath
            );
        }

        $apiClient = new ApiClient();
        $response = $apiClient->requestJWTUserToken(
            config('docusign.integration_key'),
            config('docusign.user_id'),
            file_get_contents($privateKeyPath),
            ['signature'],
            config('docusign.token_expiration', 3600)
        );

        return $response[0]->getAccessToken();
    }
}
