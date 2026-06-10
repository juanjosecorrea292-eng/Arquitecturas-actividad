<?php

class Product {
    public function __construct(
        public readonly int    $id,
        public readonly string $name,
        public readonly float  $price
    ) {}
}

class NotFoundException extends RuntimeException {}
class ValidationException extends RuntimeException {}

class ProductRepository {
    
    private array $storage = [];
    private int   $nextId  = 1;

    public function findAll(): array {
        return array_values($this->storage);
    }

    public function findById(int $id): ?Product {
        return $this->storage[$id] ?? null;
    }

    public function save(Product $product): Product {
       
        $this->storage[$product->id] = $product;
        return $product;
    }

    public function nextId(): int {
        return $this->nextId++;
    }
}


class FileProductRepository {
    private string $path;

    public function __construct(string $path = '/tmp/products.csv') {
        $this->path = $path;
    }

    public function findAll(): array {
        if (!file_exists($this->path)) return [];
        $products = [];
        foreach (file($this->path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            [$id, $name, $price] = str_getcsv($line);
            $products[] = new Product((int)$id, $name, (float)$price);
        }
        return $products;
    }

    public function findById(int $id): ?Product {
        foreach ($this->findAll() as $p) {
            if ($p->id === $id) return $p;
        }
        return null;
    }

    public function save(Product $product): Product {
        $lines = [];
        $found = false;
        if (file_exists($this->path)) {
            foreach (file($this->path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                [$existingId] = str_getcsv($line);
                if ((int)$existingId === $product->id) {
                    $lines[] = implode(',', [$product->id, $product->name, $product->price]);
                    $found = true;
                } else {
                    $lines[] = $line;
                }
            }
        }
        if (!$found) {
            $lines[] = implode(',', [$product->id, $product->name, $product->price]);
        }
        file_put_contents($this->path, implode("\n", $lines) . "\n");
        return $product;
    }

    public function nextId(): int {
        $all = $this->findAll();
        return empty($all) ? 1 : max(array_column($all, 'id')) + 1;
    }
}

class CreateProductUseCase {
    public function __construct(private ProductRepository $repo) {}

    public function execute(string $name, float $price): Product {
       
        if (trim($name) === '') {
            throw new ValidationException('El nombre del producto no puede estar vacío.');
        }
        if ($price <= 0) {
            throw new ValidationException('El precio debe ser mayor a 0.');
        }

        $product = new Product($this->repo->nextId(), trim($name), $price);
        return $this->repo->save($product);
    }
}

class ListProductsUseCase {
    public function __construct(private ProductRepository $repo) {}

    public function execute(): array {
        return $this->repo->findAll();
    }
}


class ProductController {
    private ProductRepository    $repo;
    private CreateProductUseCase $createUseCase;
    private ListProductsUseCase  $listUseCase;

    public function __construct(ProductRepository $repo) {
        $this->repo          = $repo;
        $this->createUseCase = new CreateProductUseCase($repo);
        $this->listUseCase   = new ListProductsUseCase($repo);
    }

   
    public function index(): array {
        return $this->listUseCase->execute();
    }

    
    public function store(array $data): array {
        try {
            $product = $this->createUseCase->execute(
                $data['name']  ?? '',
                (float)($data['price'] ?? 0)
            );
            return [
                'success' => true,
                'data'    => ['id' => $product->id, 'name' => $product->name, 'price' => $product->price],
            ];
        } catch (ValidationException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}



echo "=== ARQUITECTURA EN CAPAS — Demo ===\n\n";

$repo       = new ProductRepository();
$controller = new ProductController($repo);

echo "--- Creando productos ---\n";
$result = $controller->store(['name' => 'Teclado Mecánico', 'price' => 89.99]);
echo $result['success'] ? "✓ Creado: {$result['data']['name']} — \${$result['data']['price']}\n" : "✗ {$result['error']}\n";

$result = $controller->store(['name' => 'Mouse Inalámbrico', 'price' => 34.50]);
echo $result['success'] ? "✓ Creado: {$result['data']['name']} — \${$result['data']['price']}\n" : "✗ {$result['error']}\n";

echo "\n--- Prueba validación: precio 0 ---\n";
$result = $controller->store(['name' => 'Producto gratis', 'price' => 0]);
echo $result['success'] ? "✓ Creado\n" : "✗ Error: {$result['error']}\n";

echo "\n--- Prueba validación: nombre vacío ---\n";
$result = $controller->store(['name' => '', 'price' => 10.0]);
echo $result['success'] ? "✓ Creado\n" : "✗ Error: {$result['error']}\n";

echo "\n--- Listado final ---\n";
foreach ($controller->index() as $p) {
    echo "  [{$p->id}] {$p->name} — \${$p->price}\n";
}

echo "\n--- Mismo use case con FileRepository ---\n";
$fileRepo       = new FileProductRepository('/tmp/demo_products.csv');
$fileController = new ProductController($fileRepo);
$fileController->store(['name' => 'Monitor HD', 'price' => 199.00]);
echo "Productos en CSV:\n";
foreach ($fileController->index() as $p) {
    echo "  [{$p->id}] {$p->name} — \${$p->price}\n";
}

echo "\n=== Fin del ejercicio ===\n";
