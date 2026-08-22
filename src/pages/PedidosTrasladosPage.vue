<template>
  <q-page class="orders-page">
    <section class="orders-main">
      <q-tabs v-model="tab" dense active-color="blue-8" indicator-color="blue-8" align="left">
        <q-tab name="pedidos" icon="inventory_2" label="Pedidos a almacen" />
        <q-tab name="traslados" icon="local_shipping" label="Traslados" />
      </q-tabs>

      <q-tab-panels v-model="tab" animated class="orders-panels">
        <q-tab-panel name="pedidos" class="orders-panel">
          <div class="orders-content">
            <section class="orders-list">
              <q-btn
                unelevated
                color="blue-8"
                icon="add"
                label="Crear pedido"
                @click="openPedidoDialog"
              />
              <button
                v-for="order in orders"
                :key="order.id"
                type="button"
                class="order-row"
                :class="{ 'order-row--active': selectedPedidoId === Number(order.id) }"
                @click="selectOrder(order)"
              >
                <div>
                  <strong>Pedido #{{ order.folio_pedido }}</strong>
                  <span>{{ orderDestination(order) }}</span>
                  <small v-if="order.observaciones">Observaciones: {{ order.observaciones }}</small>
                </div>
              </button>

              <div v-if="!loadingOrders && orders.length === 0" class="empty-state">
                No hay pedidos para esta busqueda.
              </div>

              <q-inner-loading :showing="loadingOrders">
                <q-spinner color="blue-8" size="42px" />
              </q-inner-loading>
            </section>

            <section class="order-detail">
              <template v-if="selectedPedido">
                <header class="product-panel-header">
                  <div>
                    <div class="eyebrow">Productos del pedido</div>
                    <h2>Pedido #{{ selectedPedido.folio_pedido }}</h2>
                  </div>
                  <strong>{{ pedidoProducts.length }} productos</strong>
                </header>

                <div class="product-capture">
                  <div class="server-product-search">
                    <q-input
                      v-model="productSearch"
                      outlined
                      dense
                      label="Buscar producto en servidor"
                      placeholder="Ver todos o filtrar por codigo/nombre"
                      :loading="loadingProductSuggestions"
                      @update:model-value="scheduleProductSearch"
                      @focus="openProductSuggestions"
                      @keydown.down.prevent="moveProductHighlight(1)"
                      @keydown.up.prevent="moveProductHighlight(-1)"
                      @keydown.enter.prevent="addHighlightedProduct"
                      @keydown.esc.prevent="closeProductSuggestions"
                    >
                      <template #prepend>
                        <q-icon name="search" />
                      </template>
                    </q-input>

                    <div v-if="productSuggestionsOpen" ref="productMenuRef" class="server-product-menu">
                      <button
                        v-for="(product, index) in productSuggestions"
                        :key="`${product.id_producto_servidor || index}-${product.codigo}`"
                        :ref="(element) => setProductOptionRef(element, index)"
                        type="button"
                        class="server-product-option"
                        :class="{ 'server-product-option--active': index === highlightedProductIndex }"
                        @mouseenter="highlightedProductIndex = index"
                        @mousedown.prevent="openQuantityDialog(product)"
                      >
                        <strong>{{ product.codigo }}</strong>
                        <span>{{ product.nombre }}</span>
                        <small v-if="product.descripcion">{{ product.descripcion }}</small>
                      </button>

                      <div
                        v-if="!loadingProductSuggestions && productSuggestions.length === 0"
                        class="server-product-empty"
                      >
                        No hay productos para mostrar
                      </div>
                    </div>
                  </div>

                </div>

                <div class="pedido-products-wrap">
                  <table class="pedido-products-table">
                    <thead>
                      <tr>
                        <th>Codigo</th>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th></th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="product in pedidoProducts" :key="product.id">
                        <td class="code-cell">{{ product.codigo }}</td>
                        <td>{{ product.nombre }}</td>
                        <td class="quantity-cell">{{ Number(product.cantidad || 0) }}</td>
                        <td class="actions-cell">
                          <q-btn
                            dense
                            flat
                            round
                            color="red-8"
                            icon="delete"
                            :loading="deletingProductId === product.id"
                            @click="deletePedidoProduct(product)"
                          />
                        </td>
                      </tr>
                    </tbody>
                  </table>

                  <div v-if="!loadingPedidoProducts && pedidoProducts.length === 0" class="products-empty">
                    No hay productos en este pedido.
                  </div>
                </div>

                <q-inner-loading :showing="loadingPedidoProducts">
                  <q-spinner color="blue-8" size="42px" />
                </q-inner-loading>
              </template>
            </section>
          </div>
        </q-tab-panel>

        <q-tab-panel name="traslados" class="transfers-panel">
          <div class="transfer-placeholder">
            <q-icon name="local_shipping" size="58px" />
            <h2>Traslados</h2>
            <p>Listo para conectar cuando definamos origen, destino y movimientos de inventario.</p>
          </div>
        </q-tab-panel>
      </q-tab-panels>
    </section>

    <q-dialog v-model="pedidoDialog" persistent>
      <q-card class="pedido-dialog">
        <q-card-section class="dialog-header">
          <div>
            <div class="eyebrow">Nuevo pedido</div>
            <h3>Crear pedido a almacen</h3>
          </div>
          <q-btn flat round dense icon="close" :disable="savingPedido" @click="closePedidoDialog" />
        </q-card-section>

        <q-card-section class="dialog-body">
          <q-option-group
            v-model="pedidoForm.tipo_pedido"
            :options="pedidoTypeOptions"
            color="blue-8"
            type="radio"
          />

          <q-select
            v-if="pedidoForm.tipo_pedido === 'cliente'"
            v-model="pedidoForm.cliente"
            :options="clientOptions"
            :loading="loadingClients"
            outlined
            dense
            autofocus
            use-input
            input-debounce="250"
            label="Buscar cliente"
            option-value="id"
            :option-label="clientOptionLabel"
            clearable
            @filter="filterClients"
            @keyup.enter="savePedido"
          >
            <template #no-option>
              <q-item>
                <q-item-section class="text-grey">No se encontraron clientes</q-item-section>
              </q-item>
            </template>
            <template #option="scope">
              <q-item v-bind="scope.itemProps">
                <q-item-section>
                  <q-item-label>{{ scope.opt.nombre }}</q-item-label>
                  <q-item-label caption>
                    RFC: {{ scope.opt.rfc || '-' }} / Tel: {{ scope.opt.telefono || '-' }}
                  </q-item-label>
                </q-item-section>
              </q-item>
            </template>
          </q-select>

          <q-input
            v-model="pedidoForm.observaciones"
            outlined
            dense
            type="textarea"
            label="Observaciones para almacen"
            autogrow
          />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn
            flat
            color="grey-8"
            label="Cancelar"
            :disable="savingPedido"
            @click="closePedidoDialog"
          />
          <q-btn
            unelevated
            color="blue-8"
            icon="save"
            label="Crear pedido"
            :loading="savingPedido"
            @click="savePedido"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="quantityDialog" persistent>
      <q-card class="quantity-dialog">
        <q-card-section class="dialog-header">
          <div>
            <div class="eyebrow">Cantidad</div>
            <h3>{{ selectedProduct?.codigo }}</h3>
          </div>
          <q-btn flat round dense icon="close" :disable="savingProduct" @click="closeQuantityDialog" />
        </q-card-section>

        <q-card-section class="dialog-body">
          <div class="quantity-product-name">{{ selectedProduct?.nombre }}</div>
          <q-input
            v-model.number="productQuantity"
            outlined
            autofocus
            type="number"
            min="1"
            label="Cantidad a pedir"
            @keyup.enter="addProductToPedido"
          />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat color="grey-8" label="Cancelar" :disable="savingProduct" @click="closeQuantityDialog" />
          <q-btn
            unelevated
            color="blue-8"
            icon="add"
            label="Agregar"
            :loading="savingProduct"
            @click="addProductToPedido"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import api from 'src/services/api'

const $q = useQuasar()
const tab = ref('pedidos')
const search = ref('')
const orders = ref([])
const selectedPedidoId = ref(null)
const loadingOrders = ref(false)
const pedidoProducts = ref([])
const loadingPedidoProducts = ref(false)
const productSearch = ref('')
const productSuggestions = ref([])
const productSuggestionsOpen = ref(false)
const highlightedProductIndex = ref(0)
const productMenuRef = ref(null)
const productOptionRefs = ref([])
const loadingProductSuggestions = ref(false)
const selectedProduct = ref(null)
const productQuantity = ref(1)
const quantityDialog = ref(false)
const savingProduct = ref(false)
const deletingProductId = ref(null)
const pedidoDialog = ref(false)
const savingPedido = ref(false)
const pedidoForm = reactive({
  tipo_pedido: 'tienda',
  cliente: null,
  observaciones: '',
})
const clientOptions = ref([])
const loadingClients = ref(false)
const pedidoTypeOptions = [
  {
    label: 'Almacen surte a tienda',
    value: 'tienda',
  },
  {
    label: 'Almacen surte pedido de cliente',
    value: 'cliente',
  },
]
const selectedPedido = computed(
  () => orders.value.find((order) => Number(order.id) === selectedPedidoId.value) || null,
)
let productSearchTimer = null
let productSearchRequestId = 0

onMounted(loadOrders)

async function loadOrders() {
  loadingOrders.value = true

  try {
    const response = await api.listPedidos({
      q: search.value,
    })
    orders.value = response.data || []

    const stillSelected = orders.value.some((order) => Number(order.id) === selectedPedidoId.value)
    if (!stillSelected) {
      selectedPedidoId.value = null
      pedidoProducts.value = []
    }
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingOrders.value = false
  }
}

async function selectOrder(order) {
  selectedPedidoId.value = Number(order.id)
  clearProductCapture()
  await loadPedidoProducts()
}

function openPedidoDialog() {
  pedidoForm.tipo_pedido = 'tienda'
  pedidoForm.cliente = null
  pedidoForm.observaciones = ''
  pedidoDialog.value = true
  loadClients()
}

function closePedidoDialog() {
  if (savingPedido.value) return

  pedidoDialog.value = false
}

async function savePedido() {
  if (savingPedido.value) return

  if (pedidoForm.tipo_pedido === 'cliente' && !pedidoForm.cliente) {
    notifyError('Selecciona el cliente')
    return
  }

  savingPedido.value = true

  try {
    const response = await api.createPedido({
      tipo_pedido: pedidoForm.tipo_pedido,
      id_cliente: pedidoForm.tipo_pedido === 'cliente' ? pedidoForm.cliente.id : null,
      observaciones: pedidoForm.observaciones,
    })

    pedidoDialog.value = false
    await loadOrders()
    await selectOrder(response.data)

    $q.notify({
      type: 'positive',
      message: `Pedido #${response.data.folio_pedido} creado`,
    })
  } catch (error) {
    notifyError(error.message)
  } finally {
    savingPedido.value = false
  }
}

async function loadPedidoProducts() {
  if (!selectedPedidoId.value) return

  loadingPedidoProducts.value = true

  try {
    const response = await api.listPedidoProducts(selectedPedidoId.value)
    pedidoProducts.value = response.data || []
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingPedidoProducts.value = false
  }
}

function scheduleProductSearch() {
  selectedProduct.value = null
  window.clearTimeout(productSearchTimer)

  const query = productSearch.value.trim()
  productSuggestionsOpen.value = false

  productSearchTimer = window.setTimeout(() => {
    searchServerProducts(query)
  }, 250)
}

async function searchServerProducts(query) {
  const requestId = ++productSearchRequestId
  loadingProductSuggestions.value = true

  try {
    const response = await api.searchServerProducts(query)

    if (requestId !== productSearchRequestId) {
      return
    }

    productOptionRefs.value = []
    productSuggestions.value = response.data || []
    highlightedProductIndex.value = 0
    productSuggestionsOpen.value = true
  } catch (error) {
    if (requestId !== productSearchRequestId) {
      return
    }

    productOptionRefs.value = []
    productSuggestions.value = []
    productSuggestionsOpen.value = false
    notifyError(error.message)
  } finally {
    if (requestId === productSearchRequestId) {
      loadingProductSuggestions.value = false
    }
  }
}

function openProductSuggestions() {
  if (productSuggestions.value.length === 0) {
    searchServerProducts(productSearch.value.trim())
    return
  }

  productSuggestionsOpen.value = true
}

function closeProductSuggestions() {
  productSuggestionsOpen.value = false
}

async function moveProductHighlight(delta) {
  if (!productSuggestionsOpen.value && productSuggestions.value.length > 0) {
    productSuggestionsOpen.value = true
  }

  if (productSuggestions.value.length === 0) return

  const lastIndex = productSuggestions.value.length - 1
  highlightedProductIndex.value = Math.min(
    Math.max(highlightedProductIndex.value + delta, 0),
    lastIndex,
  )
  await nextTick()
  scrollHighlightedProductIntoView()
}

function addHighlightedProduct() {
  const product = productSuggestions.value[highlightedProductIndex.value]

  if (product) {
    openQuantityDialog(product)
    return
  }
}

function openQuantityDialog(product) {
  selectedProduct.value = product
  productSearch.value = `${product.codigo} - ${product.nombre}`
  productSuggestionsOpen.value = false
  productQuantity.value = 1
  quantityDialog.value = true
}

function setProductOptionRef(element, index) {
  if (element) {
    productOptionRefs.value[index] = element
  }
}

function scrollHighlightedProductIntoView() {
  const option = productOptionRefs.value[highlightedProductIndex.value]
  const menu = productMenuRef.value

  if (!option || !menu) return

  const optionTop = option.offsetTop
  const optionBottom = optionTop + option.offsetHeight
  const visibleTop = menu.scrollTop
  const visibleBottom = visibleTop + menu.clientHeight

  if (optionTop < visibleTop) {
    menu.scrollTop = optionTop
  } else if (optionBottom > visibleBottom) {
    menu.scrollTop = optionBottom - menu.clientHeight
  }
}

function closeQuantityDialog() {
  if (savingProduct.value) return

  quantityDialog.value = false
}

async function addProductToPedido() {
  if (!selectedPedidoId.value) return

  if (!selectedProduct.value) {
    notifyError('Selecciona un producto')
    return
  }

  if (Number(productQuantity.value || 0) < 1) {
    notifyError('Ingresa una cantidad mayor a cero')
    return
  }

  savingProduct.value = true

  try {
    const response = await api.addPedidoProduct({
      id_pedido: selectedPedidoId.value,
      codigo: selectedProduct.value.codigo,
      nombre: selectedProduct.value.nombre,
      cantidad: Number(productQuantity.value),
    })
    pedidoProducts.value = response.data || []
    quantityDialog.value = false
    clearProductCapture()
  } catch (error) {
    notifyError(error.message)
  } finally {
    savingProduct.value = false
  }
}

async function deletePedidoProduct(product) {
  deletingProductId.value = product.id

  try {
    await api.deletePedidoProduct(product.id)
    await loadPedidoProducts()
  } catch (error) {
    notifyError(error.message)
  } finally {
    deletingProductId.value = null
  }
}

function clearProductCapture() {
  productSearch.value = ''
  productSuggestions.value = []
  productOptionRefs.value = []
  productSuggestionsOpen.value = false
  highlightedProductIndex.value = 0
  selectedProduct.value = null
  productQuantity.value = 1
  quantityDialog.value = false
}

async function filterClients(value, update) {
  loadingClients.value = true

  try {
    const response = await api.listClients(value)
    update(() => {
      clientOptions.value = response.data || []
    })
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingClients.value = false
  }
}

async function loadClients(query = '') {
  await filterClients(query, (setOptions) => setOptions())
}

function clientOptionLabel(client) {
  if (!client) return ''

  return client.nombre
}

function orderDestination(order) {
  if (!order) return ''

  if (order.tipo_pedido === 'cliente') {
    return `Cliente: ${order.nombre_cliente || 'Sin nombre'}`
  }

  return 'Tienda'
}

function notifyError(message) {
  $q.notify({
    type: 'negative',
    message: message || 'No se pudo cargar la informacion',
  })
}
</script>

<style scoped>
.orders-page {
  height: calc(100vh - 1px);
  min-height: 0;
  padding: 12px;
  background: #f3f6f9;
  color: #20324a;
  overflow: hidden;
}

.orders-main {
  height: 100%;
  min-height: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 18px;
  border: 1px solid #dde5ec;
  border-radius: 8px;
  background: #fff;
  box-shadow: 0 4px 14px rgba(21, 38, 64, 0.08);
}

.orders-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 8px;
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
  font-size: 30px;
}

h2 {
  font-size: 25px;
}

.orders-panels,
.orders-panel {
  min-height: 0;
  flex: 1;
  padding: 0;
  background: transparent;
}

.orders-panel {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.orders-content {
  min-height: 0;
  display: grid;
  flex: 1;
  grid-template-columns: minmax(280px, 360px) minmax(0, 1fr);
  gap: 12px;
}

.orders-list,
.order-detail {
  position: relative;
  min-height: 0;
  border: 1px solid #dce6ee;
  border-radius: 8px;
  background: #fff;
  overflow: auto;
}

.order-row {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 13px 14px;
  border: 0;
  border-bottom: 1px solid #e1e8ef;
  background: #fff;
  color: #20324a;
  cursor: pointer;
  text-align: left;
}

.order-row:hover,
.order-row--active {
  background: #eef6ff;
}

.order-row--active {
  box-shadow: inset 4px 0 0 #1976d2;
}

.order-row strong,
.order-row span,
.order-row small {
  display: block;
}

.order-row strong {
  color: #172235;
  font-size: 16px;
  font-weight: 900;
}

.order-row span {
  color: #6d7c8f;
  font-size: 12px;
  font-weight: 800;
}

.order-row small {
  max-width: 210px;
  margin-top: 4px;
  color: #3e5b78;
  display: -webkit-box;
  font-size: 12px;
  font-weight: 800;
  line-height: 1.25;
  overflow: hidden;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.order-row-stats {
  flex: 0 0 auto;
  text-align: right;
}

.order-detail {
  display: flex;
  flex-direction: column;
  padding: 14px;
  overflow: hidden;
}

.product-panel-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 12px;
}

.product-panel-header strong {
  color: #1b75d0;
  font-size: 14px;
  font-weight: 900;
  text-transform: uppercase;
}

.product-capture {
  display: grid;
  grid-template-columns: minmax(260px, 1fr);
  gap: 10px;
  align-items: start;
  margin-bottom: 12px;
  padding: 12px;
  border: 1px solid #dce6ee;
  border-radius: 8px;
  background: #f8fbfe;
}

.server-product-search {
  position: relative;
  min-width: 0;
}

.server-product-menu {
  position: absolute;
  z-index: 5;
  top: calc(100% + 4px);
  right: 0;
  left: 0;
  max-height: 320px;
  border: 1px solid #bfd1e4;
  border-radius: 8px;
  background: #fff;
  box-shadow: 0 12px 28px rgba(22, 43, 67, 0.18);
  overflow: auto;
}

.server-product-option {
  width: 100%;
  display: grid;
  gap: 3px;
  padding: 10px 12px;
  border: 0;
  border-bottom: 1px solid #edf2f7;
  background: #fff;
  color: #20324a;
  cursor: pointer;
  text-align: left;
}

.server-product-option:hover,
.server-product-option--active {
  background: #eef6ff;
}

.server-product-option strong {
  color: #0d47a1;
  font-size: 13px;
  font-weight: 900;
}

.server-product-option span {
  color: #51647a;
  font-size: 12px;
  font-weight: 800;
}

.server-product-option small {
  color: #7b899b;
  display: -webkit-box;
  font-size: 11px;
  font-weight: 700;
  line-height: 1.25;
  overflow: hidden;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.server-product-empty {
  padding: 18px 12px;
  color: #7b899b;
  font-size: 13px;
  font-weight: 900;
  text-align: center;
}

.pedido-products-wrap {
  min-height: 0;
  flex: 1;
  border: 1px solid #dce6ee;
  border-radius: 8px;
  overflow: auto;
}

.pedido-products-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.pedido-products-table th,
.pedido-products-table td {
  padding: 10px;
  border-bottom: 1px solid #e1e8ef;
}

.pedido-products-table th {
  position: sticky;
  top: 0;
  z-index: 1;
  background: #0d47a1;
  color: #fff;
  font-size: 12px;
  font-weight: 900;
  text-align: left;
  text-transform: uppercase;
}

.code-cell {
  color: #0d47a1;
  font-weight: 900;
}

.quantity-cell {
  width: 120px;
  color: #172235;
  font-weight: 900;
  text-align: right;
}

.actions-cell {
  width: 56px;
  text-align: center;
}

.products-empty {
  padding: 40px 12px;
  color: #7b899b;
  font-weight: 900;
  text-align: center;
}

.empty-state,
.transfer-placeholder {
  display: flex;
  align-items: center;
  justify-content: center;
  color: #7b899b;
  font-weight: 900;
  text-align: center;
}

.empty-state {
  padding: 44px 12px;
}

.transfer-placeholder {
  min-height: 100%;
  flex-direction: column;
  gap: 10px;
}

.transfer-placeholder {
  min-height: 360px;
  border: 1px dashed #b8c7d6;
  border-radius: 8px;
  background: #f8fbfe;
}

.transfer-placeholder h2,
.transfer-placeholder p {
  margin: 0;
}

.transfer-placeholder p {
  max-width: 420px;
  color: #6d7c8f;
  font-size: 14px;
}

.transfers-panel {
  padding: 0;
}

.pedido-dialog,
.quantity-dialog {
  width: min(460px, calc(100vw - 32px));
  border-radius: 8px;
}

.quantity-product-name {
  padding: 10px 12px;
  border: 1px solid #dce6ee;
  border-radius: 8px;
  background: #f8fbfe;
  color: #20324a;
  font-size: 14px;
  font-weight: 900;
  line-height: 1.35;
}

.dialog-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding-bottom: 8px;
}

.dialog-header h3 {
  margin: 0;
  color: #172235;
  font-size: 24px;
  font-weight: 900;
}

.dialog-body {
  display: grid;
  gap: 14px;
}

@media (max-width: 1020px) {
  .orders-page {
    height: auto;
    min-height: 100vh;
    overflow: auto;
  }

  .orders-content {
    grid-template-columns: 1fr;
  }

  .orders-list {
    max-height: 360px;
  }

  .product-capture {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 720px) {
  .orders-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .header-actions {
    width: 100%;
    align-items: stretch;
    flex-direction: column;
  }

}
</style>
