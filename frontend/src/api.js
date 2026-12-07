/**
 * Клиент API корзины. В dev-режиме /api проксируется Vite на Yii-сервер.
 */

export async function fetchCatalog() {
  const res = await fetch('/api/catalog')
  if (!res.ok) throw new Error(`Не удалось загрузить каталог (HTTP ${res.status})`)
  return parseJson(res)
}

export async function calculateCart(payload) {
  const res = await fetch('/api/cart/calculate', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  })
  const data = await parseJson(res)
  // Пустое или не-JSON тело (502/504 от прокси, HTML-ошибка) превращаем
  // в понятное сообщение вместо "Unexpected end of JSON input".
  if (!res.ok && data === null) {
    return { ok: false, status: res.status, data: { message: `Сервис недоступен (HTTP ${res.status})` } }
  }
  return { ok: res.ok, status: res.status, data }
}

async function parseJson(res) {
  const text = await res.text()
  if (!text) return null
  try {
    return JSON.parse(text)
  } catch {
    return null
  }
}
