<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Database;
use App\Auth\Repositories\AccessTokenRepository;
use App\Auth\Repositories\ClientRepository;
use App\Auth\Repositories\RefreshTokenRepository;
use App\Auth\Repositories\ScopeRepository;
use App\Auth\Repositories\UserRepository;
use App\Cache\RedisCache;
use App\Currency\CbrClient;
use App\Currency\CachedCbrClient;
use App\Currency\CurrencyService;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\Grant\PasswordGrant;
use League\OAuth2\Server\ResourceServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;

$psr17Factory = new Psr17Factory();
$creator = new ServerRequestCreator($psr17Factory, $psr17Factory, $psr17Factory, $psr17Factory);
$serverRequest = $creator->fromGlobals();
$serverResponse = $psr17Factory->createResponse();

$db = new Database();

$clientRepository = new ClientRepository($db);
$userRepository = new UserRepository($db);
$accessTokenRepository = new AccessTokenRepository();
$scopeRepository = new ScopeRepository();
$refreshTokenRepository = new RefreshTokenRepository();

$secretsPath = '/run/secrets';
$privateKey = new CryptKey(file_get_contents("$secretsPath/private_key"));
$publicKey = new CryptKey(file_get_contents("$secretsPath/public_key"));
$encryptionKey = trim(file_get_contents("$secretsPath/encryption_key"));

$authServer = new AuthorizationServer(
    $clientRepository,
    $accessTokenRepository,
    $scopeRepository,
    $privateKey,
    $encryptionKey
);

$passwordGrant = new PasswordGrant($userRepository, $refreshTokenRepository);
$authServer->enableGrantType($passwordGrant, new DateInterval('PT4H'));

$resourceServer = new ResourceServer($accessTokenRepository, $publicKey);

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

header('Content-Type: application/json; charset=utf-8');

try {
    if ($uri === '/oauth/token' && $method === 'POST') {
        $serverResponse = $authServer->respondToAccessTokenRequest($serverRequest, $serverResponse);
        http_response_code($serverResponse->getStatusCode());
        foreach ($serverResponse->getHeaders() as $name => $values) {
            foreach ($values as $value) {
                header("$name: $value", false);
            }
        }
        echo $serverResponse->getBody();
        exit;
    }

    if (str_starts_with($uri, '/api/')) {
        try {
            $serverRequest = $resourceServer->validateAuthenticatedRequest($serverRequest);
        } catch (OAuthServerException $e) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized', 'message' => $e->getMessage()]);
            exit;
        }

        if ($uri === '/api/currencies' && $method === 'GET') {
            $params = $serverRequest->getQueryParams();
            $dateFrom = trim($params['date_from'] ?? '');
            $dateTo = trim($params['date_to'] ?? '') ?: null;
            $currencyCode = strtoupper(trim($params['currency_code'] ?? '')) ?: null;

            if ($dateFrom === '') {
                http_response_code(422);
                echo json_encode(['error' => 'Validation', 'message' => 'date_from is required']);
                exit;
            }

            $service = new CurrencyService(new CachedCbrClient(new CbrClient(), new RedisCache()));

            try {
                $result = $service->getRates($dateFrom, $dateTo, $currencyCode);

                $allFailed = count(array_filter($result, fn($v) => isset($v['error']))) === count($result);
                if ($allFailed) {
                    http_response_code(503);
                    echo json_encode(['error' => 'Service Unavailable', 'message' => 'CBR service is currently unavailable']);
                    exit;
                }

                echo json_encode($result, JSON_UNESCAPED_UNICODE);
            } catch (InvalidArgumentException $e) {
                http_response_code(422);
                echo json_encode(['error' => 'Validation', 'message' => $e->getMessage()]);
            }
            exit;
        }
    }

    http_response_code(404);
    echo json_encode(['error' => 'Not Found']);
} catch (OAuthServerException $e) {
    $serverResponse = $e->generateHttpResponse($serverResponse);
    http_response_code($serverResponse->getStatusCode());
    foreach ($serverResponse->getHeaders() as $name => $values) {
        foreach ($values as $value) {
            header("$name: $value", false);
        }
    }
    echo $serverResponse->getBody();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal Server Error', 'message' => $e->getMessage()]);
}
