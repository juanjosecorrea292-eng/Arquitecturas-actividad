<?php


class EventBus {
    /** @var array<string, array<int, callable>> */
    private array $listeners = [];

    
    private array $onceListeners = [];

    
    public function subscribe(string $event, callable $handler): void {
        $this->listeners[$event][] = $handler;
    }

   
    public function subscribeOnce(string $event, callable $handler): void {
        $this->onceListeners[$event][] = $handler;
    }

    
    public function unsubscribe(string $event, callable $handler): bool {
        if (!isset($this->listeners[$event])) {
            return false;
        }

        $before = count($this->listeners[$event]);

        $this->listeners[$event] = array_values(
            array_filter(
                $this->listeners[$event],
                fn($h) => $h !== $handler
            )
        );

        return count($this->listeners[$event]) < $before;
    }

    public function publish(string $event, array $payload): void {
        // Handlers permanentes
        foreach ($this->listeners[$event] ?? [] as $handler) {
            $handler($payload);
        }

        // Handlers one-shot: ejecutar y limpiar
        if (!empty($this->onceListeners[$event])) {
            $oneShot = $this->onceListeners[$event];
            unset($this->onceListeners[$event]); // Se eliminan ANTES de ejecutar (evita re-entrada)
            foreach ($oneShot as $handler) {
                $handler($payload);
            }
        }
    }

    /** Retorna el número de listeners registrados para un evento */
    public function listenerCount(string $event): int {
        return count($this->listeners[$event] ?? [])
             + count($this->onceListeners[$event] ?? []);
    }
}


$sendWelcomeEmail = function(array $user): void {
    echo "📧  Email → Bienvenido {$user['name']}! Revisa tu correo: {$user['email']}\n";
};


$createProfile = function(array $user): void {
    echo "🗄️   DB   → Perfil creado para usuario #{$user['id']} ({$user['name']})\n";
};


$trackAnalytics = function(array $user): void {
    echo "📊  Analytics → Nuevo registro: {$user['email']} | " . date('Y-m-d H:i:s') . "\n";
};


$temporaryListener = function(array $user): void {
    echo "🔔  Temporal → Este mensaje solo aparece si no se des-suscribió.\n";
};


echo "=== ARQUITECTURA ORIENTADA A EVENTOS — Demo ===\n\n";

$bus = new EventBus();

$bus->subscribe('order.created', function(array $order): void {
    echo "💳  Pagos → procesando orden {$order['id']}\n";
});
$bus->subscribe('order.created', function(array $order): void {
    echo "📧  Email → enviando confirmación a {$order['user_email']}\n";
});

$bus->subscribe('user.registered', $sendWelcomeEmail);
$bus->subscribe('user.registered', $createProfile);
$bus->subscribe('user.registered', $trackAnalytics);
$bus->subscribe('user.registered', $temporaryListener);


$bus->subscribeOnce('user.registered', function(array $user): void {
    echo "🎉  OneShot → ¡Primer usuario registrado hoy! ID: {$user['id']}\n";
});

echo "--- Publicando order.created ---\n";
$bus->publish('order.created', [
    'id'         => 'order_abc',
    'user_email' => 'cliente@example.com',
    'total'      => 99.90,
]);

echo "\n--- Registrando Usuario #1 ---\n";
echo "(listeners activos: " . $bus->listenerCount('user.registered') . ")\n";
$bus->publish('user.registered', [
    'id'    => 1,
    'email' => 'juan@example.com',
    'name'  => 'Juan García',
]);

echo "\n--- Des-suscribiendo listener temporal ---\n";
$removed = $bus->unsubscribe('user.registered', $temporaryListener);
echo $removed ? "✓ Listener temporal eliminado.\n" : "✗ No se encontró el listener.\n";

echo "\n--- Registrando Usuario #2 (sin temporal, sin oneShot) ---\n";
echo "(listeners activos: " . $bus->listenerCount('user.registered') . ")\n";
$bus->publish('user.registered', [
    'id'    => 2,
    'email' => 'maria@example.com',
    'name'  => 'María López',
]);

echo "\n=== Fin del ejercicio ===\n";
