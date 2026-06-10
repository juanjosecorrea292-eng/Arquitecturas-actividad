# 🕸️ Guía de Arquitecturas de Software — Ejercicios

Repositorio con los ejercicios completos de cada patrón de arquitectura de software,
basado en la guía de [ADSO](https://velamds.github.io/ADSO/guia-arquitectura.html).

## 📁 Estructura

```
arquitecturas/
├── 01-monolitica/
│   ├── index.php        ← Ejercicio: createPost, deletePost, validaciones
│   └── explicacion.jpg  ← Respuesta escrita a mano
│
├── 02-capas/
│   ├── index.php        ← Ejercicio: Product con 4 capas
│   └── explicacion.jpg
│
├── 03-microservicios/
│   ├── index.php        ← Ejercicio: ApiGateway con timeout y logging
│   └── explicacion.jpg
│
├── 04-eventos/
│   ├── index.php        ← Ejercicio: EventBus + unsubscribe + subscribeOnce
│   └── explicacion.jpg
│
├── 05-hexagonal/
│   ├── index.php        ← Ejercicio: NotificationPort + 3 adaptadores
│   └── explicacion.jpg
│
├── 06-mvc/
│   ├── index.php        ← Ejercicio: CRUD completo de tareas
│   └── explicacion.jpg
│
└── 07-cqrs/
    ├── index.php        ← Ejercicio: CommandBus + UpdateProductCommand
    └── explicacion.jpg
```

## ▶️ Cómo ejecutar

Requiere PHP 8.1+ con extensión `pdo_sqlite` activada.

```bash
# Ejecutar un ejercicio individual
php 01-monolitica/index.php

# Ejecutar todos
for dir in */; do echo "=== $dir ==="; php "$dir/index.php"; done
```

---

## 📌 Resumen de cada ejercicio

### 1. Arquitectura Monolítica
**Extensión del blog en PHP.**
- `createPost(title, body)` — inserta en DB con validación
- `deletePost(id)` — elimina por ID
- Validación centralizada: título no vacío y < 100 caracteres
- **Reflexión:** si otro módulo necesita la misma validación, hay que copiar la función,
  lo cual genera duplicación — señal del acoplamiento inherente al monolito.

### 2. Arquitectura en Capas (N-Tier)
**Entidad `Product` con las 4 capas.**
- `ProductRepository` → `findAll()` y `save(Product)`
- `CreateProductUseCase` → valida precio > 0
- `ProductController` → método `store(array $data)`
- **Respuesta a la pregunta:** para guardar en archivo basta crear `FileProductRepository`
  que implemente los mismos métodos. El `UseCase` y el `Controller` **no cambian**.

### 3. Arquitectura de Microservicios
**`ApiGateway` con enrutamiento y resiliencia.**
- Enruta por campo `service` → URL del microservicio correspondiente
- Timeout de 3 segundos con error estándar `504` si no responde
- Registra cada petición: método, servicio, tiempo de respuesta (ms)
- Respuesta de error estandarizada con código y mensaje

### 4. Arquitectura Orientada a Eventos
**`EventBus` extendido.**
- Evento `user.registered` con 3 listeners: email, DB, analytics
- `unsubscribe($event, $handler)` — elimina un listener por referencia
- `subscribeOnce($event, $handler)` — se auto-elimina tras el primer disparo

### 5. Arquitectura Hexagonal
**Puerto de notificaciones intercambiable.**
- `NotificationPort` con método `send(to, message)`
- `EmailNotification` — simula envío por email
- `SmsNotification` — simula envío por SMS (trunca a 160 chars)
- `NullNotification` — no-op con registro interno para tests
- `SendWelcomeUseCase` — usa el puerto; mismo código con los 3 adaptadores

### 6. MVC
**CRUD completo de tareas (`TaskModel`, `TaskView`, `TaskController`).**
- `index()` — lista con ✓/✗ según estado
- `store($data)` — valida título antes de crear
- `update($id, $data)` — actualiza título o estado
- `destroy($id)` — elimina por ID
- `create()` — retorna formulario HTML

### 7. CQRS — Command Bus
**`CommandBus` genérico con manejo de errores.**
- `register(commandClass, handler)` — registra un handler por clase
- `dispatch(command)` — enruta al handler correcto por `get_class()`
- Lanza `CommandBusException` si no hay handler registrado
- `UpdateProductCommand` + handler con validación y re-proyección al Read DB

---

*Explicaciones escritas a mano adjuntas como imágenes en cada carpeta.*
