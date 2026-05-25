# Laravel Products API

REST API для каталога товаров с поддержкой постраничной выдачи и фильтрации.

## Требования

- Docker
- Docker Compose

## Установка и запуск

```bash
# Клонировать репозиторий
git clone <repo-url>

# Запустить контейнеры
docker compose up -d

# Выполнить миграции
docker compose exec app php artisan migrate

# Заполнить тестовыми данными (опционально)
docker compose exec app php artisan db:seed
```

Приложение будет доступно по адресу: http://localhost:8000

API endpoint: `GET /api/products`

## API

### Получение списка товаров

`GET /api/products`

#### Параметры фильтрации:

| Параметр | Тип | Описание |
|----------|-----|----------|
| `category_id` | integer | Фильтр по ID категории |
| `min_price` | numeric | Минимальная цена |
| `max_price` | numeric | Максимальная цена |
| `in_stock` | boolean | Наличие на складе (1 - в наличии, 0 - отсутствует) |
| `per_page` | integer | Количество товаров на странице (по умолчанию 20, макс 100) |
| `page` | integer | Номер страницы |

#### Пример запроса:

```bash
curl "http://localhost:8000/api/products?category_id=1&min_price=100&max_price=1000&in_stock=1"
```

#### Ответ:

```json
{
    "current_page": 1,
    "data": [
        {
            "id": 1,
            "name": "Товар 1",
            "sku": "SKU-001",
            "price": "150.00",
            "category_id": 1,
            "total_stock": 100,
            "category_name": "Электроника",
            "category_slug": "electronics"
        }
    ],
    "first_page_url": "...",
    "from": 1,
    "last_page": 5,
    "last_page_url": "...",
    "links": [...],
    "next_page_url": "...",
    "path": "http://localhost:8000/api/products",
    "per_page": 20,
    "prev_page_url": null,
    "to": 20,
    "total": 100
}
```

## Архитектурные решения

### Выбор Query Builder вместо Eloquent

Для эндпоинта каталога товаров выбран Query Builder вместо Eloquent из-за:

1. **Производительность**: Query Builder дает прямой контроль над SQL-запросом, что критично при работе с ~1M записей
2. **Избежание N+1**: Загрузка всех необходимых данных (категория, остаток) в одном запросе через JOIN-ы
3. **Агрегация**: Использование агрегатных функций (SUM для остатка) напрямую в запросе
4. **Индексы**: Оптимизация запросов через составные индексы

### Индексы БД

- `products.category_id` - для фильтрации по категории
- `products.price` - для фильтрации по цене
- `products.is_active, products.category_id` - составной индекс для быстрой выборки активных товаров по категории
- `stocks.product_id, stocks.quantity` - для расчета остатка

### Структура проекта

```
app/
├── Http/
│   ├── Controllers/Api/ProductController.php
│   └── Requests/ProductIndexRequest.php
├── Models/
│   ├── Category.php
│   ├── Product.php
│   └── Stock.php
└── Services/ProductService.php
```
