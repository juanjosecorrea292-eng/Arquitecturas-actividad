<?php

class HttpClient {
    
    public function request(string $method, string $url, array $options = []): array {
        $timeout = $options['timeout'] ?? 5;

        if (str_contains($url, 'user-service')) {
            return $this->fakeUserService($url, $method);
        }
        if (str_contains($url, 'order-service')) {
            return $this->fakeOrderService($url, $method);
        }
        if (str_contains($url, 'payment-service')) {
            return $this->fakePaymentService($url, $method);
        }

        throw new TimeoutException("Timeout: servicio en $url no respondió en {$timeout}s");
    }

    private function fakeUserService(string $url, string $method): array {
        usleep(50000); // 50ms simulado
        return ['status' => 200, 'body' => ['id' => 1, 'name' => 'Juan Pérez', 'active' => true]];
    }

    private function fakeOrderService(string $url, string $method): array {
        usleep(80000); // 80ms simulado
        return ['status' => 200, 'body' => ['orders' => [['id' => 'ord_001', 'total' => 59.99]]]];
    }

    private function fakePaymentService(string $url, string $method): array {
        usleep(120000); // 120ms simulado — más lento
        return ['status' => 200, 'body' => ['payment_id' => 'pay_xyz', 'status' => 'approved']];
    }
}

class TimeoutException extends RuntimeException {}
class GatewayException extends RuntimeException {}


class Logger {
    private array $entries = [];

    public function log(string $level, string $message, array $context = []): void {
        $entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'level'     => strtoupper($level),
            'message'   => $message,
            'context'   => $context,
        ];
        $this->entries[] = $entry;

        // También imprimimos en consola
        $ctx = empty($context) ? '' : ' ' . json_encode($context);
        echo "[{$entry['level']}] {$entry['message']}{$ctx}\n";
    }

    public function getEntries(): array {
        return $this->entries;
    }
}


class ApiGateway {
    /** Mapa de servicios → URLs base */
    private array $serviceUrls = [
        'users'    => 'http://user-service/api',
        'orders'   => 'http://order-service/api',
        'payments' => 'http://payment-service/api',
    ];

    private int $timeoutSeconds = 3;

    public function __construct(
        private HttpClient $http,
        private Logger     $logger
    ) {}

    /**
     * Enruta la petición al microservicio correspondiente.
     *
     * @param string $method  Método HTTP: GET, POST, PUT, DELETE
     * @param string $service Nombre del servicio: 'users', 'orders', 'payments'
     * @param string $path    Ruta relativa, ej. '/users/1'
     * @param array  $body    Datos del cuerpo (para POST/PUT)
     *
     * @return array Respuesta estandarizada del gateway
     */
    public function route(string $method, string $service, string $path = '', array $body = []): array {
        $startTime = microtime(true);
        $method    = strtoupper($method);

        // 1. Validar que el servicio existe
        if (!isset($this->serviceUrls[$service])) {
            $this->logger->log('error', "Servicio desconocido: '$service'", [
                'available' => array_keys($this->serviceUrls),
            ]);
            return $this->errorResponse(404, "Servicio '$service' no encontrado.");
        }

        $url = $this->serviceUrls[$service] . $path;

        // 2. Llamar al servicio con timeout
        try {
            $response = $this->http->request($method, $url, [
                'timeout' => $this->timeoutSeconds,
                'json'    => $body,
            ]);

            $elapsed = round((microtime(true) - $startTime) * 1000, 2);

            // 3. Registrar petición exitosa
            $this->logger->log('info', "Gateway → {$method} {$service}{$path}", [
                'status'    => $response['status'],
                'time_ms'   => $elapsed,
            ]);

            return [
                'success' => true,
                'service' => $service,
                'data'    => $response['body'],
                'meta'    => ['time_ms' => $elapsed],
            ];

        } catch (TimeoutException $e) {
            $elapsed = round((microtime(true) - $startTime) * 1000, 2);

            $this->logger->log('error', "Timeout en {$method} {$service}{$path}", [
                'time_ms' => $elapsed,
                'limit_s' => $this->timeoutSeconds,
            ]);

            return $this->errorResponse(504, "El servicio '$service' no respondió a tiempo.");

        } catch (\Throwable $e) {
            $elapsed = round((microtime(true) - $startTime) * 1000, 2);

            $this->logger->log('error', "Error en {$method} {$service}{$path}", [
                'error'   => $e->getMessage(),
                'time_ms' => $elapsed,
            ]);

            return $this->errorResponse(500, 'Error interno del gateway.');
        }
    }

    private function errorResponse(int $code, string $message): array {
        return [
            'success' => false,
            'error'   => ['code' => $code, 'message' => $message],
        ];
    }

    public function setServiceUrl(string $service, string $url): void {
        $this->serviceUrls[$service] = $url;
    }
}


echo "=== ARQUITECTURA MICROSERVICIOS — API Gateway Demo ===\n\n";

$logger  = new Logger();
$http    = new HttpClient();
$gateway = new ApiGateway($http, $logger);

echo "--- 1. Obtener usuario ---\n";
$response = $gateway->route('GET', 'users', '/users/1');
if ($response['success']) {
    $u = $response['data'];
    echo "Usuario: {$u['name']} | Activo: " . ($u['active'] ? 'Sí' : 'No') . "\n";
}

echo "\n--- 2. Listar pedidos ---\n";
$response = $gateway->route('GET', 'orders', '/orders');
if ($response['success']) {
    foreach ($response['data']['orders'] as $order) {
        echo "Pedido {$order['id']} — \${$order['total']}\n";
    }
}

echo "\n--- 3. Procesar pago ---\n";
$response = $gateway->route('POST', 'payments', '/charge', ['amount' => 59.99]);
if ($response['success']) {
    $p = $response['data'];
    echo "Pago {$p['payment_id']} — Estado: {$p['status']}\n";
}

echo "\n--- 4. Servicio inexistente ---\n";
$response = $gateway->route('GET', 'inventory', '/stock');
echo $response['success'] ? "OK\n" : "Error [{$response['error']['code']}]: {$response['error']['message']}\n";

echo "\n--- 5. Timeout simulado ---\n";
$gateway->setServiceUrl('shipping', 'http://slow-service/api');
// Forzamos un servicio que no existe en el fake HTTP
$response = $gateway->route('GET', 'shipping', '/track/001');
echo $response['success'] ? "OK\n" : "Error [{$response['error']['code']}]: {$response['error']['message']}\n";

echo "\n=== Fin del ejercicio ===\n";
