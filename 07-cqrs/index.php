<?php

class WriteDb {
    private array $records = [];

    public function save(object $entity): void {
        $id = $entity->id ?? uniqid();
        $this->records[$id] = $entity;
    }

    public function findById(string $id): ?object {
        return $this->records[$id] ?? null;
    }

    public function delete(string $id): bool {
        if (!isset($this->records[$id])) return false;
        unset($this->records[$id]);
        return true;
    }

    public function all(): array {
        return array_values($this->records);
    }
}

class ReadDb {
    private array $view = [];

    /** Sincroniza un registro desde el write DB (proyección) */
    public function project(array $data): void {
        $this->view[$data['id']] = $data;
    }

    public function deleteProjection(string $id): void {
        unset($this->view[$id]);
    }

    public function query(int $limit = 20): array {
        return array_slice(array_values($this->view), 0, $limit);
    }
}


class Product {
    public string $id;
    public string $name;
    public float  $price;

    public function __construct(string $id, string $name, float $price) {
        $this->id    = $id;
        $this->name  = $name;
        $this->price = $price;
    }
}


class CommandBusException extends RuntimeException {}

class CommandBus {
    /** @var array<string, callable> */
    private array $handlers = [];

    /**
     * Registra un handler para una clase de comando específica.
     *
     * @param string   $commandClass FQCN del comando (ej: CreateProductCommand::class)
     * @param callable $handler      Función que procesa el comando
     */
    public function register(string $commandClass, callable $handler): void {
        $this->handlers[$commandClass] = $handler;
    }

    /**
     * Despacha un comando al handler registrado.
     * Lanza excepción si no hay handler para la clase del comando.
     *
     * @throws CommandBusException si no hay handler registrado
     */
    public function dispatch(object $command): mixed {
        $class = get_class($command);

        if (!isset($this->handlers[$class])) {
            throw new CommandBusException(
                "No hay handler registrado para el comando: {$class}. " .
                "Handlers disponibles: " . implode(', ', array_keys($this->handlers))
            );
        }

        return ($this->handlers[$class])($command);
    }

    public function registeredCommands(): array {
        return array_keys($this->handlers);
    }
}


class CreateProductCommand {
    public function __construct(
        public readonly string $name,
        public readonly float  $price
    ) {}
}

class CreateProductHandler {
    public function __construct(
        private WriteDb $writeDb,
        private ReadDb  $readDb
    ) {}

    public function handle(CreateProductCommand $cmd): Product {
        // Validación
        if (trim($cmd->name) === '') {
            throw new InvalidArgumentException('El nombre del producto no puede estar vacío.');
        }
        if ($cmd->price <= 0) {
            throw new InvalidArgumentException('El precio debe ser mayor a 0.');
        }

       
        $product = new Product(uniqid('prod_'), $cmd->name, $cmd->price);
        $this->writeDb->save($product);

       
        $this->readDb->project([
            'id'    => $product->id,
            'name'  => $product->name,
            'price' => $product->price,
        ]);

        echo "  ✓ Producto creado: [{$product->id}] {$product->name} — \${$product->price}\n";
        return $product;
    }
}



class UpdateProductCommand {
    public function __construct(
        public readonly string  $id,
        public readonly ?string $name  = null,
        public readonly ?float  $price = null
    ) {}
}

class UpdateProductHandler {
    public function __construct(
        private WriteDb $writeDb,
        private ReadDb  $readDb
    ) {}

    public function handle(UpdateProductCommand $cmd): Product {
        $product = $this->writeDb->findById($cmd->id);

        if (!$product) {
            throw new RuntimeException("Producto '{$cmd->id}' no encontrado.");
        }

        
        if ($cmd->name !== null) {
            if (trim($cmd->name) === '') {
                throw new InvalidArgumentException('El nombre no puede estar vacío.');
            }
            $product->name = trim($cmd->name);
        }

        if ($cmd->price !== null) {
            if ($cmd->price <= 0) {
                throw new InvalidArgumentException('El precio debe ser mayor a 0.');
            }
            $product->price = $cmd->price;
        }

        // Persistir en Write DB
        $this->writeDb->save($product);

        // Re-proyectar en Read DB
        $this->readDb->project([
            'id'    => $product->id,
            'name'  => $product->name,
            'price' => $product->price,
        ]);

        echo "  ✓ Producto actualizado: [{$product->id}] {$product->name} — \${$product->price}\n";
        return $product;
    }
}


class GetProductsQuery {
    public function __construct(public readonly int $limit = 20) {}
}

class GetProductsHandler {
    public function __construct(private ReadDb $readDb) {}

    public function handle(GetProductsQuery $query): array {
        return $this->readDb->query($query->limit);
    }
}


echo "=== ARQUITECTURA CQRS — Command Bus Demo ===\n\n";

$writeDb = new WriteDb();
$readDb  = new ReadDb();

$createHandler = new CreateProductHandler($writeDb, $readDb);
$updateHandler = new UpdateProductHandler($writeDb, $readDb);
$queryHandler  = new GetProductsHandler($readDb);

// ── Construir y registrar el CommandBus ──────────────────────────────
$bus = new CommandBus();

$bus->register(
    CreateProductCommand::class,
    fn(CreateProductCommand $cmd) => $createHandler->handle($cmd)
);

$bus->register(
    UpdateProductCommand::class,
    fn(UpdateProductCommand $cmd) => $updateHandler->handle($cmd)
);

echo "Handlers registrados:\n";
foreach ($bus->registeredCommands() as $cmd) {
    echo "  → {$cmd}\n";
}

/** @var Product $teclado */
$teclado = $bus->dispatch(new CreateProductCommand('Teclado Mecánico', 89.99));
$bus->dispatch(new CreateProductCommand('Mouse Ergonómico', 45.00));
$bus->dispatch(new CreateProductCommand('Monitor UltraWide', 299.00));

// ── LECTURA: Queries ──────────────────────────────────────────────────
echo "\n--- Consultando productos (Read DB) ---\n";
$products = $queryHandler->handle(new GetProductsQuery(10));
foreach ($products as $p) {
    echo "  [{$p['id']}] {$p['name']} — \${$p['price']}\n";
}

echo "\n--- Actualizando teclado (precio) ---\n";
$bus->dispatch(new UpdateProductCommand($teclado->id, null, 79.99));

echo "\n--- Actualizando teclado (nombre) ---\n";
$bus->dispatch(new UpdateProductCommand($teclado->id, 'Teclado Mecánico RGB'));


echo "\n--- Estado final (Read DB) ---\n";
$products = $queryHandler->handle(new GetProductsQuery(10));
foreach ($products as $p) {
    echo "  [{$p['id']}] {$p['name']} — \${$p['price']}\n";
}

echo "\n--- Sin handler registrado ---\n";
try {
    $bus->dispatch(new stdClass());
} catch (CommandBusException $e) {
    echo "✓ Excepción capturada: " . $e->getMessage() . "\n";
}

echo "\n--- Validación: precio negativo ---\n";
try {
    $bus->dispatch(new CreateProductCommand('Producto gratis', -5.00));
} catch (InvalidArgumentException $e) {
    echo "✓ Validación: " . $e->getMessage() . "\n";
}

echo "\n=== Fin del ejercicio ===\n";
