<?php

namespace MM\Meros\EmailConnectors\App\Integrations;

use MM\Meros\Contracts\Features\Integrations\Integration;
use MM\Meros\Contracts\Features\Integrations\Concerns\UsesOAuth;

use MM\Meros\Contracts\Features\Integrations\Interfaces\Mailer;

class Microsoft365 extends Integration implements Mailer {
    use UsesOAuth;

    protected function configure(): void {
        $this->usePKCE();
        $this->useRefreshHeartbeat();

        $this->label('Microsoft 365 Email Connector');
        $this->description('Send email from a connected Microsoft 365 mailbox using Microsoft Graph.');
        $this->instructions(
            "This integration allows you to send email from a connected Microsoft 365 mailbox using Microsoft Graph.
            To work correctly, you need to have a Microsoft Entra app registration with the appropriate permissions. For help on
            setting up your app registration, refer to our <a href=\"https://docs.meros.com/integrations/microsoft-365\" target=\"_blank\">documentation</a>."
        );

        $this->clientIdLabel = 'Application (client) ID';
        $this->clientIdDescription = 'The client ID of your Microsoft Entra app registration.';
        $this->clientSecretLabel = 'Client Secret';
        $this->clientSecretDescription = 'The client secret value of your Microsoft Entra app registration.';

        $this->stringSetting('tenant_id', 'Directory (tenant) ID', 'The tenant ID of your Microsoft Entra organization.', 'text', ['required' => true]);
    }
    
    public function prefersHTML(): bool {
        return false;
    }

    protected function getAuthorizationUrl(): string {
        return $this->identityEndpoint('authorize');
    }

    /**
     * Returns the delegated permissions needed to send mail.
     *
     * @return array<string>
     */
    protected function authorizationScopes(): array {
        return ['https://graph.microsoft.com/Mail.Send', 'offline_access'];
    }

    /**
     * Returns the token request endpoint URL.
     *
     * @return string
     */
    protected function getTokenRequestEndpoint(): string {
        return $this->identityEndpoint('token');
    }

    /**
     * Submit a message from the connected mailbox. Acceptance does not guarantee delivery.
     *
     * @param array<string> $to
     * @param string  $subject
     * @param string  $body
     * @param array<string> $cc
     * @param array<string> $bcc
     * @param boolean $html
     *
     * @return boolean
     */
    public function sendMail(
        array $to,
        string $subject,
        string $body,
        array $cc = [],
        array $bcc = [],
        bool $html = false
    ): bool {
        if ($to === []) {
            $this->logError('No recipients', 'At least one recipient is required.');
            return false;
        }

        $recipients = [];
        foreach (['toRecipients' => $to, 'ccRecipients' => $cc, 'bccRecipients' => $bcc] as $key => $addresses) {
            $recipients[$key] = [];
            foreach ($addresses as $address) {
                if (!is_string($address) || filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
                    $this->logError('Invalid recipient', 'An email address in ' . $key . ' is not valid.');
                    return false;
                }

                $recipients[$key][] = ['emailAddress' => ['address' => $address]];
            }
        }

        if (!$this->ready()) {
            $this->logError('Integration not ready', 'Microsoft 365 is disabled or is missing an active connection or required configuration.');
            return false;
        }

        $token = $this->getAccessToken();
        if ($token === null || $token === '') {
            $this->logError('No access token', 'No Microsoft 365 access token is available.');
            return false;
        }

        $payload = [
            'message' => [
                'subject' => $subject,
                'body' => [
                    'contentType' => $html ? 'HTML' : 'Text',
                    'content' => $body,
                ],
                'toRecipients' => $recipients['toRecipients'],
            ],
        ];

        foreach (['ccRecipients', 'bccRecipients'] as $key) {
            if ($recipients[$key] !== []) {
                $payload['message'][$key] = $recipients[$key];
            }
        }

        $request = $this->mailRequest($payload['message']);
        if ($request === null) {
            return false;
        }

        $send = fn (string $accessToken) => $this->httpClient()->send([
            'method' => 'POST',
            'url' => $request['url'],
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
                'Accept' => 'application/json',
            ],
            'format' => 'json',
            'payload' => $request['payload'],
        ]);

        $response = $send($token);
        if ($response->status() === 401) {
            $token = $this->refreshToken($token);
            if ($token === null || $token === '') {
                $this->logError('Access token refresh failed', 'Microsoft 365 access token refresh failed; the message was not sent.');
                return false;
            }
            $response = $send($token);
        }

        if ($response->status() !== 202) {
            $error = $response->json('error.code');
            $detail = is_string($error) && $error !== '' ? ' (' . $error . ')' : '';
            $this->logError('Message rejected', 'Microsoft Graph rejected the message. HTTP ' . $response->status() . $detail . '.');
            return false;
        }

        return true;
    }

    protected function mailRequest(array $message): ?array {
        return [
            'url' => 'https://graph.microsoft.com/v1.0/me/sendMail',
            'payload' => ['message' => $message],
        ];
    }

    /**
     * Returns the Microsoft identity endpoint URL for the given action.
     *
     * @param string|null $action
     *
     * @return string
     */
    private function identityEndpoint(string $action): ?string {
        $tenantId = $this->settings('tenant_id', true);
        if (!is_string($tenantId) || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $tenantId)) {
            $this->logError('Invalid tenant ID', 'A valid Microsoft Entra tenant ID is required.');
            return null;
        }

        return 'https://login.microsoftonline.com/' . $tenantId . '/oauth2/v2.0/' . $action;
    }
}
