<?php


class BlogApp {
    private PDO $db;

    public function __construct() {
       
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->initDb();
    }

    
    private function initDb(): void {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS posts (
                id     INTEGER PRIMARY KEY AUTOINCREMENT,
                title  TEXT NOT NULL,
                body   TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'draft'
            )
        ");
        // Seeds
        $this->db->exec("INSERT INTO posts (title, body, status) VALUES
            ('Bienvenidos al blog', 'Primer post de ejemplo.', 'published'),
            ('Post en borrador', 'Este no aparece en la lista.', 'draft'),
            ('Noticias de hoy', 'Contenido relevante.', 'published')
        ");
    }

    
    private function validateTitle(string $title): void {
        if (trim($title) === '') {
            throw new InvalidArgumentException('El título no puede estar vacío.');
        }
        if (strlen($title) >= 100) {
            throw new InvalidArgumentException('El título debe tener menos de 100 caracteres.');
        }
    }


    public function render(array $posts): void {
        if (empty($posts)) {
            echo "<p>No hay posts publicados.</p>\n";
            return;
        }
        foreach ($posts as $post) {
            echo "<h2>[{$post['id']}] {$post['title']}</h2>";
            echo "<p>{$post['body']}</p>\n";
        }
    }

    
    public function getPublishedPosts(): array {
        $posts = $this->fetchFromDb();
        return array_filter($posts, fn($p) => $p['status'] === 'published');
    }

   
    public function createPost(string $title, string $body): int {
        $this->validateTitle($title);

        if (trim($body) === '') {
            throw new InvalidArgumentException('El cuerpo del post no puede estar vacío.');
        }

        $stmt = $this->db->prepare(
            'INSERT INTO posts (title, body, status) VALUES (:title, :body, :status)'
        );
        $stmt->execute([
            ':title'  => trim($title),
            ':body'   => trim($body),
            ':status' => 'published',
        ]);

        return (int) $this->db->lastInsertId();
    }

   
    public function deletePost(int $id): bool {
        $stmt = $this->db->prepare('DELETE FROM posts WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    
    private function fetchFromDb(): array {
        return $this->db->query('SELECT * FROM posts')->fetchAll(PDO::FETCH_ASSOC);
    }
}


echo "=== ARQUITECTURA MONOLÍTICA — Demo ===\n\n";

$app = new BlogApp();

echo "--- Posts publicados iniciales ---\n";
$app->render($app->getPublishedPosts());

echo "\n--- Creando un nuevo post ---\n";
try {
    $newId = $app->createPost('Aprendiendo PHP', 'El monolito es simple al inicio.');
    echo "Post creado con ID: $newId\n";
} catch (InvalidArgumentException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n--- Posts después de crear ---\n";
$app->render($app->getPublishedPosts());

echo "\n--- Eliminando el post con ID 1 ---\n";
$deleted = $app->deletePost(1);
echo $deleted ? "Post eliminado correctamente.\n" : "No se encontró el post.\n";

echo "\n--- Posts finales ---\n";
$app->render($app->getPublishedPosts());

echo "\n--- Prueba de validación: título vacío ---\n";
try {
    $app->createPost('', 'Cuerpo sin título');
} catch (InvalidArgumentException $e) {
    echo "Capturado: " . $e->getMessage() . "\n";
}

echo "\n--- Prueba de validación: título muy largo ---\n";
try {
    $app->createPost(str_repeat('A', 101), 'Cuerpo con título largo');
} catch (InvalidArgumentException $e) {
    echo "Capturado: " . $e->getMessage() . "\n";
}

echo "\n=== Fin del ejercicio ===\n";
