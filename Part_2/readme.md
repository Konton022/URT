# Архитектурная структура Bitrix

```
local/
├── php_interface/
│   ├── include/
│   │   └── events/
│   │       ├── init.php              # Подключается в init.php корня
│   │       └── order_handler.php     # Обработчик события заказа
│   └── init.php                      # Подключает include/events/init.php
```

## Подключение

В файле `local/php_interface/init.php`:

```php
require_once __DIR__ . '/include/events/init.php';
```

## Фоновая отправка через агента

1. **Агент** запускается каждые 5-15 минут через Bitrix (CAgent)
2. Обрабатывает заказы с `IS_SYNC_B24 = 'P'` (Pending)
3. После успешной отправки статус меняется на 'Y'
4. При ошибке статус остается 'N' — повтор попытки через следующий запуск

### Регистрация агента

Через админку: **Настройки → Прочее → Агенты** или кодом:

```php
CAgent::Add([
    'MODULE_ID' => '',
    'NAME' => 'Синхронизация заказов',
    'FUNC' => 'OrderExternalSyncHandler::syncPendingOrders',
    'AGENT_INTERVAL' => 300, // 5 минут
]);
```

## Статус синхронизации

Использовать существующее поле `IS_SYNC_B24`:
- 'N' — не отправлен (по умолчанию)
- 'P' - ожидает отправки
- 'Y' — отправлен успешно
- 'E' — ошибка отправки

## Логи ошибок

`local/logs/external_sync_error.log` через Bitrix Logger.
