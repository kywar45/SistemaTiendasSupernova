<template>
  <q-page class="sales-page">
    <section class="sales-feed">
      <div class="sales-filters">
        <q-input
          v-model="selectedDate"
          type="date"
          outlined
          dense
          class="date-input"
          @update:model-value="loadSales"
        />
        <q-input
          v-model="searchFolio"
          outlined
          dense
          debounce="250"
          placeholder="Buscar folio..."
          class="folio-input"
          @update:model-value="loadSales"
        >
          <template #prepend>
            <q-icon name="search" />
          </template>
        </q-input>
      </div>

      <div class="feed-meta">
        <span>{{ sales.length }} notas procesadas</span>
        <span>{{ formatDate(selectedDate) }}</span>
      </div>

      <div class="sales-feed-list">
        <button
          v-for="sale in sales"
          :key="sale.folio"
          type="button"
          class="sale-card"
          :class="{ 'sale-card--active': selectedFolio === Number(sale.folio) }"
          @click="selectSale(sale)"
        >
          <span class="sale-card-folio">#{{ sale.folio }}</span>
          <span class="sale-card-ticket">{{ sale.nombre_ticket || 'Ticket' }}</span>
          <span class="sale-card-time">{{ formatSaleTime(sale.fecha) }}</span>
          <span class="payment-pill" :class="paymentClass(sale.pago_principal)">
            {{ sale.pago_principal || 'Sin pago' }}
          </span>
          <strong>{{ formatMoney(sale.monto_neto ?? sale.monto_nota) }}</strong>
        </button>

        <div v-if="!loadingSales && sales.length === 0" class="empty-state">
          No hay notas procesadas para este dia.
        </div>
      </div>

      <q-inner-loading :showing="loadingSales">
        <q-spinner color="blue-8" size="42px" />
      </q-inner-loading>
    </section>

    <section class="sale-detail">
      <template v-if="selectedSale">
        <header class="detail-hero">
          <div>
            <div class="eyebrow">Nota procesada</div>
            <h2>Folio {{ selectedSale.folio.folio }}</h2>
            <p>{{ selectedSale.folio.nombre_ticket || 'Ticket sin nombre' }}</p>
          </div>
          <div class="detail-total">
            <span>Importe</span>
            <strong>{{ formatMoney(selectedNetTotal) }}</strong>
          </div>
        </header>

        <div class="detail-summary">
          <div class="summary-tile">
            <span>Fecha</span>
            <strong>{{ formatDate(selectedSale.folio.fecha) }}</strong>
          </div>
          <div class="summary-tile">
            <span>Hora</span>
            <strong>{{ formatTime(selectedSale.folio.fecha) }}</strong>
          </div>
          <div class="summary-tile">
            <span>Piezas</span>
            <strong>{{ selectedTotalPieces }}</strong>
          </div>
          <div class="summary-tile">
            <span>Productos</span>
            <strong>{{ selectedSale.productos.length }}</strong>
          </div>
        </div>

        <div class="payment-strip">
          <span>Metodos de pago</span>
          <div class="payment-strip-items">
            <span
              v-for="(payment, index) in selectedSale.pagos"
              :key="`${payment.tipo_pago}-${payment.monto}-${index}`"
              class="payment-pill"
              :class="paymentClass(payment.tipo_pago)"
            >
              {{ payment.tipo_pago }} {{ formatMoney(payment.monto) }}
            </span>
            <span v-if="selectedSale.pagos.length === 0" class="payment-pill payment-pill--default">
              Sin pagos
            </span>
          </div>
        </div>

        <div class="detail-products">
          <div class="detail-table-wrap">
            <table class="detail-table">
              <thead>
                <tr>
                  <th>Codigo</th>
                  <th>Producto</th>
                  <th>Piezas</th>
                  <th>Devuelto</th>
                  <th>Precio venta</th>
                  <th>Importe</th>
                  <th>Devolver</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in selectedSale.productos" :key="`${item.codigo}-${item.producto}`">
                  <td class="code-cell">{{ item.codigo }}</td>
                  <td>{{ item.producto }}</td>
                  <td class="text-center">{{ item.cantidad_neta }}</td>
                  <td class="text-center return-count">
                    {{ Number(item.cantidad_devuelta || 0) }}
                  </td>
                  <td class="text-right">{{ formatMoney(item.costo_venta) }}</td>
                  <td class="text-right strong-cell">{{ formatMoney(item.importe_neto) }}</td>
                  <td class="text-center">
                    <q-btn
                      dense
                      flat
                      round
                      color="red-8"
                      icon="keyboard_return"
                      :disable="Number(item.cantidad_disponible || 0) < 1"
                      @click="openReturnDialog(item)"
                    />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <footer class="detail-footer">
          <div class="footer-note">
            <div v-if="selectedReturnTotal > 0" class="return-strip">
              <div>
                <span>Devoluciones registradas</span>
                <strong>Le debes al cliente {{ formatMoney(selectedReturnTotal) }}</strong>
              </div>
              <q-icon name="keyboard_return" />
            </div>
          </div>
          <div class="detail-actions">
            <q-btn unelevated color="red-8" label="Cancelar venta" @click="openCancelDialog" />
            <q-btn unelevated color="teal-7" label="Orden de recojo" @click="printPickupOrder" />
            <q-btn
              dense
              unelevated
              color="indigo-10"
              icon="print"
              label="Reimprimir nota"
              @click="reprintSelectedSale"
            />
          </div>
        </footer>
      </template>

      <div v-else class="empty-detail">
        <q-icon name="receipt_long" size="54px" />
        <span>Selecciona una nota para ver su detalle.</span>
      </div>

      <q-inner-loading :showing="loadingDetail">
        <q-spinner color="blue-8" size="42px" />
      </q-inner-loading>
    </section>

    <q-dialog v-model="returnDialog" persistent>
      <q-card class="return-dialog">
        <q-card-section class="return-dialog-header">
          <div>
            <div class="eyebrow">Devolucion</div>
            <h3>Devolver producto</h3>
            <p v-if="returnItem">({{ returnItem.codigo }}) {{ returnItem.producto }}</p>
          </div>
          <q-btn flat round dense icon="close" @click="closeReturnDialog" />
        </q-card-section>

        <q-card-section v-if="returnItem" class="return-dialog-body">
          <div class="return-product-summary">
            <div>
              <span>Vendidas</span>
              <strong>{{ returnItem.cantidad }}</strong>
            </div>
            <div>
              <span>Ya devueltas</span>
              <strong>{{ returnItem.cantidad_devuelta || 0 }}</strong>
            </div>
            <div>
              <span>Disponibles</span>
              <strong>{{ returnItem.cantidad_disponible }}</strong>
            </div>
            <div>
              <span>Precio venta</span>
              <strong>{{ formatMoney(returnItem.costo_venta) }}</strong>
            </div>
          </div>

          <q-input
            v-model.number="returnQuantity"
            type="number"
            outlined
            autofocus
            min="1"
            :max="Number(returnItem.cantidad_disponible || 0)"
            label="Cantidad a devolver"
            @keyup.enter="saveReturn"
          />

          <q-input
            v-model="returnReason"
            outlined
            autogrow
            label="Motivo u observacion"
            placeholder="Opcional"
          />

          <div class="return-owed">
            <span>Le debes al cliente</span>
            <strong>{{ formatMoney(returnAmount) }}</strong>
          </div>
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat color="grey-8" label="Cancelar" @click="closeReturnDialog" />
          <q-btn
            unelevated
            color="red-8"
            icon="keyboard_return"
            label="Registrar devolucion"
            :loading="savingReturn"
            @click="saveReturn"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="cancelDialog" persistent>
      <q-card class="cancel-dialog">
        <q-card-section class="cancel-dialog-header">
          <div>
            <div class="eyebrow">Cancelacion</div>
            <h3>Cancelar nota</h3>
            <p v-if="selectedSale">
              Folio {{ selectedSale.folio.folio }} -
              {{ selectedSale.folio.nombre_ticket || 'Ticket' }}
            </p>
          </div>
          <q-btn
            flat
            round
            dense
            icon="close"
            :disable="cancelingSale"
            @click="closeCancelDialog"
          />
        </q-card-section>

        <q-card-section class="cancel-dialog-body">
          <div class="cancel-warning">
            <q-icon name="warning" />
            <span
              >Esta accion sacara la nota del historial activo. Ingresa el token para
              confirmar.</span
            >
          </div>

          <q-input
            v-model="cancelToken"
            outlined
            autofocus
            type="password"
            label="Token de cancelacion"
            @keyup.enter="cancelSelectedSale"
          />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn
            flat
            color="grey-8"
            label="Cerrar"
            :disable="cancelingSale"
            @click="closeCancelDialog"
          />
          <q-btn
            unelevated
            color="red-8"
            icon="block"
            label="Cancelar nota"
            :loading="cancelingSale"
            @click="cancelSelectedSale"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="adminDialog" persistent>
      <q-card class="admin-dialog">
        <q-card-section class="admin-dialog-header">
          <div>
            <div class="eyebrow">Administracion</div>
            <h3>Notas modificadas y canceladas</h3>
            <p>Panel oculto para revision interna.</p>
          </div>
          <q-btn flat round dense icon="close" @click="closeAdminPanel" />
        </q-card-section>

        <q-card-section v-if="!adminUnlocked" class="admin-login">
          <div class="admin-lock">
            <q-icon name="admin_panel_settings" />
            <span>Ingresa el token de administrador para ver este panel.</span>
          </div>
          <q-input
            v-model="adminToken"
            outlined
            autofocus
            type="password"
            label="Token de administrador"
            @keyup.enter="unlockAdminPanel"
          />
          <div class="admin-login-actions">
            <q-btn flat color="grey-8" label="Cerrar" @click="closeAdminPanel" />
            <q-btn
              unelevated
              color="blue-8"
              label="Entrar"
              :loading="loadingAdminSales"
              @click="unlockAdminPanel"
            />
          </div>
        </q-card-section>

        <q-card-section v-else class="admin-panel">
          <div class="admin-filters">
            <q-input
              v-model="adminDate"
              type="date"
              outlined
              dense
              label="Fecha"
              @update:model-value="loadAdminSales"
            />
            <q-input
              v-model="adminSearch"
              outlined
              dense
              debounce="250"
              placeholder="Buscar folio..."
              @update:model-value="loadAdminSales"
            >
              <template #prepend>
                <q-icon name="search" />
              </template>
            </q-input>
          </div>

          <div class="admin-summary">
            <span>{{ adminSales.length }} notas encontradas</span>
            <span>Atajo: Ctrl + Shift + A</span>
          </div>

          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Folio</th>
                  <th>Ticket</th>
                  <th>Hora</th>
                  <th>Estado</th>
                  <th>Devuelto</th>
                  <th>Total neto</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="sale in adminSales" :key="sale.folio">
                  <td class="code-cell">#{{ sale.folio }}</td>
                  <td>{{ sale.nombre_ticket || 'Ticket' }}</td>
                  <td>{{ formatSaleTime(sale.fecha) }}</td>
                  <td>
                    <span class="admin-status" :class="adminStatusClass(sale)">
                      {{ adminStatusLabel(sale) }}
                    </span>
                  </td>
                  <td class="text-right">{{ formatMoney(sale.total_devuelto) }}</td>
                  <td class="text-right strong-cell">{{ formatMoney(sale.monto_neto) }}</td>
                  <td class="text-center">
                    <q-btn
                      dense
                      unelevated
                      color="blue-8"
                      icon="visibility"
                      label="Ver"
                      @click="openAdminSale(sale)"
                    />
                  </td>
                </tr>
              </tbody>
            </table>
            <div v-if="!loadingAdminSales && adminSales.length === 0" class="admin-empty">
              No hay notas modificadas o canceladas en esta fecha.
            </div>
          </div>

          <q-inner-loading :showing="loadingAdminSales">
            <q-spinner color="blue-8" size="42px" />
          </q-inner-loading>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useQuasar } from 'quasar'
import api from 'src/services/api'

const $q = useQuasar()
const today = mexicoDateInput()

const selectedDate = ref(today)
const searchFolio = ref('')
const sales = ref([])
const storeConfiguration = ref(null)
const selectedFolio = ref(null)
const selectedSale = ref(null)
const loadingSales = ref(false)
const loadingDetail = ref(false)
const returnDialog = ref(false)
const returnItem = ref(null)
const returnQuantity = ref(1)
const returnReason = ref('')
const savingReturn = ref(false)
const cancelDialog = ref(false)
const cancelToken = ref('')
const cancelingSale = ref(false)
const adminDialog = ref(false)
const adminUnlocked = ref(false)
const adminToken = ref('')
const adminDate = ref(today)
const adminSearch = ref('')
const adminSales = ref([])
const loadingAdminSales = ref(false)

const selectedTotalPieces = computed(() =>
  (selectedSale.value?.productos || []).reduce(
    (sum, product) => sum + Number(product.cantidad_neta || product.cantidad_disponible || 0),
    0,
  ),
)

const selectedReturnTotal = computed(() => Number(selectedSale.value?.total_devolver || 0))
const selectedNetTotal = computed(() =>
  Number(selectedSale.value?.folio?.monto_neto ?? selectedSale.value?.folio?.monto_nota ?? 0),
)

const returnAmount = computed(() => {
  if (!returnItem.value) return 0

  return Number(returnItem.value.costo_venta || 0) * Number(returnQuantity.value || 0)
})

onMounted(() => {
  loadSales()
  loadStoreConfiguration()
  window.addEventListener('keydown', handleAdminShortcut)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleAdminShortcut)
})

async function loadSales() {
  loadingSales.value = true

  try {
    const response = await api.listSalesHistory({
      fecha: selectedDate.value,
      q: searchFolio.value,
    })
    sales.value = response.data || []

    if (sales.value.length > 0) {
      const stillSelected = sales.value.some((sale) => Number(sale.folio) === selectedFolio.value)

      if (!stillSelected) {
        await selectSale(sales.value[0])
      }
    } else {
      selectedFolio.value = null
      selectedSale.value = null
    }
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingSales.value = false
  }
}

async function loadStoreConfiguration() {
  try {
    const response = await api.getStoreConfiguration()
    storeConfiguration.value = response.data || null
  } catch {
    storeConfiguration.value = null
  }
}

async function selectSale(sale) {
  selectedFolio.value = Number(sale.folio)
  loadingDetail.value = true

  try {
    const response = await api.getSaleHistoryDetail(sale.folio)
    selectedSale.value = response.data
  } catch (error) {
    selectedSale.value = null
    notifyError(error.message)
  } finally {
    loadingDetail.value = false
  }
}

function openReturnDialog(item) {
  const available = Number(item.cantidad_disponible || 0)

  if (available < 1) {
    notifyError('Este producto ya no tiene piezas disponibles para devolver')
    return
  }

  returnItem.value = item
  returnQuantity.value = 1
  returnReason.value = ''
  returnDialog.value = true
}

function closeReturnDialog() {
  if (savingReturn.value) return

  returnDialog.value = false
  returnItem.value = null
  returnQuantity.value = 1
  returnReason.value = ''
}

async function saveReturn() {
  if (!returnItem.value || savingReturn.value) return

  const quantity = Number(returnQuantity.value || 0)
  const available = Number(returnItem.value.cantidad_disponible || 0)

  if (quantity < 1) {
    notifyError('La cantidad a devolver debe ser mayor a cero')
    return
  }

  if (quantity > available) {
    notifyError('No puedes devolver mas piezas de las disponibles')
    return
  }

  savingReturn.value = true

  try {
    const response = await api.createSaleReturn({
      id_registro_pedido: returnItem.value.id,
      cantidad: quantity,
      motivo: returnReason.value,
    })

    $q.notify({
      type: 'positive',
      message: `Devolucion registrada. Le debes ${formatMoney(response.data?.monto_devolver || 0)}`,
    })

    const folio = selectedSale.value?.folio?.folio
    returnDialog.value = false
    returnItem.value = null
    returnQuantity.value = 1
    returnReason.value = ''

    if (folio) {
      await selectSale({ folio })
      await loadSales()
    }
  } catch (error) {
    notifyError(error.message)
  } finally {
    savingReturn.value = false
  }
}

function openCancelDialog() {
  if (!selectedSale.value) return

  cancelToken.value = ''
  cancelDialog.value = true
}

function closeCancelDialog() {
  if (cancelingSale.value) return

  cancelDialog.value = false
  cancelToken.value = ''
}

async function cancelSelectedSale() {
  if (!selectedSale.value || cancelingSale.value) return

  if (!cancelToken.value.trim()) {
    notifyError('Ingresa el token de cancelacion')
    return
  }

  cancelingSale.value = true

  try {
    const folio = selectedSale.value.folio.folio
    await api.cancelSale({
      folio,
      token: cancelToken.value,
    })

    $q.notify({
      type: 'positive',
      message: `Nota ${folio} cancelada`,
    })

    cancelDialog.value = false
    cancelToken.value = ''
    selectedFolio.value = null
    selectedSale.value = null
    await loadSales()
  } catch (error) {
    notifyError(error.message)
  } finally {
    cancelingSale.value = false
  }
}

function handleAdminShortcut(event) {
  if (event.ctrlKey && event.shiftKey && String(event.key).toLowerCase() === 'a') {
    event.preventDefault()
    openAdminPanel()
  }
}

function openAdminPanel() {
  adminDialog.value = true

  if (adminUnlocked.value) {
    loadAdminSales()
  }
}

function closeAdminPanel() {
  adminDialog.value = false
}

async function unlockAdminPanel() {
  if (loadingAdminSales.value) return

  if (!adminToken.value.trim()) {
    notifyError('Ingresa el token de administrador')
    return
  }

  adminUnlocked.value = true
  await loadAdminSales()
}

async function loadAdminSales() {
  if (!adminUnlocked.value || !adminToken.value.trim()) return

  loadingAdminSales.value = true

  try {
    const response = await api.listAdminSales({
      token: adminToken.value,
      fecha: adminDate.value,
      q: adminSearch.value,
    })
    adminSales.value = response.data || []
  } catch (error) {
    adminUnlocked.value = false
    adminSales.value = []
    notifyError(error.message)
  } finally {
    loadingAdminSales.value = false
  }
}

async function openAdminSale(sale) {
  await selectSale(sale)
  adminDialog.value = false
}

function adminStatusLabel(sale) {
  if (Number(sale.eliminada) === 1) return 'Cancelada'
  if (Number(sale.total_devuelto || 0) > 0) return 'Con devolucion'
  return 'Editada'
}

function adminStatusClass(sale) {
  if (Number(sale.eliminada) === 1) return 'admin-status--deleted'
  if (Number(sale.total_devuelto || 0) > 0) return 'admin-status--return'
  return 'admin-status--edited'
}

function reprintSelectedSale() {
  if (!selectedSale.value) return

  const sale = selectedSale.value
  const products = printableProducts(sale)

  printHtml(
    salesNotePrintHtml({
      folio: sale.folio.folio,
      ticketName: sale.folio.nombre_ticket || 'Ticket',
      date: formatDate(sale.folio.fecha),
      products,
      total: selectedNetTotal.value,
      totalPieces: selectedTotalPieces.value,
      store: storeConfiguration.value,
    }),
  )
}

function printPickupOrder() {
  if (!selectedSale.value) return

  const products = printableProducts(selectedSale.value)

  if (products.length === 0) {
    notifyError('No hay productos pendientes para la orden de recojo')
    return
  }

  printHtml(
    pickupOrderPrintHtml({
      ticketName: selectedSale.value.folio.nombre_ticket || 'Ticket',
      date: formatDate(selectedSale.value.folio.fecha),
      products,
      totalPieces: products.reduce((sum, product) => sum + Number(product.cantidad || 0), 0),
    }),
  )
}

function printableProducts(sale) {
  return (sale?.productos || [])
    .map((product) => ({
      codigo: product.codigo,
      nombre: product.producto,
      cantidad: Number(product.cantidad_neta || product.cantidad_disponible || 0),
      precio: Number(product.costo_venta || 0),
      importe: Number(product.importe_neto || 0),
    }))
    .filter((product) => product.cantidad > 0)
}

function paymentClass(paymentName = '') {
  const normalized = String(paymentName).toLowerCase()

  if (normalized.includes('efectivo')) return 'payment-pill--cash'
  if (normalized.includes('tarjeta')) return 'payment-pill--card'
  if (normalized.includes('transferencia')) return 'payment-pill--transfer'
  if (normalized.includes('deposito')) return 'payment-pill--deposit'
  if (normalized.includes('otro')) return 'payment-pill--other'

  return 'payment-pill--default'
}

function formatMoney(value) {
  return new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
  }).format(Number(value || 0))
}

function mexicoDateInput(value = new Date()) {
  const parts = new Intl.DateTimeFormat('en-US', {
    timeZone: 'America/Mexico_City',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).formatToParts(value)
  const dateParts = Object.fromEntries(parts.map((part) => [part.type, part.value]))

  return `${dateParts.year}-${dateParts.month}-${dateParts.day}`
}

function parseDate(value) {
  if (!value) return null
  const normalized = String(value).includes(' ') ? String(value).replace(' ', 'T') : value
  const date = new Date(normalized)

  return Number.isNaN(date.getTime()) ? null : date
}

function formatDate(value) {
  const date = parseDate(value)

  if (!date) return value || ''

  return new Intl.DateTimeFormat('es-MX', {
    timeZone: 'America/Mexico_City',
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  }).format(date)
}

function formatTime(value) {
  const date = parseDate(value)

  if (!date) return ''

  return new Intl.DateTimeFormat('es-MX', {
    timeZone: 'America/Mexico_City',
    hour: 'numeric',
    minute: '2-digit',
    second: '2-digit',
  }).format(date)
}

function formatSaleTime(value) {
  const date = parseDate(value)

  if (!date) return ''

  return new Intl.DateTimeFormat('es-MX', {
    timeZone: 'America/Mexico_City',
    hour: 'numeric',
    minute: '2-digit',
  }).format(date)
}

function pickupOrderPrintHtml({ ticketName, date, products, totalPieces }) {
  const rows = products
    .map(
      (product) => `
        <tr>
          <td>${escapeHtml(product.cantidad)}</td>
          <td>${escapeHtml(product.codigo)}</td>
          <td>${escapeHtml(product.nombre)}</td>
          <td class="status-cell"></td>
        </tr>
      `,
    )
    .join('')

  return `
    <!doctype html>
    <html>
      <head>
        <meta charset="utf-8" />
        <title>Orden de recojo ${escapeHtml(ticketName || 'Ticket')}</title>
        <style>
          * { box-sizing: border-box; }
          @page { size: A4 portrait; margin: 12mm; }
          html, body { margin: 0; padding: 0; background: #fff; font-family: Arial, sans-serif; color: #000; }
          .sheet { width: 100%; margin: 0; padding: 0; background: #fff; }
          .header { display: flex; align-items: center; gap: 12px; }
          .logo { width: 64px; height: 64px; object-fit: contain; }
          .brand { color: #f00; font-size: 18px; font-weight: 900; line-height: .9; text-transform: uppercase; }
          .brand strong { font-size: 26px; }
          h1 { margin: 14px 0 18px; font-size: 17px; text-align: center; }
          .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px; font-size: 14px; }
          .dot { display: inline-block; width: 14px; height: 14px; border-radius: 50%; background: #e91e63; vertical-align: middle; }
          table { width: 100%; border-collapse: collapse; font-size: 12px; }
          th { padding: 5px; border: 1px solid #d9d9d9; background: #0d47a1; color: #fff; text-align: center; }
          td { padding: 5px; border: 1px solid #d9d9d9; font-weight: 700; text-align: center; }
          td:nth-child(3) { text-align: left; }
          tbody tr:nth-child(even) { background: #eef7ff; }
          .status-cell { width: 130px; }
          .internal-note { margin-top: 16px; padding: 10px; border: 1px solid #c9c9c9; background: #f7f7f7; font-size: 12px; font-weight: 700; text-align: center; }
          .totals { display: flex; justify-content: space-between; margin-top: 22px; font-size: 16px; font-weight: 900; }
          .signature { margin-top: 26px; font-size: 15px; line-height: 2.4; }
          @media print {
            html, body { width: 100%; height: auto; }
            .sheet { break-after: auto; box-shadow: none; page-break-after: auto; }
          }
        </style>
      </head>
      <body>
        <main class="sheet">
          <div class="header">
            <img class="logo" src="${window.location.origin}/img/Mundo.png" />
            <div class="brand">Importadora<br><strong>Supernova</strong></div>
          </div>
          <h1>ORDEN DE RECOJO TIENDA</h1>
          <div class="meta">
            <div><strong>Nombre cliente:</strong> <span class="dot"></span> ${escapeHtml(ticketName || 'Ticket')}</div>
            <div><strong>Fecha:</strong> ${escapeHtml(date)}</div>
          </div>
          <table>
            <thead>
              <tr>
                <th>Cantidad</th>
                <th>Codigo</th>
                <th>Nombre</th>
                <th>Estatus</th>
              </tr>
            </thead>
            <tbody>${rows}</tbody>
          </table>
          <div class="internal-note">
            Esta orden es de uso interno de la empresa y se usa en la recoleccion del pedido del cliente.
            No es valido como nota de compra o factura.
          </div>
          <div class="totals">
            <span>Cantidad total de productos: ${escapeHtml(products.length)}</span>
            <span>Cantidad total de piezas: ${escapeHtml(totalPieces)}</span>
          </div>
          <div class="signature">
            <div>Nombre quien recoge: ____________________________________________</div>
            <div>Fecha: ______ / ______ / ______</div>
          </div>
        </main>
      </body>
    </html>
  `
}

function receiptStoreLines(store) {
  return [
    store?.nombre_tienda || 'PENA 18',
    store?.direccion_tienda || 'CALLE PENA Y PENA N.18 LOCAL 5-6',
    store?.rfc_tienda || 'ISU80223L27',
    store?.phone_tienda ? `Telf: ${store.phone_tienda}` : 'Telf: 5633533333',
  ]
    .filter(Boolean)
    .map((line) => escapeHtml(line))
    .join('<br>')
}

function salesNotePrintHtml({ folio, ticketName, date, products, total, totalPieces, store }) {
  const companyInfo = receiptStoreLines(store)
  const rows = products
    .map(
      (product) => `
        <tr>
          <td>${escapeHtml(product.codigo)}</td>
          <td>${escapeHtml(product.nombre)}</td>
          <td>${escapeHtml(product.cantidad)}</td>
          <td>${formatMoney(product.precio)}</td>
          <td>${formatMoney(product.importe)}</td>
        </tr>
      `,
    )
    .join('')

  return `
    <!doctype html>
    <html>
      <head>
        <meta charset="utf-8">
        <title>Nota ${escapeHtml(folio)}</title>
        <style>
          @page { size: A5 portrait; margin: 7mm; }
          * { box-sizing: border-box; }
          html, body { margin: 0; padding: 0; font-family: Arial, sans-serif; color: #111; }
          .sheet { width: 100%; padding: 0; }
          .top { display: grid; grid-template-columns: 48px 1fr 48px; align-items: start; gap: 8px; padding-bottom: 5px; border-bottom: 1px solid #222; font-size: 8.6px; font-weight: 900; }
          .logo { text-align: center; color: #d40000; font-size: 7px; font-weight: 900; line-height: 1.05; }
          .logo-mark { width: 44px; height: 44px; border-radius: 50%; margin: 0 auto 2px; background: radial-gradient(circle at 35% 35%, #ff2b2b 0 3px, transparent 4px), radial-gradient(circle, #f00 0 40%, transparent 41%); background-size: 9px 9px, 100% 100%; }
          .center-info { text-align: center; line-height: 1.18; letter-spacing: .15px; text-transform: uppercase; }
          .qr { justify-self: end; width: 44px; height: 44px; border: 1px solid #222; border-radius: 2px; display: grid; place-items: center; font-size: 6.4px; font-weight: 900; text-align: center; line-height: 1.12; }
          .receipt-title { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 5px; font-size: 9px; font-weight: 900; letter-spacing: 1.6px; text-align: center; text-transform: uppercase; }
          .receipt-title::before,
          .receipt-title::after { content: ""; flex: 1; border-top: 1px solid #222; }
          .folio { display: grid; grid-template-columns: 1fr 1fr; column-gap: 12px; row-gap: 2px; margin-top: 4px; padding-bottom: 5px; border-bottom: 1px solid #d6d6d6; font-size: 8.8px; font-weight: 800; line-height: 1.18; }
          .folio .client { grid-column: 1 / -1; }
          table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 5px; font-size: 7.6px; }
          th { padding: 2px 3px; border-top: 1px solid #222; border-bottom: 1px solid #222; font-weight: 900; text-align: center; line-height: 1.1; }
          td { padding: 2.4px 3px; border-bottom: 1px solid #e1e1e1; font-weight: 700; line-height: 1.13; vertical-align: top; }
          tbody tr:last-child td { border-bottom-color: #222; }
          th:nth-child(1), td:nth-child(1) { width: 13%; }
          th:nth-child(2), td:nth-child(2) { width: 48%; }
          th:nth-child(3), td:nth-child(3) { width: 9%; }
          th:nth-child(4), td:nth-child(4),
          th:nth-child(5), td:nth-child(5) { width: 15%; }
          td:nth-child(3), td:nth-child(4), td:nth-child(5) { text-align: right; }
          .totals { display: grid; grid-template-columns: 1fr auto; gap: 8px; align-items: start; margin-top: 7px; font-size: 9.5px; font-weight: 900; }
          .totals strong { font-size: 15px; }
          .total-box { min-width: 128px; padding: 5px 7px; border: 1px solid #222; border-radius: 3px; text-align: right; }
          .total-box strong { font-size: 17px; }
          .footer { margin-top: 8px; padding-top: 5px; border-top: 1px dashed #999; text-align: center; font-size: 8px; font-weight: 900; line-height: 1.25; }
          .site { margin-top: 2px; font-size: 9.4px; letter-spacing: .25px; }
          @media print {
            html, body { width: 100%; height: auto; }
            .sheet { break-after: auto; page-break-after: auto; }
          }
        </style>
      </head>
      <body>
        <main class="sheet">
          <section class="top">
            <div class="logo">
              <div class="logo-mark"></div>
              IMPORTADORA<br>SUPERNOVA
            </div>
            <div class="center-info">
              ${companyInfo}
            </div>
            <div class="qr">Visitanos</div>
          </section>

          <div class="receipt-title">Nota de venta</div>

          <div class="folio">
            <div>Folio: ${escapeHtml(folio)}</div>
            <div>Fecha: ${escapeHtml(date)}</div>
            <div class="client">Cliente: ${escapeHtml(ticketName)}</div>
          </div>

          <table>
            <thead>
              <tr>
                <th>COD</th>
                <th>DESCRIPCION</th>
                <th>CANT</th>
                <th>PRECIO</th>
                <th>IMPORTE</th>
              </tr>
            </thead>
            <tbody>${rows}</tbody>
          </table>

          <section class="totals">
            <div>N. de Articulos: <strong>${escapeHtml(totalPieces)}pz</strong></div>
            <div class="total-box">Total: <strong>${formatMoney(total)}</strong></div>
          </section>

          <section class="footer">
            NO HAY CAMBIOS NI DEVOLUCIONES
            <div class="site">www.importadorasupernova.com</div>
          </section>
        </main>
      </body>
    </html>
  `
}

function printHtml(html) {
  const iframe = document.createElement('iframe')
  iframe.setAttribute('title', 'Vista de impresion')
  iframe.style.position = 'fixed'
  iframe.style.right = '0'
  iframe.style.bottom = '0'
  iframe.style.width = '0'
  iframe.style.height = '0'
  iframe.style.border = '0'
  document.body.appendChild(iframe)

  const iframeWindow = iframe.contentWindow
  const iframeDocument = iframeWindow.document
  iframeDocument.open()
  iframeDocument.write(html)
  iframeDocument.close()

  iframe.onload = () => {
    iframeWindow.focus()
    iframeWindow.print()

    window.setTimeout(() => {
      iframe.remove()
    }, 1000)
  }
}

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;')
}

function notifyError(message) {
  $q.notify({
    type: 'negative',
    message: message || 'No se pudo cargar el historial de ventas',
  })
}
</script>

<style scoped>
.sales-page {
  height: calc(100vh - 1px);
  min-height: 0;
  display: grid;
  grid-template-columns: minmax(360px, 42%) minmax(520px, 1fr);
  gap: 18px;
  padding: 12px;
  background: #f3f6f9;
  color: #20324a;
  overflow: hidden;
}

.sales-feed,
.sale-detail {
  position: relative;
  height: 100%;
  min-height: 0;
  background: #fff;
  border: 1px solid #dde5ec;
  border-radius: 8px;
  box-shadow: 0 4px 14px rgba(21, 38, 64, 0.08);
}

.sales-feed {
  display: flex;
  flex-direction: column;
  padding: 14px;
}

.feed-header,
.detail-hero,
.detail-footer,
.products-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
}

.eyebrow {
  color: #1976d2;
  font-size: 11px;
  font-weight: 900;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

h1,
h2 {
  margin: 0;
  color: #172235;
  font-weight: 900;
}

h1 {
  font-size: 28px;
}

h2 {
  font-size: 34px;
}

.day-total,
.detail-total {
  text-align: right;
}

.day-total span,
.detail-total span,
.summary-tile span,
.payment-strip > span,
.products-header strong {
  display: block;
  color: #6d7c8f;
  font-size: 12px;
  font-weight: 800;
  text-transform: uppercase;
}

.day-total strong {
  color: #1b75d0;
  font-size: 24px;
}

.sales-filters {
  display: grid;
  grid-template-columns: 150px 1fr;
  gap: 10px;
  margin-top: 18px;
}

.feed-meta {
  display: flex;
  justify-content: space-between;
  margin: 14px 0 6px;
  color: #6d7c8f;
  font-size: 12px;
  font-weight: 800;
}

.sales-feed-list {
  min-height: 0;
  flex: 1;
  overflow-y: auto;
  padding-right: 6px;
}

.sale-card {
  width: 100%;
  display: grid;
  grid-template-columns: 42px minmax(0, 1fr) 68px 70px 84px;
  align-items: center;
  gap: 6px;
  min-height: 30px;
  padding: 4px 7px;
  margin-bottom: 3px;
  border: 1px solid #e0e7ef;
  border-radius: 6px;
  background: #fff;
  color: #32445c;
  cursor: pointer;
  text-align: left;
  white-space: nowrap;
  transition:
    border-color 0.18s ease,
    background 0.18s ease,
    transform 0.18s ease;
}

.sale-card:hover,
.sale-card--active {
  border-color: #1976d2;
  background: #eaf4ff;
  transform: translateX(2px);
}

.sale-card-folio {
  color: #0d47a1;
  font-size: 13px;
  font-weight: 900;
}

.sale-card-ticket {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 12px;
  font-weight: 800;
}

.sale-card-time {
  color: #66778d;
  overflow: hidden;
  text-overflow: ellipsis;
  font-size: 10px;
  font-weight: 800;
}

.sale-card strong {
  overflow: hidden;
  text-overflow: ellipsis;
  text-align: right;
  color: #172235;
  font-size: 12px;
}

.payment-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 17px;
  padding: 2px 6px;
  border-radius: 999px;
  color: #fff;
  font-size: 9px;
  font-weight: 900;
  white-space: nowrap;
}

.payment-pill--cash {
  background: #2e7d32;
}

.payment-pill--card {
  background: #0277bd;
}

.payment-pill--transfer {
  background: #008b58;
}

.payment-pill--deposit {
  background: #c17c00;
}

.payment-pill--other,
.payment-pill--default {
  background: #6a1b9a;
}

.sale-detail {
  display: flex;
  flex-direction: column;
  min-height: 0;
  overflow: hidden;
}

.detail-hero {
  flex: 0 0 auto;
  padding: 16px 20px;
  background: linear-gradient(135deg, #004c86 0%, #087ad8 100%);
  color: #fff;
}

.detail-hero h2,
.detail-hero .eyebrow {
  color: #fff;
}

.detail-hero p {
  margin: 4px 0 0;
  color: rgba(255, 255, 255, 0.82);
  font-weight: 800;
}

.detail-total strong {
  color: #fff;
  font-size: 32px;
}

.detail-total span {
  color: rgba(255, 255, 255, 0.76);
}

.detail-summary {
  flex: 0 0 auto;
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 8px;
  padding: 8px 12px;
  background: #f8fbfe;
  border-bottom: 1px solid #dce6ee;
}

.summary-tile {
  padding: 8px 10px;
  border: 1px solid #dce6ee;
  border-radius: 8px;
  background: #fff;
}

.summary-tile strong {
  display: block;
  margin-top: 4px;
  color: #172235;
  font-size: 18px;
}

.payment-strip {
  flex: 0 0 auto;
  display: grid;
  grid-template-columns: 150px 1fr;
  align-items: center;
  gap: 12px;
  padding: 8px 14px;
  border-bottom: 1px solid #dce6ee;
}

.return-strip {
  flex: 0 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding: 8px 14px;
  border-bottom: 1px solid #f0c9c9;
  background: #fff3f3;
  color: #b71c1c;
}

.return-strip span {
  display: block;
  font-size: 11px;
  font-weight: 900;
  text-transform: uppercase;
}

.return-strip strong {
  display: block;
  margin-top: 2px;
  font-size: 18px;
  font-weight: 900;
}

.return-strip .q-icon {
  font-size: 28px;
}

.payment-strip-items {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.detail-products {
  min-height: 0;
  display: flex;
  flex: 1;
  flex-direction: column;
  overflow: hidden;
}

.products-header {
  flex: 0 0 auto;
  padding: 8px 14px;
  border-bottom: 1px solid #dce6ee;
}

.products-header span {
  display: block;
  color: #172235;
  font-size: 18px;
  font-weight: 900;
}

.detail-table-wrap {
  min-height: 0;
  flex: 1;
  overflow-y: auto;
  overflow-x: auto;
  overscroll-behavior: contain;
}

.detail-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.detail-table th,
.detail-table td {
  padding: 12px 10px;
  border-bottom: 1px solid #e1e8ef;
}

.detail-table th {
  position: sticky;
  top: 0;
  z-index: 1;
  background: #eaf4ff;
  color: #37506e;
  font-size: 12px;
  font-weight: 900;
  text-transform: uppercase;
}

.detail-table tbody tr:hover {
  background: #f4f9ff;
}

.code-cell,
.strong-cell {
  color: #0d47a1;
  font-weight: 900;
}

.return-count {
  color: #b71c1c;
  font-weight: 900;
}

.text-center {
  text-align: center;
}

.text-right {
  text-align: right;
}

.detail-footer {
  flex: 0 0 auto;
  padding: 8px 14px;
  border-top: 1px solid #dce6ee;
  background: #f8fbfe;
}

.footer-note {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #66778d;
  font-weight: 800;
}

.detail-actions {
  display: flex;
  gap: 8px;
}

.empty-state,
.empty-detail {
  color: #7b899b;
  font-weight: 800;
}

.empty-state {
  padding: 40px 12px;
  text-align: center;
}

.empty-detail {
  height: 100%;
  display: grid;
  place-items: center;
  align-content: center;
  gap: 12px;
}

.return-dialog {
  width: min(620px, calc(100vw - 28px));
  border-radius: 8px;
  overflow: hidden;
}

.cancel-dialog {
  width: min(520px, calc(100vw - 28px));
  border-radius: 8px;
  overflow: hidden;
}

.admin-dialog {
  width: min(1040px, calc(100vw - 28px));
  max-width: 1040px;
  height: min(760px, calc(100vh - 28px));
  display: flex;
  flex-direction: column;
  border-radius: 8px;
  overflow: hidden;
}

.return-dialog-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14px;
  padding: 22px 24px 14px;
}

.cancel-dialog-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14px;
  padding: 22px 24px 12px;
}

.admin-dialog-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14px;
  padding: 20px 22px 12px;
  border-bottom: 1px solid #dce6ee;
  background: #f8fbfe;
}

.return-dialog-header h3,
.cancel-dialog-header h3,
.admin-dialog-header h3 {
  margin: 0;
  color: #172235;
  font-size: 30px;
  font-weight: 900;
}

.return-dialog-header p,
.cancel-dialog-header p,
.admin-dialog-header p {
  margin: 4px 0 0;
  color: #66778d;
  font-weight: 800;
}

.return-dialog-body {
  display: grid;
  gap: 14px;
  padding: 0 24px 16px;
}

.cancel-dialog-body {
  display: grid;
  gap: 14px;
  padding: 0 24px 16px;
}

.admin-login {
  display: grid;
  gap: 14px;
  padding: 22px 24px;
}

.admin-lock {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px;
  border-radius: 8px;
  background: #eaf4ff;
  color: #0d47a1;
  font-weight: 900;
}

.admin-lock .q-icon {
  font-size: 30px;
}

.admin-login-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.admin-panel {
  min-height: 0;
  display: flex;
  flex: 1;
  flex-direction: column;
  padding: 14px;
  position: relative;
}

.admin-filters {
  display: grid;
  grid-template-columns: 160px minmax(220px, 1fr);
  gap: 10px;
}

.admin-summary {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding: 10px 2px 8px;
  color: #66778d;
  font-size: 12px;
  font-weight: 900;
}

.admin-table-wrap {
  min-height: 0;
  flex: 1;
  overflow: auto;
  border: 1px solid #dce6ee;
  border-radius: 8px;
}

.admin-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.admin-table th,
.admin-table td {
  padding: 10px;
  border-bottom: 1px solid #e1e8ef;
}

.admin-table th {
  position: sticky;
  top: 0;
  z-index: 1;
  background: #0d47a1;
  color: #fff;
  font-size: 11px;
  font-weight: 900;
  text-transform: uppercase;
}

.admin-table tbody tr:hover {
  background: #f4f9ff;
}

.admin-status {
  display: inline-flex;
  align-items: center;
  min-height: 22px;
  padding: 3px 10px;
  border-radius: 999px;
  color: #fff;
  font-size: 11px;
  font-weight: 900;
  white-space: nowrap;
}

.admin-status--deleted {
  background: #b71c1c;
}

.admin-status--return {
  background: #c17c00;
}

.admin-status--edited {
  background: #1976d2;
}

.admin-empty {
  padding: 44px 12px;
  color: #66778d;
  font-weight: 900;
  text-align: center;
}

.cancel-warning {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px;
  border-radius: 8px;
  background: #fff3f3;
  color: #b71c1c;
  font-weight: 900;
}

.cancel-warning .q-icon {
  font-size: 28px;
}

.return-product-summary {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 8px;
  padding: 12px;
  border-radius: 8px;
  background: #eaf4ff;
}

.return-product-summary span {
  display: block;
  color: #66778d;
  font-size: 11px;
  font-weight: 900;
  text-transform: uppercase;
}

.return-product-summary strong {
  display: block;
  margin-top: 3px;
  color: #172235;
  font-size: 18px;
  font-weight: 900;
}

.return-owed {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 16px;
  border-radius: 8px;
  background: #fff3f3;
  color: #b71c1c;
}

.return-owed span {
  font-size: 13px;
  font-weight: 900;
  text-transform: uppercase;
}

.return-owed strong {
  font-size: 34px;
  font-weight: 900;
}

@media (max-width: 1180px) {
  .sales-page {
    grid-template-columns: 1fr;
    overflow: auto;
  }

  .sales-feed {
    min-height: 420px;
  }
}

@media (max-width: 760px) {
  .sales-page {
    padding: 8px;
  }

  .feed-header,
  .detail-hero,
  .detail-footer,
  .products-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .sales-filters,
  .payment-strip,
  .detail-summary {
    grid-template-columns: 1fr;
  }

  .sale-card {
    grid-template-columns: 1fr 1fr;
  }

  .sale-card-ticket,
  .sale-card-time,
  .sale-card strong {
    text-align: left;
  }
}
</style>
