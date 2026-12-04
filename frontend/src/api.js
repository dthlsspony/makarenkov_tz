/**
 * Клиент API корзины. В dev-режиме /api проксируется Vite на Yii-сервер.
 */
export async function fetchCatalog() {
  const res = await fetch('/api/catalog')
  if (!res.ok) throw new Error(`Не удалось загрузить каталог (HTTP ${res.status})`)
  return res.json()
}

export async function calculateCart(payload) {
  const res = await fetch('/api/cart/calculate', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  })
  const data = await res.json()
  return { ok: res.ok, status: res.status, data }
}
