[English](README.md) | [Português](README.pt.md)

![PHP](https://img.shields.io/badge/PHP-%20^8.3-777BB4)
![PHPStan-Level](https://img.shields.io/badge/PHPStan-Level%209-224488)
![Pest-php](https://img.shields.io/badge/Tests-Passed-019733)
![License](https://img.shields.io/badge/License-MIT-777)

# Event

Dispatcher de eventos leve com correspondência de padrões wildcard e
deduplicação automática. Despache eventos baseados em strings, registre
listeners invocáveis e carregue configurações de arquivos PHP — sem camadas de
cache.

## ✨ Recursos

- **Despacho de eventos baseado em strings**  
  Eventos são strings simples, sem necessidade de classes ou enums.

- **Correspondência de padrões wildcard**  
  Registre listeners em `post.*` para capturar todos os `post.created`,
  `post.updated`, etc.

- **Deduplicação automática**  
  A mesma instância de listener em `post.created` e `post.*` executa apenas uma
  vez por despacho. Instâncias distintas da mesma classe são independentes.

- **Carregamento de listeners por arquivo**  
  Carregue mapeamentos de listeners de arquivos de configuração PHP para um
  bootstrap limpo.

- **Alta performance**  
  Eventos exatos usam busca O(1); padrões wildcard são compilados uma única vez
  no registro.

- **Agnóstico de framework**  
  Funciona em qualquer projeto PHP 8.3+.

- **Helpers globais**  
  `event()` e `events()` para despacho rápido sem instanciação.

---

## 📦 Instalação

```bash
composer require stougeiro/event
```

---

## 📐 Regras de nome de evento

Nomes de eventos seguem um padrão estrito para consistência e correspondência
regex rápida.

### Estrutura

```
segment.separated.by.dots
```

**Segmentos**: apenas caracteres alfanuméricos (`a-z`, `A-Z`, `0-9`)  
**Separadores**: `.`, `:`, ou `-`  
**Wildcard**: `*` permitido sozinho ou no final  

### Nomes válidos

| Nome | Descrição |
|---|---|
| `*` | Wildcard global (todos os eventos) |
| `post.created` | Notação com ponto |
| `user:registered` | Separador com dois-pontos |
| `order-item.placed` | Separador com hífen |
| `app.module.event` | Múltiplos segmentos |
| `post.*` | Wildcard no final |
| `user:*` | Wildcard com dois-pontos |

### Nomes inválidos

| Nome | Motivo |
|---|---|
| `post created` | Espaço não permitido |
| `.post.created` | Não pode começar com separador |
| `post.created.` | Não pode terminar com separador |
| `post..created` | Separador duplicado |
| `post.*.detail` | Wildcard fora do final |

### Comportamento do despacho

`dispatch()` não valida o nome do evento. Nomes desconhecidos ou malformados são
silenciosamente ignorados quando nenhum listener corresponde. Wildcards são
apenas para escuta: chamar `dispatch('post.*', [])` lança `EventException`.

---

## 🚀 Uso

Dois caminhos: **instância** ou **helper global**.

### Caminho 1: instância

```php
use STDW\Event\EventManager;

$em = new EventManager();

$em->listen('order.created', new SendEmailListener());
$em->dispatch('order.created', ['id' => 42]);
```

### Caminho 2: helpers globais

```php
events()->listen('order.created', new SendEmailListener());
event('order.created', ['id' => 42]);
```

| Função | Retorno | Uso |
|---|---|---|
| `events()` | `EventManager` | Registrar listeners, carregar config |
| `event($name, $data)` | `void` | Atalho para despacho |

```php
// Registrar
events()->listen('user.*', new AuditListener());

// Ou carregar de arquivo
events()->load(__DIR__ . '/events.php');

// Despachar
event('user.created', ['action' => 'created']);
```

Ambos compartilham a mesma instância de `EventManager` — listeners registrados
via `events()` são acionados por `event()`.

### Listeners wildcard

```php
events()->listen('user.*', new AuditListener());

event('user.created', ['action' => 'created']);
event('user.deleted', ['action' => 'deleted']);
// Ambos acionam o mesmo listener
```

### Deduplicação: mesma instância, múltiplos eventos

```php
$logger = new LoggingListener();

events()->listen('post.created', $logger);
events()->listen('post.*', $logger);

event('post.created', ['title' => 'Hello']);
// LoggingListener executa UMA vez, não duas
```

### Carregar de arquivo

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
// SendEmailListener: ✅ (exato)
// OrderListener: ✅ (via order.*)
```

Cada classe de listener é instanciada uma vez por chamada de `load()`, então uma
classe reutilizada em uma entrada exata e uma wildcard ainda executa apenas uma
vez por despacho.

### Wildcard global: escutar todos os eventos

```php
events()->listen('*', new AuditListener());

event('post.created', ['id' => 1]);
event('user.deleted', ['id' => 2]);
// AuditListener acionado para ambos
```

---

## 🧠 Por quê?

Sistemas de eventos não precisam ser complexos. Esta biblioteca oferece um
dispatcher que combina eventos baseados em strings, correspondência wildcard e
deduplicação automática — sem camadas de cache, filas ou abstrações pesadas.

Ao usar a identidade do listener como chave de mesclagem, a mesma instância é
eliminada naturalmente no registro e na resolução. Instâncias distintas da mesma
classe permanecem independentes. O resultado é um dispatcher previsível e de
alta performance que funciona em qualquer ambiente PHP 8.3+.

---

## 🤝 Contribuições

Contribuições são bem-vindas.
Fique à vontade para abrir issues ou enviar pull requests.

<br>

[<img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" width="170"/>](https://www.buymeacoffee.com/stougeiro)
