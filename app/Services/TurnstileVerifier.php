<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class TurnstileVerifier
{
    public function verify(mixed $token, string $action = 'report_submit'): void
    {
        if (! is_string($token) || $token === '' || strlen($token) > 2048) {
            $this->reject();
        }
        $config = config('turnstile');
        if (empty($config['secret_key']) || empty($config['site_key']) || empty($config['hostnames'])) {
            $this->reject('Verification is temporarily unavailable. Your entries are preserved. Please try again later.');
        }
        try {
            $response = Http::asForm()->connectTimeout($config['connect_timeout'])->timeout($config['timeout'])
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $config['secret_key'], 'response' => $token,
                ]);
            $result = $response->json();
        } catch (\Throwable) {
            $this->reject('Verification could not connect. Your entries are preserved. Please try again.');
        }
        $hostname = is_array($result) ? ($result['hostname'] ?? null) : null;
        $hostnameOk = is_array($result) && in_array($hostname, $config['hostnames'], true);
        // Cloudflare's public test keys succeed with hostname example.com and omit action.
        $testKeyPass = $hostnameOk && $hostname === 'example.com' && is_array($result) && ! array_key_exists('action', $result);
        $actionOk = is_array($result) && (($result['action'] ?? null) === $action || $testKeyPass);
        if (! $response->successful() || ! is_array($result) || ($result['success'] ?? null) !== true
            || ! $hostnameOk
            || ! $actionOk) {
            $this->reject();
        }
    }

    private function reject(string $message = 'Please complete a fresh verification and try again.'): never
    {
        throw ValidationException::withMessages(['turnstileToken' => $message]);
    }
}