<?php

class User {
    public function __construct(
        public readonly int    $id,
        public readonly string $email,
        public readonly string $name
    ) {}
}

interface NotificationPort {
    /**
     * Envía una notificación al destinatario.
     *
     * @param string $to      Destinatario (email o número de teléfono)
     * @param string $message Contenido del mensaje
     */
    public function send(string $to, string $message): void;
}


class EmailNotification implements NotificationPort {
    public function send(string $to, string $message): void {
        // Simula el envío
        echo "📧  [EMAIL] Para: {$to}\n";
        echo "    Asunto: Notificación del sistema\n";
        echo "    Mensaje: {$message}\n";
    }
}

class SmsNotification implements NotificationPort {
    public function send(string $to, string $message): void {
        // Simula el envío — formato típico SMS (160 chars)
        $truncated = strlen($message) > 160 ? substr($message, 0, 157) . '...' : $message;
        echo "📱  [SMS ] Para: {$to}\n";
        echo "    Texto: {$truncated}\n";
    }
}


class NullNotification implements NotificationPort {
    private array $sent = []; // Registro interno para verificar en tests

    public function send(string $to, string $message): void {
        // No hace nada externamente
        $this->sent[] = ['to' => $to, 'message' => $message];
        echo "🚫  [NULL] Notificación ignorada (modo test) → {$to}\n";
    }

    /** Permite verificar en tests cuántas notificaciones se "enviaron" */
    public function getSentCount(): int {
        return count($this->sent);
    }

    public function getSent(): array {
        return $this->sent;
    }
}



interface UserRepositoryPort {
    public function findById(int $id): ?User;
    public function save(User $user): void;
}

class InMemoryUserRepository implements UserRepositoryPort {
    private array $store = [];

    public function findById(int $id): ?User {
        return $this->store[$id] ?? null;
    }

    public function save(User $user): void {
        $this->store[$user->id] = $user;
    }
}


class SendWelcomeUseCase {
    public function __construct(
        private UserRepositoryPort $userRepo,
        private NotificationPort   $notifier
    ) {}

    
    public function execute(string $email, string $name): User {
        // Lógica de dominio
        $user = new User(rand(1000, 9999), $email, $name);
        $this->userRepo->save($user);

        // Usa el puerto de notificación — no sabe qué adaptador hay detrás
        $this->notifier->send(
            $email,
            "¡Hola {$name}! Bienvenido a la plataforma. Tu ID es #{$user->id}."
        );

        return $user;
    }
}


echo "=== ARQUITECTURA HEXAGONAL — Demo ===\n\n";

$repo = new InMemoryUserRepository();

echo "--- Adaptador: EmailNotification (producción) ---\n";
$emailUseCase = new SendWelcomeUseCase($repo, new EmailNotification());
$user = $emailUseCase->execute('juan@empresa.com', 'Juan Pérez');
echo "Usuario registrado: #{$user->id}\n";

echo "\n--- Adaptador: SmsNotification (producción alternativa) ---\n";
$smsUseCase = new SendWelcomeUseCase($repo, new SmsNotification());
$user = $smsUseCase->execute('+573001234567', 'María Gómez');
echo "Usuario registrado: #{$user->id}\n";

// ── Tests: NullNotification ──────────────────────────────────────────
echo "\n--- Adaptador: NullNotification (entorno de tests) ---\n";
$nullNotifier = new NullNotification();
$testUseCase  = new SendWelcomeUseCase($repo, $nullNotifier);
$user = $testUseCase->execute('test@test.com', 'Usuario Test');
echo "Usuario registrado: #{$user->id}\n";
echo "Notificaciones capturadas en test: " . $nullNotifier->getSentCount() . "\n";

// Verificamos el contenido en el test
$captured = $nullNotifier->getSent()[0];
$assert = str_contains($captured['message'], 'Bienvenido');
echo "✓ Aserción: mensaje contiene 'Bienvenido' → " . ($assert ? 'PASS' : 'FAIL') . "\n";

echo "\n=== Fin del ejercicio ===\n";
