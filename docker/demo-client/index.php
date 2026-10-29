<?php

/**
 * Minimal OpenID Connect relying party used to demo the SSO server.
 *
 * Authorization Code + PKCE, ID token signature verification against the
 * provider's JWKS, userinfo, refresh, and RP-initiated logout. No dependencies.
 */

declare(strict_types=1);

session_start();

$config = [
    'issuer' => rtrim((string) getenv('OIDC_ISSUER'), '/'),
    // Server-to-server calls go over the Docker network; the browser uses the public issuer URL.
    'internal_url' => rtrim((string) (getenv('OIDC_INTERNAL_URL') ?: getenv('OIDC_ISSUER')), '/'),
    'client_id' => (string) getenv('OIDC_CLIENT_ID'),
    'client_secret' => (string) getenv('OIDC_CLIENT_SECRET'),
    'redirect_uri' => (string) getenv('OIDC_REDIRECT_URI'),
    'app_url' => rtrim((string) getenv('APP_URL'), '/'),
    'scope' => 'openid profile email roles groups offline_access',
];

function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string
{
    return (string) base64_decode(strtr($data, '-_', '+/').str_repeat('=', (4 - strlen($data) % 4) % 4));
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES);
}

function redirect(string $url): never
{
    header('Location: '.$url);
    exit;
}

/**
 * @return array<string, mixed>
 */
function http_json(string $method, string $url, array $form = [], array $headers = []): array
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => ['Accept: application/json', ...$headers],
        CURLOPT_TIMEOUT => 10,
    ]);

    if ($form !== []) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($form));
    }

    $body = (string) curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $decoded = json_decode($body, true);

    if ($status >= 400 || ! is_array($decoded)) {
        throw new RuntimeException("{$method} {$url} failed ({$status}): {$body}");
    }

    return $decoded;
}

/**
 * Convert an RSA JWK into a PEM public key (DER SubjectPublicKeyInfo).
 *
 * @param  array{n: string, e: string}  $jwk
 */
function jwk_to_pem(array $jwk): string
{
    $length = static function (int $length): string {
        if ($length < 0x80) {
            return chr($length);
        }

        $bytes = ltrim(pack('N', $length), "\0");

        return chr(0x80 | strlen($bytes)).$bytes;
    };
    $integer = static function (string $value) use ($length): string {
        $value = ltrim($value, "\0");

        if (ord($value[0]) > 0x7F) {
            $value = "\0".$value;
        }

        return "\x02".$length(strlen($value)).$value;
    };
    $sequence = static fn (string $value): string => "\x30".$length(strlen($value)).$value;

    $rsaPublicKey = $sequence($integer(base64url_decode($jwk['n'])).$integer(base64url_decode($jwk['e'])));
    $algorithm = $sequence("\x06\x09\x2A\x86\x48\x86\xF7\x0D\x01\x01\x01\x05\x00");
    $bitString = "\x03".$length(strlen($rsaPublicKey) + 1)."\0".$rsaPublicKey;

    return "-----BEGIN PUBLIC KEY-----\n"
        .chunk_split(base64_encode($sequence($algorithm.$bitString)), 64, "\n")
        ."-----END PUBLIC KEY-----\n";
}

/**
 * Verify the ID token signature and standard claims, returning its payload.
 *
 * @return array<string, mixed>
 */
function verify_id_token(string $jwt, array $config, ?string $expectedNonce): array
{
    [$encodedHeader, $encodedPayload, $encodedSignature] = explode('.', $jwt) + ['', '', ''];
    $header = json_decode(base64url_decode($encodedHeader), true);
    $payload = json_decode(base64url_decode($encodedPayload), true);

    if (($header['alg'] ?? null) !== 'RS256') {
        throw new RuntimeException('Unexpected ID token algorithm.');
    }

    $jwks = http_json('GET', $config['internal_url'].'/oauth/jwks');
    $jwk = current(array_filter($jwks['keys'], fn (array $key) => $key['kid'] === ($header['kid'] ?? null)));

    if ($jwk === false) {
        throw new RuntimeException('No JWKS key matches the ID token "kid".');
    }

    $verified = openssl_verify(
        $encodedHeader.'.'.$encodedPayload,
        base64url_decode($encodedSignature),
        jwk_to_pem($jwk),
        OPENSSL_ALGO_SHA256,
    );

    $audience = (array) ($payload['aud'] ?? []);

    return match (true) {
        $verified !== 1 => throw new RuntimeException('Invalid ID token signature.'),
        ($payload['iss'] ?? null) !== $config['issuer'] => throw new RuntimeException('Unexpected issuer.'),
        ! in_array($config['client_id'], $audience, true) => throw new RuntimeException('Unexpected audience.'),
        ($payload['exp'] ?? 0) < time() => throw new RuntimeException('ID token expired.'),
        $expectedNonce !== null && ($payload['nonce'] ?? null) !== $expectedNonce => throw new RuntimeException('Nonce mismatch.'),
        default => $payload,
    };
}

function store_tokens(array $tokens, array $config, ?string $nonce): void
{
    $_SESSION['tokens'] = $tokens + ($_SESSION['tokens'] ?? []);
    $_SESSION['claims'] = verify_id_token($tokens['id_token'], $config, $nonce);
    $_SESSION['userinfo'] = http_json('GET', $config['internal_url'].'/oauth/userinfo', [], [
        'Authorization: Bearer '.$tokens['access_token'],
    ]);
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$error = null;

try {
    switch ($path) {
        case '/login':
            $_SESSION['oauth'] = [
                'state' => base64url_encode(random_bytes(16)),
                'nonce' => base64url_encode(random_bytes(16)),
                'verifier' => base64url_encode(random_bytes(48)),
            ];

            redirect($config['issuer'].'/oauth/authorize?'.http_build_query([
                'client_id' => $config['client_id'],
                'redirect_uri' => $config['redirect_uri'],
                'response_type' => 'code',
                'scope' => $config['scope'],
                'state' => $_SESSION['oauth']['state'],
                'nonce' => $_SESSION['oauth']['nonce'],
                'code_challenge' => base64url_encode(hash('sha256', $_SESSION['oauth']['verifier'], true)),
                'code_challenge_method' => 'S256',
            ]));

        case '/callback':
            $pending = $_SESSION['oauth'] ?? null;
            unset($_SESSION['oauth']);

            if (isset($_GET['error'])) {
                throw new RuntimeException($_GET['error'].': '.($_GET['error_description'] ?? $_GET['message'] ?? ''));
            }

            if ($pending === null || ! hash_equals($pending['state'], (string) ($_GET['state'] ?? ''))) {
                throw new RuntimeException('Invalid state — please try signing in again.');
            }

            $tokens = http_json('POST', $config['internal_url'].'/oauth/token', [
                'grant_type' => 'authorization_code',
                'client_id' => $config['client_id'],
                'client_secret' => $config['client_secret'],
                'redirect_uri' => $config['redirect_uri'],
                'code_verifier' => $pending['verifier'],
                'code' => (string) ($_GET['code'] ?? ''),
            ]);

            store_tokens($tokens, $config, $pending['nonce']);
            redirect('/');

        case '/refresh':
            $tokens = http_json('POST', $config['internal_url'].'/oauth/token', [
                'grant_type' => 'refresh_token',
                'client_id' => $config['client_id'],
                'client_secret' => $config['client_secret'],
                'refresh_token' => $_SESSION['tokens']['refresh_token'] ?? '',
            ]);

            store_tokens($tokens, $config, null);
            redirect('/');

        case '/logout':
            $idToken = $_SESSION['tokens']['id_token'] ?? null;
            session_destroy();

            redirect($config['issuer'].'/oauth/logout?'.http_build_query(array_filter([
                'id_token_hint' => $idToken,
                'post_logout_redirect_uri' => $config['app_url'].'/',
                'client_id' => $config['client_id'],
            ])));
    }
} catch (Throwable $exception) {
    $error = $exception->getMessage();
}

$claims = $_SESSION['claims'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demo Client</title>
    <style>
        body { font-family: ui-sans-serif, system-ui, sans-serif; max-width: 52rem; margin: 3rem auto; padding: 0 1rem; color: #1f2937; }
        .card { border: 1px solid #e5e7eb; border-radius: .75rem; padding: 1.25rem; margin: 1rem 0; }
        .btn { display: inline-block; background: #111827; color: #fff; padding: .6rem 1rem; border-radius: .5rem; text-decoration: none; margin-right: .5rem; }
        .btn.secondary { background: #fff; color: #111827; border: 1px solid #d1d5db; }
        .error { background: #fef2f2; border-color: #fecaca; color: #b91c1c; }
        pre { background: #f9fafb; padding: 1rem; border-radius: .5rem; overflow-x: auto; font-size: .8rem; }
        .badge { display: inline-block; background: #eef2ff; color: #3730a3; border-radius: 999px; padding: .1rem .6rem; font-size: .8rem; margin-right: .25rem; }
    </style>
</head>
<body>
    <h1>🧪 Demo Client</h1>
    <p>A sample application that signs users in with the SSO server at <code><?= e($config['issuer']) ?></code>.</p>

    <?php if ($error !== null) { ?>
        <div class="card error"><strong>Error:</strong> <?= e($error) ?></div>
    <?php } ?>

    <?php if ($claims === null) { ?>
        <div class="card">
            <p>You are not signed in.</p>
            <a class="btn" href="/login">Sign in with SSO</a>
        </div>
    <?php } else { ?>
        <div class="card">
            <p>Signed in as <strong><?= e($claims['name'] ?? $claims['sub']) ?></strong> (<?= e($claims['email'] ?? '') ?>)</p>
            <p>
                Roles: <?php foreach ($claims['roles'] ?? [] as $role) { ?><span class="badge"><?= e($role) ?></span><?php } ?>
                Groups: <?php foreach ($claims['groups'] ?? [] as $group) { ?><span class="badge"><?= e($group) ?></span><?php } ?>
            </p>
            <a class="btn secondary" href="/refresh">Refresh tokens</a>
            <a class="btn" href="/logout">Sign out everywhere</a>
        </div>

        <h2>ID token claims <small>(signature verified via JWKS)</small></h2>
        <pre><?= e(json_encode($claims, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></pre>

        <h2>UserInfo response</h2>
        <pre><?= e(json_encode($_SESSION['userinfo'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></pre>
    <?php } ?>
</body>
</html>
