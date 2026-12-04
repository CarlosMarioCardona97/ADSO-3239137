<?php

/** Minimal HTTP client for the Archive API. The tools only talk through the API, never through SQL (T-21). */
final class ApiClient
{
    private ?string $token = null;

    public function __construct(private readonly string $baseUrl) {}

    /** Waits for the API to answer and logs in; migrations may still be running. */
    public function login(string $username, string $password, int $attempts = 60): void
    {
        for ($try = 1; $try <= $attempts; $try++) {
            try {
                [$status, $body] = $this->request('POST', '/auth/login', compact('username', 'password'));
                if ($status === 200) {
                    $this->token = $body['access_token'];

                    return;
                }
                if ($status === 401) {
                    // The API startup creates the admin: it may be missing in the first seconds.
                    if ($try >= 20) {
                        throw new RuntimeException('Credenciales rechazadas: revise ADMIN_USERNAME y ADMIN_PASSWORD.');
                    }
                }
            } catch (ApiUnavailable) {
                // The API does not accept connections yet.
            }
            sleep(1);
        }
        throw new RuntimeException("La API {$this->baseUrl} no respondió a tiempo.");
    }

    /** Sends the request and requires the expected status. */
    public function expect(int $expected, string $method, string $path, ?array $json = null): array
    {
        [$status, $body] = $this->request($method, $path, $json);
        if ($status !== $expected) {
            $code = $body['code'] ?? 'SIN_CODIGO';
            throw new RuntimeException("{$method} {$path}: se esperaba {$expected} y llegó {$status} ({$code}).");
        }

        return $body;
    }

    /** @return array{0: int, 1: array<mixed>} */
    public function request(string $method, string $path, ?array $json = null): array
    {
        $handle = $this->handle($method, $path, $json);
        $raw = curl_exec($handle);
        if ($raw === false) {
            throw new ApiUnavailable(curl_error($handle));
        }

        return [(int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE), json_decode((string) $raw, true) ?? []];
    }

    /** Prepares a request without running it, so several can be launched at once with curl_multi. */
    public function handle(string $method, string $path, ?array $json = null): CurlHandle
    {
        $headers = ['Accept: application/json', 'Content-Type: application/json'];
        if ($this->token !== null) {
            $headers[] = 'Authorization: Bearer '.$this->token;
        }
        $handle = curl_init($this->baseUrl.$path);
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 30,
        ]);
        if ($json !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, json_encode($json, JSON_UNESCAPED_UNICODE));
        }

        return $handle;
    }
}

final class ApiUnavailable extends RuntimeException {}

/** Reads a required environment variable. */
function requiredEnv(string $name): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        fwrite(STDERR, "Falta la variable de entorno {$name}.\n");
        exit(1);
    }

    return $value;
}
