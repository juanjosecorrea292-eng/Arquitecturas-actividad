<?php


class TaskModel {
    private array $tasks  = [];
    private int   $nextId = 1;

    public function __construct() {
        // Datos de ejemplo
        $this->tasks = [
            1 => ['id' => 1, 'title' => 'Estudiar arquitectura de software', 'done' => false],
            2 => ['id' => 2, 'title' => 'Completar ejercicio MVC',           'done' => false],
            3 => ['id' => 3, 'title' => 'Revisar apuntes de clase',          'done' => true],
        ];
        $this->nextId = 4;
    }

    public function all(): array {
        return array_values($this->tasks);
    }

    public function find(int $id): ?array {
        return $this->tasks[$id] ?? null;
    }

    
    public function insert(string $title): array {
        $task = ['id' => $this->nextId++, 'title' => $title, 'done' => false];
        $this->tasks[$task['id']] = $task;
        return $task;
    }


    public function update(int $id, array $data): ?array {
        if (!isset($this->tasks[$id])) return null;

        if (isset($data['title'])) {
            $this->tasks[$id]['title'] = $data['title'];
        }
        if (isset($data['done'])) {
            $this->tasks[$id]['done'] = (bool) $data['done'];
        }

        return $this->tasks[$id];
    }

    /** Elimina una tarea */
    public function delete(int $id): bool {
        if (!isset($this->tasks[$id])) return false;
        unset($this->tasks[$id]);
        return true;
    }
}



class TaskView {
    
    public function renderList(array $tasks): string {
        if (empty($tasks)) {
            return "<p class=\"empty\">No hay tareas registradas.</p>\n";
        }

        $html  = "<ul class=\"task-list\">\n";
        foreach ($tasks as $task) {
            $icon  = $task['done'] ? '✓' : '✗';
            $class = $task['done'] ? 'done' : 'pending';
            $html .= "  <li class=\"task {$class}\">[{$icon}] [{$task['id']}] {$task['title']}</li>\n";
        }
        $html .= "</ul>\n";

        return $html;
    }

   
    public function renderCreateForm(): string {
        return <<<HTML
<form method="POST" action="/tasks">
  <label for="title">Nueva tarea:</label>
  <input type="text" id="title" name="title" placeholder="Escribe una tarea..." required maxlength="200">
  <button type="submit">Crear</button>
</form>
HTML;
    }

   
    public function renderFlash(string $type, string $message): string {
        return "<div class=\"flash {$type}\">{$message}</div>\n";
    }
}


class TaskController {
    public function __construct(
        private TaskModel $model,
        private TaskView  $view
    ) {}

    
    public function index(): string {
        $tasks = $this->model->all();
        return $this->view->renderList($tasks);
    }

    
    public function store(array $data): string {
        $title = trim($data['title'] ?? '');

        if ($title === '') {
            return $this->view->renderFlash('error', 'El título no puede estar vacío.');
        }
        if (strlen($title) > 200) {
            return $this->view->renderFlash('error', 'El título no puede superar 200 caracteres.');
        }

        $task = $this->model->insert($title);
        return $this->view->renderFlash('success', "Tarea #{$task['id']} creada: \"{$task['title']}\"");
    }

    
    public function update(int $id, array $data): string {
        // Validar título si viene en el request
        if (isset($data['title'])) {
            $data['title'] = trim($data['title']);
            if ($data['title'] === '') {
                return $this->view->renderFlash('error', 'El título no puede estar vacío.');
            }
        }

        $task = $this->model->update($id, $data);
        if (!$task) {
            return $this->view->renderFlash('error', "Tarea #{$id} no encontrada.");
        }

        $estado = $task['done'] ? 'completada' : 'pendiente';
        return $this->view->renderFlash('success', "Tarea #{$id} actualizada → {$estado}: \"{$task['title']}\"");
    }

    
    public function destroy(int $id): string {
        $deleted = $this->model->delete($id);
        if (!$deleted) {
            return $this->view->renderFlash('error', "Tarea #{$id} no encontrada.");
        }
        return $this->view->renderFlash('success', "Tarea #{$id} eliminada correctamente.");
    }

    /** GET /tasks/create — Muestra el formulario de creación */
    public function create(): string {
        return $this->view->renderCreateForm();
    }
}


echo "=== ARQUITECTURA MVC — Demo ===\n\n";

$controller = new TaskController(new TaskModel(), new TaskView());

echo "--- index(): Lista inicial ---\n";
echo $controller->index();

echo "\n--- store(): Crear tarea válida ---\n";
echo $controller->store(['title' => 'Preparar exposición del proyecto']);

echo "\n--- store(): Validación título vacío ---\n";
echo $controller->store(['title' => '']);

echo "\n--- update(): Marcar tarea 1 como completada ---\n";
echo $controller->update(1, ['done' => true]);

echo "\n--- update(): Cambiar título de tarea 2 ---\n";
echo $controller->update(2, ['title' => 'Completar ejercicio MVC ✓ (editado)']);

echo "\n--- destroy(): Eliminar tarea 3 ---\n";
echo $controller->destroy(3);

echo "\n--- destroy(): ID inexistente ---\n";
echo $controller->destroy(99);

echo "\n--- index(): Estado final ---\n";
echo $controller->index();

echo "\n--- create(): Formulario HTML ---\n";
echo $controller->create();

echo "\n=== Fin del ejercicio ===\n";
