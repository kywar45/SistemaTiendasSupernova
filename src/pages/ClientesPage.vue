<template>
  <q-page class="clients-page">
    <section class="clients-list-panel">
      <header class="panel-header">
        <div>
          <div class="eyebrow">Gestion</div>
          <h1>Clientes</h1>
        </div>
        <q-btn unelevated color="blue-8" icon="person_add" label="Nuevo" @click="openClientDialog()" />
      </header>

      <q-input
        v-model="clientSearch"
        outlined
        dense
        debounce="250"
        placeholder="Buscar cliente, RFC o telefono..."
        class="client-search"
        @update:model-value="loadClients"
      >
        <template #prepend>
          <q-icon name="search" />
        </template>
      </q-input>

      <div class="client-list">
        <button
          v-for="client in clients"
          :key="client.id"
          type="button"
          class="client-row"
          :class="{ 'client-row--active': selectedClientId === client.id }"
          @click="selectClient(client)"
        >
          <div>
            <strong>{{ client.nombre }}</strong>
            <span>{{ client.telefono || 'Sin telefono' }}</span>
          </div>
          <div class="client-row-stats">
            <strong>{{ client.compras }}</strong>
            <span>{{ formatMoney(client.total_compras) }}</span>
          </div>
        </button>

        <div v-if="!loadingClients && clients.length === 0" class="empty-state">
          No hay clientes registrados.
        </div>
      </div>

      <q-inner-loading :showing="loadingClients">
        <q-spinner color="blue-8" size="42px" />
      </q-inner-loading>
    </section>

    <section class="client-detail-panel">
      <template v-if="selectedDetail">
        <header class="client-hero">
          <div>
            <div class="eyebrow">Ficha del cliente</div>
            <h2>{{ selectedDetail.cliente.nombre }}</h2>
            <p>
              RFC: {{ selectedDetail.cliente.rfc || 'Sin RFC' }} /
              Tel: {{ selectedDetail.cliente.telefono || 'Sin telefono' }}
            </p>
          </div>
          <div class="hero-actions">
            <q-btn flat color="white" icon="edit" label="Editar" @click="openClientDialog(selectedDetail.cliente)" />
            <q-btn flat color="white" icon="delete" label="Desactivar" @click="removeClient(selectedDetail.cliente)" />
          </div>
        </header>

        <div class="client-summary-grid">
          <div class="summary-card">
            <span>Compras</span>
            <strong>{{ selectedDetail.resumen.compras || 0 }}</strong>
          </div>
          <div class="summary-card">
            <span>Total comprado</span>
            <strong>{{ formatMoney(selectedDetail.resumen.total_compras) }}</strong>
          </div>
          <div class="summary-card">
            <span>Devuelto</span>
            <strong>{{ formatMoney(selectedDetail.resumen.total_devuelto) }}</strong>
          </div>
          <div class="summary-card">
            <span>Ultima compra</span>
            <strong>{{ formatDate(selectedDetail.resumen.ultima_compra) || '-' }}</strong>
          </div>
        </div>

        <div class="client-content-grid">
          <section class="client-card">
            <header class="section-header">
              <div>
                <span>Historial</span>
                <strong>Ultimas compras del cliente</strong>
              </div>
            </header>

            <div class="table-wrap">
              <table class="client-table">
                <thead>
                  <tr>
                    <th>Folio</th>
                    <th>Fecha</th>
                    <th>Pago</th>
                    <th>Devuelto</th>
                    <th>Total</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="sale in selectedDetail.compras" :key="sale.folio">
                    <td class="code-cell">#{{ sale.folio }}</td>
                    <td>{{ formatDateTime(sale.fecha) }}</td>
                    <td>
                      <span class="payment-pill">{{ sale.pago_principal }}</span>
                    </td>
                    <td class="text-right return-cell">{{ formatMoney(sale.total_devuelto) }}</td>
                    <td class="text-right strong-cell">{{ formatMoney(sale.monto_neto) }}</td>
                    <td class="text-center">
                      <q-btn
                        dense
                        unelevated
                        color="blue-8"
                        icon="visibility"
                        label="Ver"
                        @click="openSaleDetail(sale)"
                      />
                    </td>
                  </tr>
                </tbody>
              </table>
              <div v-if="selectedDetail.compras.length === 0" class="empty-state">
                Este cliente aun no tiene compras.
              </div>
            </div>
          </section>

          <section class="client-card">
            <header class="section-header">
              <div>
                <span>Top 10</span>
                <strong>Productos que mas compra</strong>
              </div>
            </header>

            <div class="top-products">
              <div
                v-for="(product, index) in selectedDetail.top_productos"
                :key="product.codigo"
                class="top-product-row"
              >
                <span class="rank">{{ index + 1 }}</span>
                <div>
                  <strong>{{ product.codigo }}</strong>
                  <span>{{ product.producto }}</span>
                </div>
                <div class="top-product-total">
                  <strong>{{ Number(product.cantidad_total || 0) }}</strong>
                  <span>{{ formatMoney(product.importe_total) }}</span>
                </div>
              </div>
              <div v-if="selectedDetail.top_productos.length === 0" class="empty-state">
                Todavia no hay productos frecuentes.
              </div>
            </div>
          </section>
        </div>
      </template>

      <div v-else class="empty-detail">
        <q-icon name="people" size="56px" />
        <span>Selecciona un cliente para ver su historial.</span>
      </div>

      <q-inner-loading :showing="loadingDetail">
        <q-spinner color="blue-8" size="42px" />
      </q-inner-loading>
    </section>

    <q-dialog v-model="clientDialog" persistent>
      <q-card class="client-dialog">
        <q-card-section class="dialog-header">
          <div>
            <div class="eyebrow">{{ editingClientId ? 'Editar' : 'Nuevo' }}</div>
            <h3>{{ editingClientId ? 'Editar cliente' : 'Agregar cliente' }}</h3>
          </div>
          <q-btn flat round dense icon="close" :disable="savingClient" @click="closeClientDialog" />
        </q-card-section>

        <q-card-section class="dialog-body">
          <q-input v-model="form.nombre" outlined autofocus label="Nombre" @keyup.enter="saveClient" />
          <q-input v-model="form.rfc" outlined label="RFC" />
          <q-input v-model="form.telefono" outlined label="Telefono" @keyup.enter="saveClient" />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat color="grey-8" label="Cancelar" :disable="savingClient" @click="closeClientDialog" />
          <q-btn
            unelevated
            color="blue-8"
            icon="save"
            label="Guardar"
            :loading="savingClient"
            @click="saveClient"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="saleDialog">
      <q-card class="sale-dialog">
        <q-card-section class="sale-dialog-header">
          <div>
            <div class="eyebrow">Compra del cliente</div>
            <h3>Folio {{ saleDetail?.folio?.folio }}</h3>
            <p v-if="saleDetail">
              {{ saleDetail.folio.nombre_ticket || selectedDetail?.cliente?.nombre || 'Cliente' }} /
              {{ formatDateTime(saleDetail.folio.fecha) }}
            </p>
          </div>
          <div class="sale-dialog-total">
            <span>Total</span>
            <strong>{{ formatMoney(saleDetailTotal) }}</strong>
          </div>
          <q-btn flat round dense icon="close" @click="saleDialog = false" />
        </q-card-section>

        <q-card-section class="sale-dialog-body">
          <div class="sale-payments">
            <span>Pagos</span>
            <div>
              <span
                v-for="(payment, index) in saleDetail?.pagos || []"
                :key="`${payment.tipo_pago}-${index}`"
                class="payment-pill"
              >
                {{ payment.tipo_pago }} {{ formatMoney(payment.monto) }}
              </span>
              <span v-if="!saleDetail?.pagos?.length" class="payment-pill">Sin pagos</span>
            </div>
          </div>

          <div class="sale-detail-table-wrap">
            <table class="client-table">
              <thead>
                <tr>
                  <th>Codigo</th>
                  <th>Producto</th>
                  <th>Cantidad</th>
                  <th>Devuelto</th>
                  <th>Precio</th>
                  <th>Importe</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="product in saleDetail?.productos || []" :key="`${product.id}-${product.codigo}`">
                  <td class="code-cell">{{ product.codigo }}</td>
                  <td>{{ product.producto }}</td>
                  <td class="text-center">{{ product.cantidad_neta }}</td>
                  <td class="text-center return-cell">{{ product.cantidad_devuelta || 0 }}</td>
                  <td class="text-right">{{ formatMoney(product.costo_venta) }}</td>
                  <td class="text-right strong-cell">{{ formatMoney(product.importe_neto) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </q-card-section>

        <q-inner-loading :showing="loadingSaleDetail">
          <q-spinner color="blue-8" size="42px" />
        </q-inner-loading>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import api from 'src/services/api'

const $q = useQuasar()

const clients = ref([])
const clientSearch = ref('')
const selectedClientId = ref(null)
const selectedDetail = ref(null)
const loadingClients = ref(false)
const loadingDetail = ref(false)
const clientDialog = ref(false)
const editingClientId = ref(null)
const savingClient = ref(false)
const saleDialog = ref(false)
const saleDetail = ref(null)
const loadingSaleDetail = ref(false)
const form = reactive({
  nombre: '',
  rfc: '',
  telefono: '',
})

const saleDetailTotal = computed(() =>
  Number(saleDetail.value?.folio?.monto_neto ?? saleDetail.value?.folio?.monto_nota ?? 0),
)

onMounted(loadClients)

async function loadClients() {
  loadingClients.value = true

  try {
    const response = await api.listClients(clientSearch.value)
    clients.value = response.data || []

    if (!selectedClientId.value && clients.value.length > 0) {
      await selectClient(clients.value[0])
    }
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingClients.value = false
  }
}

async function selectClient(client) {
  selectedClientId.value = client.id
  loadingDetail.value = true

  try {
    const response = await api.getClientDetail(client.id)
    selectedDetail.value = response.data
  } catch (error) {
    selectedDetail.value = null
    notifyError(error.message)
  } finally {
    loadingDetail.value = false
  }
}

function openClientDialog(client = null) {
  editingClientId.value = client?.id || null
  form.nombre = client?.nombre || ''
  form.rfc = client?.rfc || ''
  form.telefono = client?.telefono || ''
  clientDialog.value = true
}

function closeClientDialog() {
  if (savingClient.value) return

  clientDialog.value = false
  editingClientId.value = null
}

async function saveClient() {
  if (savingClient.value) return

  if (!form.nombre.trim()) {
    notifyError('El nombre del cliente es obligatorio')
    return
  }

  savingClient.value = true

  try {
    if (editingClientId.value) {
      await api.updateClient({
        id: editingClientId.value,
        nombre: form.nombre,
        rfc: form.rfc,
        telefono: form.telefono,
      })
    } else {
      await api.createClient({
        nombre: form.nombre,
        rfc: form.rfc,
        telefono: form.telefono,
      })
    }

    clientDialog.value = false
    await loadClients()

    if (editingClientId.value) {
      await selectClient({ id: editingClientId.value })
    }

    editingClientId.value = null
    $q.notify({ type: 'positive', message: 'Cliente guardado' })
  } catch (error) {
    notifyError(error.message)
  } finally {
    savingClient.value = false
  }
}

async function removeClient(client) {
  try {
    await api.deleteClient(client.id)
    selectedClientId.value = null
    selectedDetail.value = null
    await loadClients()
    $q.notify({ type: 'positive', message: 'Cliente desactivado' })
  } catch (error) {
    notifyError(error.message)
  }
}

async function openSaleDetail(sale) {
  saleDialog.value = true
  saleDetail.value = null
  loadingSaleDetail.value = true

  try {
    const response = await api.getSaleHistoryDetail(sale.folio)
    saleDetail.value = response.data
  } catch (error) {
    notifyError(error.message)
    saleDialog.value = false
  } finally {
    loadingSaleDetail.value = false
  }
}

function formatMoney(value) {
  return new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
  }).format(Number(value || 0))
}

function parseDate(value) {
  if (!value) return null
  const normalized = String(value).includes(' ') ? String(value).replace(' ', 'T') : value
  const date = new Date(normalized)

  return Number.isNaN(date.getTime()) ? null : date
}

function formatDate(value) {
  const date = parseDate(value)
  if (!date) return ''

  return new Intl.DateTimeFormat('es-MX', {
    timeZone: 'America/Mexico_City',
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  }).format(date)
}

function formatDateTime(value) {
  const date = parseDate(value)
  if (!date) return ''

  return new Intl.DateTimeFormat('es-MX', {
    timeZone: 'America/Mexico_City',
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  }).format(date)
}

function notifyError(message) {
  $q.notify({
    type: 'negative',
    message: message || 'No se pudo procesar el cliente',
  })
}
</script>

<style scoped>
.clients-page {
  height: calc(100vh - 1px);
  min-height: 0;
  display: grid;
  grid-template-columns: minmax(330px, 34%) minmax(620px, 1fr);
  gap: 14px;
  padding: 12px;
  background: #f3f6f9;
  color: #20324a;
  overflow: hidden;
}

.clients-list-panel,
.client-detail-panel {
  position: relative;
  min-height: 0;
  display: flex;
  flex-direction: column;
  border: 1px solid #dde5ec;
  border-radius: 8px;
  background: #fff;
  box-shadow: 0 4px 14px rgba(21, 38, 64, 0.08);
  overflow: hidden;
}

.clients-list-panel {
  padding: 14px;
}

.panel-header,
.client-hero,
.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.eyebrow {
  color: #1976d2;
  font-size: 11px;
  font-weight: 900;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

h1,
h2,
h3 {
  margin: 0;
  font-weight: 900;
}

h1 {
  color: #172235;
  font-size: 30px;
}

h2 {
  color: #fff;
  font-size: 34px;
}

.client-search {
  margin: 14px 0 10px;
}

.client-list {
  min-height: 0;
  flex: 1;
  overflow: auto;
  padding-right: 4px;
}

.client-row {
  width: 100%;
  display: grid;
  grid-template-columns: minmax(0, 1fr) 96px;
  align-items: center;
  gap: 8px;
  min-height: 52px;
  padding: 8px 10px;
  margin-bottom: 5px;
  border: 1px solid #e0e7ef;
  border-radius: 8px;
  background: #fff;
  color: #20324a;
  cursor: pointer;
  text-align: left;
}

.client-row:hover,
.client-row--active {
  border-color: #1976d2;
  background: #eaf4ff;
}

.client-row strong,
.client-row span {
  display: block;
}

.client-row strong {
  overflow: hidden;
  color: #172235;
  font-weight: 900;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.client-row span {
  color: #66778d;
  font-size: 12px;
  font-weight: 800;
}

.client-row-stats {
  text-align: right;
}

.client-detail-panel {
  overflow: hidden;
}

.client-hero {
  flex: 0 0 auto;
  padding: 18px 20px;
  background: linear-gradient(135deg, #004c86 0%, #087ad8 100%);
  color: #fff;
}

.client-hero .eyebrow {
  color: #fff;
}

.client-hero p {
  margin: 4px 0 0;
  color: rgba(255, 255, 255, 0.84);
  font-weight: 800;
}

.hero-actions {
  display: flex;
  gap: 8px;
}

.client-summary-grid {
  flex: 0 0 auto;
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 8px;
  padding: 10px 14px;
  background: #f8fbfe;
  border-bottom: 1px solid #dce6ee;
}

.summary-card {
  padding: 10px;
  border: 1px solid #dce6ee;
  border-radius: 8px;
  background: #fff;
}

.summary-card span,
.section-header span {
  display: block;
  color: #66778d;
  font-size: 11px;
  font-weight: 900;
  text-transform: uppercase;
}

.summary-card strong {
  display: block;
  margin-top: 4px;
  color: #172235;
  font-size: 18px;
  font-weight: 900;
}

.client-content-grid {
  min-height: 0;
  display: grid;
  flex: 1;
  grid-template-columns: minmax(0, 1.2fr) minmax(320px, 0.8fr);
  gap: 12px;
  padding: 12px;
  overflow: hidden;
}

.client-card {
  min-height: 0;
  display: flex;
  flex-direction: column;
  border: 1px solid #dce6ee;
  border-radius: 8px;
  overflow: hidden;
}

.section-header {
  flex: 0 0 auto;
  padding: 10px 12px;
  background: #f8fbfe;
  border-bottom: 1px solid #dce6ee;
}

.section-header strong {
  display: block;
  color: #172235;
  font-size: 16px;
  font-weight: 900;
}

.table-wrap,
.top-products {
  min-height: 0;
  flex: 1;
  overflow: auto;
}

.client-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.client-table th,
.client-table td {
  padding: 10px;
  border-bottom: 1px solid #e1e8ef;
}

.client-table th {
  position: sticky;
  top: 0;
  z-index: 1;
  background: #0d47a1;
  color: #fff;
  font-size: 11px;
  font-weight: 900;
  text-align: left;
  text-transform: uppercase;
}

.payment-pill {
  display: inline-flex;
  min-height: 21px;
  align-items: center;
  padding: 3px 9px;
  border-radius: 999px;
  background: #008b58;
  color: #fff;
  font-size: 11px;
  font-weight: 900;
}

.top-product-row {
  display: grid;
  grid-template-columns: 34px minmax(0, 1fr) 94px;
  gap: 9px;
  align-items: center;
  padding: 10px 12px;
  border-bottom: 1px solid #e1e8ef;
}

.rank {
  display: grid;
  width: 28px;
  height: 28px;
  place-items: center;
  border-radius: 50%;
  background: #1976d2;
  color: #fff;
  font-weight: 900;
}

.top-product-row strong,
.top-product-row span {
  display: block;
}

.top-product-row strong {
  color: #172235;
  font-weight: 900;
}

.top-product-row span {
  overflow: hidden;
  color: #66778d;
  font-size: 12px;
  font-weight: 800;
  text-overflow: ellipsis;
}

.top-product-total {
  text-align: right;
}

.code-cell,
.strong-cell {
  color: #0d47a1;
  font-weight: 900;
}

.return-cell {
  color: #b71c1c;
  font-weight: 900;
}

.text-right {
  text-align: right;
}

.empty-state,
.empty-detail {
  color: #7b899b;
  font-weight: 900;
}

.empty-state {
  padding: 42px 12px;
  text-align: center;
}

.empty-detail {
  height: 100%;
  display: grid;
  place-items: center;
  align-content: center;
  gap: 12px;
}

.client-dialog {
  width: min(520px, calc(100vw - 28px));
  border-radius: 8px;
}

.sale-dialog {
  position: relative;
  width: min(920px, calc(100vw - 28px));
  max-width: 920px;
  height: min(680px, calc(100vh - 28px));
  display: flex;
  flex-direction: column;
  border-radius: 8px;
  overflow: hidden;
}

.dialog-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  padding: 20px 22px 10px;
}

.sale-dialog-header {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto auto;
  align-items: start;
  gap: 14px;
  padding: 18px 20px;
  border-bottom: 1px solid #dce6ee;
  background: #f8fbfe;
}

.dialog-header h3 {
  color: #172235;
  font-size: 28px;
}

.sale-dialog-header h3 {
  margin: 0;
  color: #172235;
  font-size: 30px;
  font-weight: 900;
}

.sale-dialog-header p {
  margin: 4px 0 0;
  color: #66778d;
  font-weight: 800;
}

.sale-dialog-total {
  text-align: right;
}

.sale-dialog-total span {
  display: block;
  color: #66778d;
  font-size: 11px;
  font-weight: 900;
  text-transform: uppercase;
}

.sale-dialog-total strong {
  color: #1b75d0;
  font-size: 30px;
  font-weight: 900;
}

.dialog-body {
  display: grid;
  gap: 12px;
  padding: 0 22px 12px;
}

.sale-dialog-body {
  min-height: 0;
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 12px;
  padding: 14px;
}

.sale-payments {
  display: grid;
  grid-template-columns: 90px 1fr;
  align-items: center;
  gap: 10px;
  padding: 10px;
  border-radius: 8px;
  background: #eaf4ff;
}

.sale-payments > span {
  color: #0d47a1;
  font-size: 12px;
  font-weight: 900;
  text-transform: uppercase;
}

.sale-payments div {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.sale-detail-table-wrap {
  min-height: 0;
  flex: 1;
  overflow: auto;
  border: 1px solid #dce6ee;
  border-radius: 8px;
}

@media (max-width: 1180px) {
  .clients-page {
    height: auto;
    min-height: 100vh;
    grid-template-columns: 1fr;
    overflow: auto;
  }

  .client-content-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 760px) {
  .client-hero,
  .panel-header,
  .section-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .client-summary-grid {
    grid-template-columns: 1fr;
  }
}
</style>
