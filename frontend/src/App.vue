<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { calculateCart, fetchCatalog } from './api'

const catalog = ref(null)
const loadError = ref('')

const qty = reactive({})        // productId -> количество
const registered = ref(false)
const promoCode = ref('')
const delivery = ref('regular')

const calculating = ref(false)
const result = ref(null)
const errors = ref([])

onMounted(async () => {
  try {
    catalog.value = await fetchCatalog()
  } catch (e) {
    loadError.value = e.message
  }
})

const products = computed(() => catalog.value?.products ?? [])
const settings = computed(() => catalog.value?.settings ?? {})
const selected = computed(() => products.value.filter((p) => (qty[p.id] ?? 0) > 0))

function categoryName(product) {
  const cats = catalog.value?.categories ?? []
  // Товар может лежать в нескольких категориях — показываем все
  return product.categoryIds
    .map((id) => cats.find((c) => c.id === id)?.name)
    .filter(Boolean)
    .join(', ')
}

function entityLabel(product) {
  const le = catalog.value?.legalEntities ?? {}
  const name = le[product.legalEntity] ?? product.legalEntity
  return name.replace(/^ООО\s+«(.+)»$/, '$1') // короткий бейдж: «СпортПит», «СпортМерч»
}

function inc(id, step = 1) {
  qty[id] = Math.min((qty[id] ?? 0) + step, 999)
}

function dec(id) {
  qty[id] = Math.max((qty[id] ?? 0) - 1, 0)
}

const hasItems = computed(() => selected.value.length > 0)

async function calculate() {
  if (!hasItems.value) return
  calculating.value = true
  errors.value = []
  result.value = null
  try {
    const payload = {
      items: selected.value.map((p) => ({ productId: p.id, qty: qty[p.id] })),
      registered: registered.value,
      delivery: delivery.value,
    }
    const code = promoCode.value.trim()
    if (code !== '') payload.promoCode = code

    const { ok, data } = await calculateCart(payload)
    if (ok) {
      result.value = data
    } else if (data?.errors) {
      errors.value = Object.entries(data.errors).flatMap(([field, messages]) =>
        messages.map((m) => `${field}: ${m}`),
      )
    } else {
      errors.value = [data?.message ?? `Ошибка HTTP`]
    }
  } catch (e) {
    errors.value = [e.message]
  } finally {
    calculating.value = false
  }
}

const money = (n) => `${(n ?? 0).toLocaleString('ru-RU')} ₽`

const deliveryHint = computed(() => {
  const s = settings.value
  if (!s.deliveryPrices) return ''
  const free = s.freeDeliveryThreshold
    ? `обычная бесплатно от ${money(s.freeDeliveryThreshold)}`
    : ''
  return `обычная — ${money(s.deliveryPrices.regular)}, экспресс — ${money(s.deliveryPrices.express)}${free ? `, ${free}` : ''}`
})

const giftHint = computed(() =>
  settings.value.giftThreshold ? `подарок от ${money(settings.value.giftThreshold)}` : '',
)
</script>

<template>
  <div class="page">
    <header class="header">
      <h1>Корзина</h1>
      <p class="subtitle">Магазин спортивного питания и мерча · оплата двумя юрлицами</p>
    </header>

    <div v-if="loadError" class="errors">{{ loadError }}</div>

    <div v-else class="layout">
      <section class="catalog">
        <h2>Товары</h2>
        <div class="products">
          <div v-for="p in products" :key="p.id" class="product" :class="{ inCart: (qty[p.id] ?? 0) > 0 }">
            <div class="product-info">
              <div class="product-name">{{ p.name }}</div>
              <div class="product-meta">
                <span class="badge">{{ categoryName(p) }}</span>
                <span class="badge badge-muted">{{ entityLabel(p) }}</span>
              </div>
              <div class="product-price">{{ money(p.price) }}</div>
            </div>
            <div class="stepper">
              <button type="button" @click="dec(p.id)" :disabled="(qty[p.id] ?? 0) === 0">−</button>
              <span class="qty">{{ qty[p.id] ?? 0 }}</span>
              <button type="button" @click="inc(p.id)">+</button>
            </div>
          </div>
        </div>
      </section>

      <aside class="panel">
        <h2>Условия заказа</h2>

        <label class="option">
          <input type="checkbox" v-model="registered" />
          Зарегистрированный покупатель <span class="hint">(−5%)</span>
        </label>

        <label class="option">
          Промокод
          <input type="text" v-model="promoCode" placeholder="WINTER15" class="text-input" />
        </label>

        <fieldset class="option">
          <legend>Доставка</legend>
          <label>
            <input type="radio" value="regular" v-model="delivery" />
            Обычная — {{ money(settings.deliveryPrices?.regular ?? 0) }}
          </label>
          <label>
            <input type="radio" value="express" v-model="delivery" />
            Экспресс — {{ money(settings.deliveryPrices?.express ?? 0) }}
          </label>
          <p class="hint">{{ deliveryHint }}</p>
          <p class="hint">{{ giftHint }}</p>
        </fieldset>

        <button type="button" class="calculate" @click="calculate" :disabled="!hasItems || calculating">
          {{ calculating ? 'Считаем…' : 'Рассчитать корзину' }}
        </button>

        <div v-if="errors.length" class="errors">
          <p v-for="(e, i) in errors" :key="i">{{ e }}</p>
        </div>

        <div v-if="result" class="result">
          <h2>Расчёт</h2>

          <table class="lines">
            <thead>
              <tr>
                <th>Товар</th>
                <th>Кол-во</th>
                <th>Цена</th>
                <th>Скидка</th>
                <th>Итого</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in result.items" :key="item.productId">
                <td>
                  {{ item.name }}
                  <ul v-if="item.discountReasons.length" class="reasons">
                    <li v-for="(r, i) in item.discountReasons" :key="i">{{ r }}</li>
                  </ul>
                </td>
                <td>{{ item.qty }}</td>
                <td>{{ money(item.unitPrice) }}</td>
                <td>{{ item.discountPercent ? `−${item.discountPercent}%` : '—' }}</td>
                <td>{{ money(item.lineTotal) }}</td>
              </tr>
            </tbody>
          </table>

          <div class="totals">
            <div class="row"><span>Товары после скидок</span><b>{{ money(result.itemsTotal) }}</b></div>
            <div class="row" v-if="result.promo">
              <span>Промокод {{ result.promo.code }} ({{ result.promo.percent }}%)</span>
              <b>−{{ money(result.promo.discount) }}</b>
            </div>
            <div class="row" v-if="result.gift">
              <span>🎁 Подарок: {{ result.gift.name }}</span>
              <b>0 ₽</b>
            </div>
            <div class="row">
              <span>Доставка ({{ result.delivery.type === 'express' ? 'экспресс' : 'обычная' }})</span>
              <b>{{ result.delivery.free ? 'бесплатно' : money(result.delivery.price) }}</b>
            </div>
            <div class="row total"><span>Итого к оплате</span><b>{{ money(result.total) }}</b></div>
          </div>

          <h3>Платежи</h3>
          <div class="payments">
            <div class="row" v-for="p in result.payments" :key="p.legalEntity">
              <span>{{ p.legalEntity }}</span><b>{{ money(p.amount) }}</b>
            </div>
          </div>
        </div>
      </aside>
    </div>
  </div>
</template>
