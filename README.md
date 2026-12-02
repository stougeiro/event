[English](README.md) | [Português](README.pt.md)

![PHP](https://img.shields.io/badge/PHP-%20^8.3-777BB4)
![PHPStan-Level](https://img.shields.io/badge/PHPStan-Level%209-224488)
![Pest-php](https://img.shields.io/badge/Tests-Passed-019733)
![License](https://img.shields.io/badge/License-MIT-777)

# Event

Lightweight event dispatcher with wildcard pattern matching and automatic deduplication. Dispatch string-based events, register invokable listeners, and load configurations from PHP files — all with zero cache overhead.

## ✨ Features

- **String-based event dispatching**  
  Events are simple strings, no classes or enums required.

- **Wildcard pattern matching**  
  Register listeners on `post.*` to catch all `post.created`, `post.updated`, etc.

- **Automatic deduplication**  
  The same listener instance on `post.created` and `post.*` executes only once per dispatch. Distinct instances of the same class are independent.

- **File-based listener loading**  
  Load listener mappings from PHP config files for clean bootstrapping.

- **High performance**  
  Exact events use O(1) lookup; wildcard patterns are compiled once at registration.

- **Framework-agnostic**  
  Works with any PHP 8.3+ project.

- **Global helpers**  
  `event()` and `events()` for quick dispatch without instantiation.

---

## 📦 Installation

```bash
composer require stougeiro/event
```

---

## 📐 Event Name Rules

Event names must follow a strict pattern for consistency and fast regex matching.

### Structure

```
segment.separated.by.dots
```

**Segments**: alphanumeric characters only (`a-z`, `A-Z`, `0-9`)  
**Separators**: `.`, `:`, or `-`  
**Wildcard**: `*` allowed alone or at the end  

### Valid Names

| Name | Description |
|---|---|
| `*` | Global wildcard (all events) |
| `post.created` | Standard dot notation |
| `user:registered` | Colon separator |
| `order-item.placed` | Hyphen separator |
| `app.module.event` | Multiple segments |
| `post.*` | Wildcard at end |
| `user:*` | Wildcard with colon |

### Invalid Names

| Name | Reason |
|---|---|
| `post created` | Space not allowed |
| `.post.created` | Cannot start with separator |
| `post.created.` | Cannot end with separator |
| `post..created` | Double separator |
| `post.*.detail` | Wildcard not at end |

### Dispatch behavior

`dispatch()` does not validate the event name. Unknown or malformed names are
silently ignored when no listener matches. Wildcards are listen-only: calling
`dispatch('post.*', [])` throws `EventException`.

---

## 🚀 Usage

Two paths: **instance** or **global helper**.

### Path 1: Instance

```php
use STDW\Event\EventManager;

$em = new EventManager();

$em->listen('order.created', new SendEmailListener());
$em->dispatch('order.created', ['id' => 42]);
```

### Path 2: Global helpers

```php
events()->listen('order.created', new SendEmailListener());
event('order.created', ['id' => 42]);
```

| Function | Returns | Use |
|---|---|---|
| `events()` | `EventManager` | Register listeners, load config |
| `event($name, $data)` | `void` | Dispatch shorthand |

```php
// Register
events()->listen('user.*', new AuditListener());

// Or load from file
events()->load(__DIR__ . '/events.php');

// Dispatch
event('user.created', ['action' => 'created']);
```

Both share the same `EventManager` instance — listeners registered via `events()` are triggered by `event()`.

### Wildcard listeners

```php
events()->listen('user.*', new AuditListener());

event('user.created', ['action' => 'created']);
event('user.deleted', ['action' => 'deleted']);
// Both trigger the same listener
```

### Deduplication: same instance, multiple events

```php
$logger = new LoggingListener();

events()->listen('post.created', $logger);
events()->listen('post.*', $logger);

event('post.created', ['title' => 'Hello']);
// LoggingListener executes ONCE, not twice
```

### Load from file

```php
// events.php
return [
    '*'               => [GlobalAuditListener::class],
    'order.created'   => [SendEmailListener::class],
    'order.paid'      => [UpdateInventoryListener::class],
    'order.*'         => [OrderListener::class],
];

// bootstrap
events()->load(__DIR__ . '/events.php');
event('order.created', ['id' => 42]);
// GlobalAuditListener: ✅ (via *)
// SendEmailListener: ✅ (exact)
// OrderListener: ✅ (via order.*)
```

Each listener class is instantiated once per `load()` call, so a class reused by
an exact and a wildcard entry still executes only once per dispatch.

### Global wildcard: listen to all events

```php
events()->listen('*', new AuditListener());

event('post.created', ['id' => 1]);
event('user.deleted', ['id' => 2]);
// AuditListener triggered for both
```

---

## 🧠 Why?

Event systems don't need to be complex. This library provides a dispatcher that combines string-based events, wildcard matching, and automatic deduplication — without cache layers, queues, or heavy abstractions.

By using listener identity as the merge key, the same instance is eliminated naturally at registration and resolution time. Distinct instances of the same class remain independent. The result is a predictable, high-performance dispatcher that works in any PHP 8.3+ environment.

---

## 🤝 Contributions

Contributions are welcome.
Feel free to open issues or submit pull requests.

<br>

[<img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" width="170"/>](https://www.buymeacoffee.com/stougeiro)
