# Анализ решения и описание по стандарту ASD-STE100

Документ из двух частей:

- **Часть 1** — инженерный анализ решения: сильные стороны, риски, что бы улучшить.
- **Часть 2** — описание сервиса на английском языке по правилам ASD-STE100
  (Simplified Technical English, Part 1 — Writing Rules; технические имена
  сохраняются по правилам 1.3–1.5) с самопроверкой соответствия.

---

## Часть 1. Анализ решения

### 1.1. Архитектура

Три слоя с разной степенью чистоты:

```
controllers/  +  models/          ← Yii2: HTTP, роутинг, DI, валидация, JSON-ошибки
services/                         ← чистый PHP: правила расчёта, без фреймворка
domain/                           ← readonly-объекты: Product, Category, PromoCode
```

Зависимости направлены строго вниз: контроллеры знают о сервисах, сервисы —
о домене, домен не знает ни о ком. Время вынесено в интерфейс `Clock`
(`SystemClock` в проде, `FixedClock` в тестах) — расчёт воспроизводим на
фиксированную дату, тесты не «плывут» с датами каталога.

### 1.2. Сильные стороны

1. **Тестируемость.** Ядро расчёта — обычные классы: конструируются в тестах
   вручную, без приложения Yii. 47 тестов / 748 проверок покрывают каждое
   правило ТЗ отдельным кейсом (границы дат, скрытые категории, max вместо
   суммы, пороги включительно, деление платежей, пример заказчика) и главный
   инвариант «сумма платежей равна итогу» на случайных корзинах.
2. **Деньги — целые.** Все суммы `int`, float участвует только в промежуточном
   `round()` для процента. Нет накопления ошибок плавающей точки.
3. **Воспроизводимость.** `FixedClock` + эталонные кейсы: тесты, curl и
   фронтенд дают одинаковые числа — это и было критерием приёмки.
4. **Явный DI.** Контейнер Yii2 не умеет автосвязывание — зависимости прописаны
   руками в `config/web.php`; граф зависимостей виден в одном файле.
5. **Решения зафиксированы.** Каждая интерпретация ТЗ записана
   (README + `DECISIONS.md`) с отвергнутой альтернативой — на созвоне можно
   сверить точечно, а не «вспоминать».

### 1.3. Риски и условности

1. **`registered` — флаг из тела запроса.** Любой клиент может получить −5%,
    послав `true`. Для тестового задания — осознанное упрощение; в проде скидка
    должна следовать из аутентификации, а не из входных данных.
2. **Интерпретации ТЗ.** Пороги от суммы *после* скидок, деление промокода
   *пропорционально* между юрлицами, «не суммируются» только про акции
   категорий, скрытая категория гасит только *свою* акцию. Решения
   аргументированы, но это всё же интерпретации — ТЗ прямо предлагает их
   обсудить на созвоне.
3. **Округление на единицу × qty.** Строка 2×3499 с 15% даёт (3499−525)×2 = 5948 ₽,
   тогда как округление по строке целиком дало бы 5948.30 → 5948 ₽ — здесь
   совпало, но в общем случае расхождение до 1 ₽ на строку. Выбранный способ
   проще объяснить покупателю, но это конвенция.
4. **Каталог читается в конструкторе репозитория.** JSON парсится на каждый
   запрос (PHP без демонов). Для файла в несколько КБ — нормально; при росте
   каталога понадобится кэш/OPcache-шаринг. Невалидный JSON уронит все запросы
   с 500 — схемы каталога нет.
5. **Нет HTTP-функциональных тестов.** API проверен curl'ом вручную; автотесты
   доходят до сервисов и формы валидации, но не до контроллера по HTTP.
   Следующий шаг — тесты на уровне `yii\web\Application` или CI с curl-смоук.
6. **Нет Docker/CI** — для сдачи тестового не критично, но в реальном проекте
   это первое, что добавил бы.

### 1.4. Соответствие ТЗ

Все правила покрыты кодом и тестами: 5% регистрации; акции с наследованием,
максимумом и скрытием; промокоды (срок, мин. сумма); подарок и бесплатная
доставка от порога; экспресс всегда платный; два платежа по юрлицам; целые
рубли; московское время. Неоднозначные места решены и записаны. Требования
к сдаче выполнены: коммиты по ходу работы, README с запуском/тестами/
решениями/временем/использованием ИИ.

---

## Часть 2. Technical description (ASD-STE100)

### 0. Scope

This part describes the service in Simplified Technical English.
The text follows the writing rules of ASD-STE100 Part 1.
The text keeps the technical names of the domain (rule 1.3).

### 1. Purpose

This service calculates the cost of a cart in an online store.
The store sells sports nutrition products and merchandise.
Two legal entities sell the products.
Therefore, the system divides the payment into two payments.

### 2. System parts

The system has two parts:

- a backend service: PHP 8.2 or later, with the Yii2 framework.
- a web page for the cart: Vue 3 with Vite.

The backend gives a JSON API.
A JSON file contains the catalog.
The system does not use a database.

### 3. Catalog data

The file `backend/data/catalog.json` contains this data:

- categories. Each category has an ID, a parent ID, a hidden flag, and
  promotion data for some categories.
- products. Each product has an ID, a name, a price, category IDs, and a
  legal entity key.
- promo codes. Each promo code has a percent, validity dates, and a minimum
  order amount. Some promo codes have no minimum order amount.
- settings. Delivery prices, the gift threshold, the free delivery threshold,
  and the gift product.

All prices are whole numbers of rubles.
All dates use the Europe/Moscow time zone.
The date ranges are inclusive.

### 4. Discount rules

The system applies these discounts:

- Registered customers get a 5% discount.
- A category promotion gives a percent discount. The promotion also acts on
  the child categories. The date range limits the promotion. A hidden
  category does not give its promotion.
- A product can be in several categories. The system takes the maximum
  promotion. It does not add the promotions.
- A promo code gives a percent discount on the order total. The validity
  dates and the minimum order amount limit the promo code.

The line discount percent = 5% + the best category promotion.

### 5. Calculation procedure

The `CartCalculator` service calculates the cart:

1. Read the cart lines from the request.
2. For each line, calculate the discount percent:
   - Add 5% if the customer is registered.
   - Search the category chains of the product for promotions that are active
     and not hidden.
   - Take the maximum promotion percent.
3. Calculate the discount for one unit in whole rubles. Multiply by the
   quantity.
4. Sum the line totals for each legal entity.
5. If the request has a promo code:
   - Check the validity dates and the minimum order amount.
   - Split the discount between the legal entities. Give a proportional share
     to each entity. Round each share.
6. Subtract the promo discount from the items total. This gives the goods total.
7. If the goods total is not less than the gift threshold, add the gift. The
   gift is a product line with price 0.
8. Make the regular delivery free if the goods total is not less than the
   free delivery threshold. Express delivery is never free.
9. Add the delivery price to the largest payment.
10. Calculate the total. Return the result as JSON.

### 6. API

#### 6.1 POST /api/cart/calculate

The request body is JSON:

```json
{
  "items": [{"productId": "whey-1", "qty": 2}],
  "registered": true,
  "promoCode": "WINTER15",
  "delivery": "regular"
}
```

The response contains:

- `items`: the cart lines. Each line has the price, the discount percent, the
  discount reasons, and the line total.
- `itemsTotal`: the sum of the line totals.
- `promo`: the promo code result, or null.
- `goodsTotal`: itemsTotal minus the promo discount.
- `gift`: the gift product, or null.
- `delivery`: the type, the price, and the free status.
- `payments`: one payment for each legal entity.
- `total`: goodsTotal plus the delivery price.

#### 6.2 GET /api/catalog

This endpoint returns the catalog for the web page: products, categories,
legal entities, and settings. It does not return the promotion data.

### 7. Errors

The API returns the HTTP code 422 when:

- The cart is empty.
- The quantity is not in the range 1 to 999.
- The product ID is not known.
- The delivery type is not regular or express.
- The promo code is not valid. Reasons: unknown code, date range, minimum
  order amount.

The response body contains the errors. Example:

```json
{"errors": {"promoCode": ["Промокод «GREET10» действует от суммы заказа 3000 ₽"]}}
```

### 8. Tests

The test suite has 47 tests with 748 checks. Run the tests with this command:

```bash
cd backend && composer tests
```

The tests cover:

- line discounts: nested categories, the maximum rule, hidden categories,
  date ranges
- promo codes: date range, minimum order amount, boundary cases
- the gift and the delivery: thresholds, express delivery
- the payment split: the delivery price on the largest payment
- integration cases with a fixed clock
- request validation

### 9. Restrictions

- The service does not check the identity of the customer. The `registered`
  flag comes from the request.
- CSRF protection is off. The API is stateless.
- The system reads the catalog file for each request.
- The service calculates prices. It does not create orders and does not take
  payments.

### 10. Technical names

This text uses these technical names (rules 1.3–1.5): PHP, Yii2, Vue, Vite,
JSON, API, HTTP, CSRF, POST, GET, `CartCalculator`, `productId`, `qty`,
`promoCode`, `itemsTotal`, `goodsTotal`, Europe/Moscow, and the product IDs
of the catalog.

### 11. Rule compliance (self-check)

| ASD-STE100 rule (Part 1) | Application in this text |
|---|---|
| Section 1: approved words; words only as the approved part of speech | Common verbs only: read, add, check, give, make, take, return, contain, split, sum, subtract, sell, pay, calculate, run, cover. Domain nouns (discount, promotion, cart, gift) stay as technical names. |
| Rules 1.3–1.5: technical names | Kept: PHP, Yii2, JSON, API, `CartCalculator`, field names, product IDs. |
| Rule 1.6: no -ing forms | The text has no -ing forms. Example fix: "the file containing the catalog" → "a JSON file contains the catalog". |
| Section 3: verbs, tense, voice | Active voice in all sentences. Simple present tense only. |
| Section 4: sentence length | Procedures: no more than 20 words per sentence. Descriptions: no more than 25 words per sentence. |
| Section 5: procedures | One instruction per sentence. Steps in the imperative ("Read", "Check", "Add"). |
| Section 6: descriptive writing | Short paragraphs, no more than 6 sentences. One topic per paragraph. |
| No colloquialisms, no metaphors, no jokes | None. |

Note: ASD-STE100 Part 2 contains the approved dictionary (about 900 words).
This text uses a common technical vocabulary in the STE style. A formal audit
of every word against the dictionary is not part of this document.
