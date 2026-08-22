<template>
  <q-page class="ventas-page column no-wrap" @click="clearActiveProductRow">
    <header class="tickets-header">
      <div class="tickets-strip">
        <q-btn
          unelevated
          color="blue-8"
          icon="add"
          label="Crear ticket"
          class="create-ticket-btn"
          :loading="loadingCreate"
          @click="openCreateDialog"
        />

        <q-chip
          v-for="ticket in tickets"
          :key="ticket.id"
          :ref="(element) => setTicketChipRef(ticket.id, element)"
          removable
          clickable
          draggable="true"
          :class="{
            'ticket-chip--active': ticket.id === activeTicketId,
            'ticket-chip--dragging': ticket.id === draggedTicketId,
            'ticket-chip--drop-target': ticket.id === dropTargetTicketId,
          }"
          class="ticket-chip"
          @click="selectTicket(ticket.id)"
          @dblclick.stop="openEditDialog(ticket)"
          @dragstart="startTicketDrag(ticket, $event)"
          @dragover.prevent="setTicketDropTarget(ticket.id)"
          @dragleave="clearTicketDropTarget(ticket.id)"
          @drop.prevent="dropTicket(ticket)"
          @dragend="finishTicketDrag"
          @remove="deleteTicket(ticket)"
        >
          <q-avatar color="blue-8" text-color="white">
            <q-icon :name="ticket.id_cliente ? 'person' : 'confirmation_number'" />
          </q-avatar>
          <span class="ticket-chip__name">{{ ticket.nombre }}</span>
        </q-chip>

        <div v-if="!loadingTickets && tickets.length === 0" class="tickets-empty">
          No hay tickets abiertos. Crea uno para empezar.
        </div>

        <q-spinner v-if="loadingTickets" color="blue-8" size="24px" />
      </div>
    </header>

    <div class="row items-center q-px-sm q-py-xs ingreso-bar">
      <div class="col-3 q-mr-sm product-search-wrapper">
        <q-input
          ref="inputCodigo"
          v-model="codigoBusqueda"
          dense
          outlined
          clearable
          placeholder="Codigo o nombre del producto"
          class="product-search"
          bg-color="white"
          autofocus
          :disable="!activeTicketId"
          :loading="loadingProductSuggestions"
          @update:model-value="handleProductSearchInput"
          @focus="openProductSuggestions"
          @blur="closeProductSuggestionsLater"
          @keydown.down.prevent="moveProductHighlight(1)"
          @keydown.up.prevent="moveProductHighlight(-1)"
          @keydown.enter.prevent="agregarProducto"
          @keydown.esc.prevent="closeProductSuggestions"
        />

        <div v-if="productSuggestionsMenuOpen" class="product-suggestions-menu">
          <button
            v-for="(product, index) in productSuggestions"
            :key="product.codigo"
            type="button"
            class="product-suggestion-item"
            :class="{ 'product-suggestion-item--active': index === highlightedProductIndex }"
            @mousedown.prevent="addSelectedProduct(product)"
            @mouseenter="highlightedProductIndex = index"
          >
            <span class="product-suggestion-code">({{ product.codigo }})</span>
            {{ product.des_tiendas }}
          </button>

          <div
            v-if="!loadingProductSuggestions && productSuggestions.length === 0"
            class="product-no-options"
          >
            Sin coincidencias
          </div>
        </div>
      </div>
      <q-btn
        unelevated
        color="blue-8"
        label="Enter - Agregar Producto"
        class="q-mr-sm"
        :disable="!activeTicketId"
        :loading="loadingAddProduct"
        @click="agregarProducto"
      />
      <q-space />
      <q-btn
        unelevated
        color="grey-8"
        label="Descargar Cotizacion"
        icon="download"
        class="q-mr-sm"
        :disable="!activeTicketId"
        @click="descargarCotizacion"
      />
      <q-btn
        unelevated
        color="grey-8"
        label="Imprimir Orden de Recojo"
        icon="print"
        :disable="!activeTicketId"
        @click="imprimirOrden"
      />
    </div>

    <div class="col tabla-productos">
      <q-table
        ref="productsTableRef"
        :rows="productosNota"
        :columns="columnas"
        row-key="id"
        flat
        dense
        virtual-scroll
        :rows-per-page-options="[0]"
        hide-bottom
        class="full-height-table"
      >
        <template #body="props">
          <q-tr
            :props="props"
            class="product-row"
            :class="{ 'product-row--active': props.row.id === activeProductRowId }"
            @click.stop="selectProductRow(props.row.id)"
            @dblclick="openQuantityDialog(props.row)"
          >
            <q-td key="almacen" :props="props">{{ props.row.almacen }}</q-td>
            <q-td key="codigo" :props="props">{{ props.row.codigo }}</q-td>
            <q-td key="nombre" :props="props">{{ props.row.nombre }}</q-td>
            <q-td key="cantidad" :props="props" class="text-center">{{ props.row.cantidad }}</q-td>
            <q-td key="precio" :props="props" class="text-right">
              <button
                type="button"
                class="price-cell-button"
                @click.stop="openPriceDialog(props.row)"
              >
                {{ formatMoney(props.row.precio) }}
              </button>
            </q-td>
            <q-td key="tipoPrecio" :props="props" class="text-center">
              <span class="price-type-badge" :class="priceTypeClass(props.row.tipoPrecio)">
                {{ priceTypeLabel(props.row.tipoPrecio) }}
              </span>
            </q-td>
            <q-td key="importe" :props="props" class="text-right">
              {{ formatMoney(props.row.precio * props.row.cantidad) }}
            </q-td>
          </q-tr>
        </template>

        <template #no-data>
          <div class="full-width text-center text-grey q-py-xl">
            {{ activeTicketId ? 'Sin productos en este ticket' : 'Crea o selecciona un ticket' }}
          </div>
        </template>
      </q-table>
    </div>

    <div class="ventas-footer row items-center q-px-sm q-py-xs">
      <div class="col">
        <div class="text-caption text-grey-7">Total de Productos {{ totalProductos }}</div>
        <div class="text-h5 text-blue-8 clock-display">{{ horaActual }}</div>
      </div>
      <q-space />
      <button
        type="button"
        class="footer-note"
        :class="{ 'footer-note--empty': !activeTicketNotes }"
        :disabled="!activeTicketId"
        @click.stop="openNotesDialog"
      >
        <q-icon name="sticky_note_2" size="22px" />
        <div class="footer-note__content">
          <span>Nota del ticket (F8)</span>
          <strong>{{ activeTicketNotes || 'Sin observaciones' }}</strong>
        </div>
      </button>
      <div class="footer-total">
        <div class="text-h4 text-positive font-bold total-display">
          {{ formatMoney(totalImporte) }}
        </div>
        <div class="footer-total__actions">
          <button type="button" :disabled="!activeTicketId" @click="reimprimirTicket">
            Reimprimir ultimo ticket (F1)
          </button>
          <button type="button" :disabled="!activeTicketId" @click="cobrarVenta">
            Cobrar Venta (F12)
          </button>
        </div>
      </div>
    </div>

    <q-dialog v-model="createDialogOpen">
      <q-card class="create-ticket-card">
        <q-card-section>
          <div class="text-h6">Crear ticket</div>
          <div class="text-caption text-grey-7">
            Sin cliente se creara como ticket general. Con cliente tomara su nombre.
          </div>
        </q-card-section>

        <q-card-section class="q-pt-none">
          <q-select
            ref="clientSelectRef"
            v-model="selectedClientId"
            :options="clientOptions"
            label="Cliente"
            outlined
            clearable
            emit-value
            map-options
            option-label="label"
            option-value="value"
            :loading="loadingClients"
            :disable="loadingClients"
          />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Cancelar" color="grey-8" v-close-popup />
          <q-btn
            unelevated
            label="Guardar"
            color="blue-8"
            :loading="loadingCreate"
            @click="createTicket"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="editDialogOpen">
      <q-card class="ticket-dialog-card">
        <q-card-section>
          <div class="text-h6">Editar ticket</div>
          <div class="text-caption text-grey-7">
            Puedes cambiar el cliente o usar un nombre manual para quitar el cliente del ticket.
          </div>
        </q-card-section>

        <q-card-section class="q-pt-none">
          <q-option-group
            v-model="editMode"
            :options="editModeOptions"
            color="blue-8"
            inline
            class="q-mb-md"
          />

          <q-select
            v-if="editMode === 'client'"
            ref="editClientSelectRef"
            v-model="editClientId"
            :options="clientOptions"
            label="Cliente"
            outlined
            emit-value
            map-options
            option-label="label"
            option-value="value"
            :loading="loadingClients"
            :disable="loadingClients"
          />

          <q-input
            v-else
            ref="editNameInputRef"
            v-model="editTicketName"
            label="Nombre del ticket"
            outlined
            autofocus
            @keyup.enter="updateTicket"
          />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Cancelar" color="grey-8" v-close-popup />
          <q-btn
            unelevated
            label="Guardar"
            color="blue-8"
            :loading="loadingUpdate"
            @click="updateTicket"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="quantityDialogOpen" persistent>
      <q-card class="quantity-dialog-card">
        <q-card-section>
          <div class="text-h6">Cambiar cantidad</div>
          <div class="text-caption text-grey-7">
            {{ quantityProductName }}
          </div>
        </q-card-section>

        <q-card-section class="q-pt-none">
          <q-input
            ref="quantityInputRef"
            v-model.number="quantityValue"
            type="number"
            min="1"
            outlined
            autofocus
            label="Cantidad"
            @keydown.enter.prevent.stop="saveQuantity"
          />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Cancelar" color="grey-8" v-close-popup />
          <q-btn
            unelevated
            label="Guardar"
            color="blue-8"
            :loading="loadingQuantity"
            @click="saveQuantity"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="priceDialogOpen" persistent>
      <q-card class="price-dialog-card">
        <q-card-section class="price-dialog-header">
          <div>
            <div class="price-dialog-eyebrow">Precio manual</div>
            <div class="price-dialog-title">Cambiar Precio</div>
            <div class="price-dialog-product">
              {{ priceProductName }}
            </div>
          </div>
          <q-avatar color="white" text-color="blue-8" size="42px" icon="sell" />
        </q-card-section>

        <q-card-section class="price-dialog-body">
          <div class="price-reference-box">
            <div
              v-for="reference in priceReferenceRows"
              :key="reference.label"
              class="price-reference-row"
            >
              <span>{{ reference.label }}</span>
              <strong>{{ formatMoney(reference.value) }}</strong>
            </div>
          </div>

          <q-input
            ref="priceInputRef"
            v-model.number="priceValue"
            type="number"
            min="0"
            step="0.01"
            outlined
            autofocus
            prefix="$"
            input-class="price-input-control"
            class="price-input q-mt-md"
            @keydown.enter.prevent.stop="saveManualPrice"
          />
        </q-card-section>

        <q-card-actions align="right" class="price-dialog-actions">
          <q-btn flat label="Cancelar" color="grey-7" v-close-popup />
          <q-btn
            unelevated
            label="Actualizar Precio"
            color="blue-8"
            :loading="loadingPrice"
            @click="saveManualPrice"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="notesDialogOpen" persistent>
      <q-card class="notes-dialog-card">
        <q-card-section class="notes-dialog-header">
          <div>
            <div class="notes-dialog-eyebrow">F8 - Observaciones</div>
            <div class="notes-dialog-title">Notas del ticket</div>
            <div class="notes-dialog-ticket">{{ notesTicketName }}</div>
          </div>
          <q-avatar color="white" text-color="blue-8" size="42px" icon="sticky_note_2" />
        </q-card-section>

        <q-card-section class="notes-dialog-body">
          <q-input
            ref="notesInputRef"
            v-model="notesValue"
            type="textarea"
            outlined
            autofocus
            autogrow
            rows="6"
            placeholder="Ej. Sale mañana, cliente adelantó $500, entregar por paquetería..."
            input-class="notes-input-control"
          />
        </q-card-section>

        <q-card-actions align="right" class="notes-dialog-actions">
          <q-btn flat label="Cancelar" color="grey-7" v-close-popup />
          <q-btn
            unelevated
            label="Guardar nota"
            color="blue-8"
            :loading="loadingNotes"
            @click="saveTicketNotes"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="paymentDialogOpen" class="payment-dialog">
      <q-card class="payment-dialog-card">
        <q-card-section class="payment-dialog-toolbar">
          <div>
            <div class="payment-dialog-title">Total Nota:</div>
            <div class="payment-dialog-ticket">{{ activeTicket?.nombre || 'Ticket' }}</div>
            <div v-if="paymentTaxAmount > 0" class="payment-dialog-tax">
              Facturacion {{ formatMoney(paymentTaxBase) }} + impuestos
              {{ formatMoney(paymentTaxAmount) }}
            </div>
          </div>
          <q-space />
          <strong class="payment-dialog-total">{{ formatMoney(paymentChargeTotal) }}</strong>
        </q-card-section>

        <q-card-section class="payment-dialog-body">
          <section class="payment-panel">
            <div class="payment-rows">
              <div v-for="(payment, index) in paymentRows" :key="payment.uid" class="payment-row">
                <div class="payment-row-method">
                  <q-icon :name="paymentMethodMeta(payment.tipo_pago).icon" size="28px" />
                  <strong v-if="payment.fixed">{{ payment.tipo_pago }}</strong>
                  <q-select
                    v-else
                    v-model="payment.tipo_pago"
                    :options="paymentMethods"
                    option-label="label"
                    option-value="value"
                    emit-value
                    map-options
                    dense
                    borderless
                    @update:model-value="resetPaymentRowMeta(payment)"
                  />
                </div>

                <q-select
                  v-if="paymentNeedsAccount(payment.tipo_pago)"
                  v-model="payment.id_cuenta"
                  :options="accountOptions"
                  label="Cuenta"
                  popup-content-class="payment-select-menu"
                  emit-value
                  map-options
                  dense
                  outlined
                  class="payment-row-select"
                />

                <q-select
                  v-if="paymentNeedsAccount(payment.tipo_pago)"
                  v-model="payment.id_banco"
                  :options="bankOptions"
                  label="Banco"
                  popup-content-class="payment-select-menu"
                  emit-value
                  map-options
                  dense
                  outlined
                  class="payment-row-select"
                />

                <q-input
                  v-if="paymentNeedsDescription(payment.tipo_pago)"
                  v-model="payment.descripcion"
                  outlined
                  dense
                  label="Describa la cuenta..."
                  class="payment-row-description"
                />

                <q-input
                  :ref="(el) => setPaymentAmountRef(el, index)"
                  v-model.number="payment.monto"
                  type="number"
                  min="0"
                  step="0.01"
                  outlined
                  dense
                  prefix="$"
                  input-class="payment-row-amount-input"
                  class="payment-row-amount"
                />

                <div v-if="paymentCanBill(payment.tipo_pago)" class="payment-row-billing">
                  <q-checkbox
                    v-model="payment.facturacion"
                    label="Facturacion"
                    color="blue-8"
                    dense
                    @update:model-value="resetPaymentBilling(payment)"
                  />
                  <q-btn-toggle
                    v-if="payment.facturacion"
                    v-model="payment.facturacionRate"
                    :options="paymentBillingTaxOptions"
                    color="blue-8"
                    toggle-color="blue-8"
                    text-color="grey-8"
                    dense
                    unelevated
                    class="payment-row-billing-toggle"
                  />
                  <strong v-if="payment.facturacion" class="payment-row-billing-total">
                    Cobrar: {{ formatMoney(paymentRowChargedAmount(payment)) }}
                  </strong>
                </div>

                <q-btn
                  flat
                  round
                  color="grey-7"
                  icon="delete"
                  :disable="payment.fixed"
                  @click="removePaymentRow(index)"
                />
              </div>
            </div>

            <div class="payment-add-box">
              <q-select
                v-model="newPaymentType"
                :options="paymentAddOptions"
                label="Agregar tipo de pago"
                popup-content-class="payment-select-menu"
                option-label="label"
                option-value="value"
                emit-value
                map-options
                dense
                outlined
              />
              <q-btn
                unelevated
                color="blue-8"
                icon="add"
                label="Agregar"
                :disable="!newPaymentType"
                @click="handleAddPaymentSelection(newPaymentType)"
              />
            </div>

            <div v-if="paymentTaxAmount > 0" class="payment-tax-box">
              <div class="payment-tax-summary">
                <div>
                  <span>Venta</span>
                  <strong>{{ formatMoney(totalImporte) }}</strong>
                </div>
                <div>
                  <span>Facturado</span>
                  <strong>{{ formatMoney(paymentTaxBase) }}</strong>
                </div>
                <div>
                  <span>Impuestos</span>
                  <strong>{{ formatMoney(paymentTaxAmount) }}</strong>
                </div>
                <div>
                  <span>Total a cobrar</span>
                  <strong>{{ formatMoney(paymentChargeTotal) }}</strong>
                </div>
              </div>
            </div>

            <div class="payment-status-grid">
              <div class="payment-change-card">
                <span>Cambio</span>
                <strong class="payment-change-amount">
                  {{ formatMoney(paymentChange) }}
                  <q-tooltip v-if="paymentBalance > 0" class="payment-balance-tooltip">
                    Faltante: {{ formatMoney(paymentBalance) }}
                  </q-tooltip>
                </strong>
              </div>
            </div>
          </section>
        </q-card-section>
      </q-card>
    </q-dialog>

    <q-dialog v-model="newTypeDialogOpen">
      <q-card class="new-type-card">
        <q-card-section>
          <div class="new-type-title">Nuevo tipo de pago</div>
        </q-card-section>
        <q-card-section class="new-type-body">
          <q-input v-model="newTypeName" outlined label="Nombre" autofocus />
          <q-checkbox v-model="newTypeRequiresAccount" label="Usa banco y cuenta" />
          <q-checkbox v-model="newTypeRequiresDescription" label="Usa descripcion libre" />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancelar" color="grey-7" v-close-popup />
          <q-btn
            unelevated
            color="blue-8"
            label="Guardar"
            :loading="loadingPaymentType"
            @click="saveNewPaymentType"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="quoteDialogOpen" maximized>
      <q-card class="quote-dialog-card">
        <q-card-section class="quote-dialog-toolbar">
          <div>
            <div class="quote-dialog-eyebrow">Cotización</div>
            <div class="quote-dialog-title">{{ activeTicket?.nombre || 'Ticket' }}</div>
          </div>
          <q-space />
          <q-btn flat color="white" icon="content_copy" label="Copiar" @click="copyQuoteText" />

          <q-btn
            unelevated
            color="white"
            text-color="blue-8"
            icon="print"
            label="Imprimir / PDF"
            @click="printQuote"
          />
          <q-btn flat round color="white" icon="close" v-close-popup />
        </q-card-section>

        <q-card-section class="quote-preview-wrap">
          <div class="quote-sheet">
            <div class="quote-header">
              <img src="img/Mundo.png" alt="Importadora Supernova" class="quote-logo" />
              <div>
                <div class="quote-brand">Importadora<br /><strong>Supernova</strong></div>
              </div>
            </div>

            <div class="quote-meta">
              <div>
                <strong>ISU80223L27</strong><br />
                PEÑA 18<br />
                CALLE PEÑA Y PEÑA N.18 LOCAL 5-6<br />
                Teléfono: 5633533333<br />
                Fecha: {{ quoteDate }}<br />
                Nombre cliente: {{ activeTicket?.nombre || 'Ticket' }}
              </div>
              <h2>COTIZACIÓN</h2>
            </div>

            <table class="quote-table">
              <thead>
                <tr>
                  <th>CANT</th>
                  <th>CODIGO</th>
                  <th>DESCRIPCION</th>
                  <th>PRECIO</th>
                  <th>IMPORTE</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="product in productosNota" :key="product.id">
                  <td>{{ product.cantidad }}</td>
                  <td>{{ product.codigo }}</td>
                  <td>{{ product.nombre }}</td>
                  <td>{{ formatMoney(product.precio) }}</td>
                  <td>{{ formatMoney(product.precio * product.cantidad) }}</td>
                </tr>
              </tbody>
            </table>

            <div v-if="activeTicketNotes" class="quote-notes">
              <strong>Observaciones:</strong> {{ activeTicketNotes }}
            </div>

            <div class="quote-totals">
              <strong>Cantidad Total de Productos: {{ totalQuoteQuantity }}</strong>
              <strong>Precio Total: {{ formatMoney(totalImporte) }}</strong>
            </div>
          </div>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue'
import { useQuasar } from 'quasar'
import api from 'src/services/api'

const $q = useQuasar()
const selectedTicketStorageKey = 'supernova:selected-ticket-id'

const horaActual = ref('')
let relojInterval = null

function actualizarReloj() {
  const now = new Date()
  let h = now.getHours()
  const m = String(now.getMinutes()).padStart(2, '0')
  const s = String(now.getSeconds()).padStart(2, '0')
  const ampm = h >= 12 ? 'PM' : 'AM'
  h = h % 12 || 12
  horaActual.value = `${String(h).padStart(2, '0')}:${m}:${s}:${ampm}`
}

const tickets = ref([])
const clients = ref([])
const storeConfiguration = ref(null)
const activeTicketId = ref(null)
const ticketChipRefs = ref({})
const draggedTicketId = ref(null)
const dropTargetTicketId = ref(null)
const ticketProducts = ref({})
const productSuggestions = ref([])
const productSuggestionsMenuOpen = ref(false)
const highlightedProductIndex = ref(-1)
const activeProductRowId = ref(null)
const loadingTickets = ref(false)
const loadingClients = ref(false)
const loadingCreate = ref(false)
const loadingUpdate = ref(false)
const loadingProductSuggestions = ref(false)
const loadingAddProduct = ref(false)
const loadingQuantity = ref(false)
const loadingPrice = ref(false)
const loadingNotes = ref(false)
const loadingPayments = ref(false)
const loadingPaymentType = ref(false)
const createDialogOpen = ref(false)
const editDialogOpen = ref(false)
const quantityDialogOpen = ref(false)
const priceDialogOpen = ref(false)
const notesDialogOpen = ref(false)
const quoteDialogOpen = ref(false)
const paymentDialogOpen = ref(false)
const newTypeDialogOpen = ref(false)
const selectedClientId = ref(null)
const clientSelectRef = ref(null)
const editClientSelectRef = ref(null)
const editNameInputRef = ref(null)
const editingTicketId = ref(null)
const editMode = ref('manual')
const editClientId = ref(null)
const editTicketName = ref('')
const quantityInputRef = ref(null)
const quantityItemId = ref(null)
const quantityProductName = ref('')
const quantityValue = ref(1)
const quantityDialogReady = ref(false)
const priceInputRef = ref(null)
const priceItemId = ref(null)
const priceProductName = ref('')
const priceValue = ref(0)
const priceReference = ref({})
const priceDialogReady = ref(false)
const notesInputRef = ref(null)
const notesTicketId = ref(null)
const notesTicketName = ref('')
const notesValue = ref('')
const paymentRows = ref([])
const paymentAmountRefs = ref([])
const paymentBanks = ref([])
const paymentAccounts = ref([])
const paymentMethods = ref([])
const newPaymentType = ref(null)
const newTypeName = ref('')
const newTypeRequiresAccount = ref(false)
const newTypeRequiresDescription = ref(false)
let productSearchTimer = null
let productSearchRequestId = 0

const editModeOptions = [
  { label: 'Nombre manual', value: 'manual' },
  { label: 'Cliente', value: 'client' },
]
const defaultPaymentMethods = [
  { label: 'Efectivo', value: 'Efectivo', icon: 'payments' },
  { label: 'Tarjeta', value: 'Tarjeta', icon: 'credit_card', requiere_cuenta: true },
  {
    label: 'Transferencia',
    value: 'Transferencia',
    icon: 'account_balance',
    requiere_cuenta: true,
  },
  { label: 'Deposito', value: 'Deposito', icon: 'account_balance_wallet', requiere_cuenta: true },
  { label: 'Otras cuentas', value: 'Otras cuentas', icon: 'edit_note', requiere_descripcion: true },
]
const paymentBillingTaxOptions = [
  { label: '3%', value: 3 },
  { label: '5%', value: 5 },
  { label: '16%', value: 16 },
]
const billingPaymentTypes = new Set(['Transferencia', 'Tarjeta', 'Otras cuentas'])

const clientOptions = computed(() =>
  clients.value.map((client) => ({
    label: client.rfc ? `${client.nombre} - ${client.rfc}` : client.nombre,
    value: Number(client.id),
  })),
)
const bankOptions = computed(() =>
  paymentBanks.value.map((bank) => ({
    label: bank.nombre,
    value: Number(bank.id),
  })),
)
const accountOptions = computed(() =>
  paymentAccounts.value.map((account) => ({
    label: account.nombre,
    value: Number(account.id),
  })),
)
const paymentAddOptions = computed(() =>
  paymentMethods.value.filter((method) => method.value !== 'Efectivo'),
)

const productosNota = computed(() => ticketProducts.value[activeTicketId.value] || [])
const activeTicket = computed(
  () => tickets.value.find((ticket) => ticket.id === activeTicketId.value) || null,
)
const activeTicketNotes = computed(() => activeTicket.value?.observaciones || '')
const totalQuoteQuantity = computed(() =>
  productosNota.value.reduce((sum, product) => sum + Number(product.cantidad || 0), 0),
)
const quoteDate = computed(() => formatDate(new Date()))
const priceReferenceRows = computed(() => [
  { label: 'Precio Unidad', value: priceReference.value.precioUnidad },
  {
    label: `Precio Mayoreo - (${Number(priceReference.value.topeMayoreo || 0)}Pz)`,
    value: priceReference.value.precioMayoreo,
  },
  {
    label: `Precio Caja - (${Number(priceReference.value.topeCaja || 0)}Pz)`,
    value: priceReference.value.precioCaja,
  },
  { label: 'Precio Oferta General', value: priceReference.value.precioOfertaGeneral },
  { label: 'Precio Oferta Especial', value: priceReference.value.precioOfertaEspecial },
  { label: 'Precio Costo', value: priceReference.value.precioCosto },
])

async function loadTickets() {
  loadingTickets.value = true

  try {
    const response = await api.listTickets()
    tickets.value = response.data || []

    if (!tickets.value.some((ticket) => ticket.id === activeTicketId.value)) {
      const storedTicketId = Number(localStorage.getItem(selectedTicketStorageKey))
      activeTicketId.value = tickets.value.some((ticket) => ticket.id === storedTicketId)
        ? storedTicketId
        : tickets.value[0]?.id || null
    }

    persistSelectedTicket()
    if (activeTicketId.value) {
      await loadTicketItems(activeTicketId.value)
    }
    scrollActiveTicketIntoView()
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingTickets.value = false
  }
}

async function loadClients() {
  loadingClients.value = true

  try {
    const response = await api.listClients()
    clients.value = response.data || []
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingClients.value = false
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

function openCreateDialog() {
  selectedClientId.value = null
  createDialogOpen.value = true
  nextTick(() => clientSelectRef.value?.focus())

  if (clients.value.length === 0) {
    loadClients()
  }
}

async function createTicket() {
  loadingCreate.value = true

  try {
    const response = await api.createTicket({
      id_cliente: selectedClientId.value,
    })

    createDialogOpen.value = false
    activeTicketId.value = response.data.id
    persistSelectedTicket()
    await loadTickets()
    scrollActiveTicketIntoView()
    ticketProducts.value = {
      ...ticketProducts.value,
      [response.data.id]: [],
    }
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingCreate.value = false
  }
}

function openEditDialog(ticket) {
  selectTicket(ticket.id)
  editingTicketId.value = ticket.id
  editMode.value = ticket.id_cliente ? 'client' : 'manual'
  editClientId.value = ticket.id_cliente ? Number(ticket.id_cliente) : null
  editTicketName.value = ticket.nombre
  editDialogOpen.value = true

  if (clients.value.length === 0) {
    loadClients()
  }

  nextTick(() => {
    if (editMode.value === 'client') {
      editClientSelectRef.value?.focus()
      return
    }

    editNameInputRef.value?.focus()
    editNameInputRef.value?.select()
  })
}

async function updateTicket() {
  if (!editingTicketId.value || loadingUpdate.value) return

  if (editMode.value === 'manual' && !editTicketName.value.trim()) {
    notifyError('Escribe un nombre para el ticket')
    return
  }

  if (editMode.value === 'client' && !editClientId.value) {
    notifyError('Selecciona un cliente')
    return
  }

  loadingUpdate.value = true

  try {
    const response = await api.updateTicket({
      id: editingTicketId.value,
      nombre: editMode.value === 'manual' ? editTicketName.value.trim() : undefined,
      id_cliente: editMode.value === 'client' ? editClientId.value : null,
    })

    activeTicketId.value = response.data.id
    persistSelectedTicket()
    editDialogOpen.value = false
    await loadTickets()
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingUpdate.value = false
  }
}

function openNotesDialog() {
  const ticket = activeTicket.value

  if (!ticket) {
    notifyError('Selecciona un ticket')
    return
  }

  notesTicketId.value = ticket.id
  notesTicketName.value = ticket.nombre
  notesValue.value = ticket.observaciones || ''
  notesDialogOpen.value = true

  nextTick(() => {
    notesInputRef.value?.focus()
  })
}

async function saveTicketNotes() {
  if (!notesTicketId.value || loadingNotes.value) return

  loadingNotes.value = true

  try {
    const response = await api.updateTicketNotes({
      id: notesTicketId.value,
      observaciones: notesValue.value,
    })
    const observaciones = response.data?.observaciones || null

    tickets.value = tickets.value.map((ticket) =>
      ticket.id === notesTicketId.value ? { ...ticket, observaciones } : ticket,
    )
    notesDialogOpen.value = false
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingNotes.value = false
  }
}

async function deleteTicket(ticket) {
  $q.dialog({
    title: 'Eliminar ticket',
    message: `Seguro que deseas eliminar "${ticket.nombre}"?`,
    cancel: {
      flat: true,
      label: 'Cancelar',
      color: 'grey-8',
    },
    ok: {
      unelevated: true,
      label: 'Eliminar',
      color: 'blue-8',
    },
    persistent: true,
  }).onOk(async () => {
    try {
      await api.deleteTicket(ticket.id)
      const productsByTicket = { ...ticketProducts.value }
      delete productsByTicket[ticket.id]
      ticketProducts.value = productsByTicket
      await loadTickets()
    } catch (error) {
      notifyError(error.message)
    }
  })
}

function selectTicket(id) {
  if (draggedTicketId.value) return

  activeTicketId.value = id
  persistSelectedTicket()
  loadTicketItems(id)
  scrollActiveTicketIntoView()
}

function startTicketDrag(ticket, event) {
  draggedTicketId.value = ticket.id
  dropTargetTicketId.value = null
  activeTicketId.value = ticket.id
  persistSelectedTicket()

  event.dataTransfer.effectAllowed = 'move'
  event.dataTransfer.setData('text/plain', String(ticket.id))
}

function setTicketDropTarget(id) {
  if (draggedTicketId.value && draggedTicketId.value !== id) {
    dropTargetTicketId.value = id
  }
}

function clearTicketDropTarget(id) {
  if (dropTargetTicketId.value === id) {
    dropTargetTicketId.value = null
  }
}

async function dropTicket(targetTicket) {
  if (!draggedTicketId.value || draggedTicketId.value === targetTicket.id) {
    finishTicketDrag()
    return
  }

  const fromIndex = tickets.value.findIndex((ticket) => ticket.id === draggedTicketId.value)
  const toIndex = tickets.value.findIndex((ticket) => ticket.id === targetTicket.id)

  if (fromIndex === -1 || toIndex === -1) {
    finishTicketDrag()
    return
  }

  const reorderedTickets = [...tickets.value]
  const [movedTicket] = reorderedTickets.splice(fromIndex, 1)
  reorderedTickets.splice(toIndex, 0, movedTicket)
  tickets.value = reorderedTickets
  activeTicketId.value = movedTicket.id
  persistSelectedTicket()
  finishTicketDrag()

  try {
    await api.reorderTickets(reorderedTickets.map((ticket) => ticket.id))
  } catch (error) {
    notifyError(error.message)
    await loadTickets()
  }
}

function finishTicketDrag() {
  draggedTicketId.value = null
  dropTargetTicketId.value = null
}

function setTicketChipRef(id, element) {
  if (element) {
    ticketChipRefs.value[id] = element.$el || element
    return
  }

  delete ticketChipRefs.value[id]
}

function scrollActiveTicketIntoView() {
  nextTick(() => {
    ticketChipRefs.value[activeTicketId.value]?.scrollIntoView({
      block: 'nearest',
      inline: 'nearest',
      behavior: 'smooth',
    })
  })
}

onMounted(() => {
  actualizarReloj()
  relojInterval = setInterval(actualizarReloj, 1000)
  loadTickets()
  loadClients()
  loadStoreConfiguration()
  window.addEventListener('keydown', handleShortcutKeys)
})

onUnmounted(() => {
  clearInterval(relojInterval)
  window.clearTimeout(productSearchTimer)
  productSearchRequestId += 1
  window.removeEventListener('keydown', handleShortcutKeys)
})

const codigoBusqueda = ref('')
const inputCodigo = ref(null)
const productsTableRef = ref(null)

const columnas = [
  {
    name: 'almacen',
    label: 'Almacen',
    field: 'almacen',
    align: 'left',
    style: 'width: 92px',
    headerStyle: 'width: 92px',
  },
  {
    name: 'codigo',
    label: 'Codigo',
    field: 'codigo',
    align: 'left',
    style: 'width: 150px',
    headerStyle: 'width: 150px',
  },
  {
    name: 'nombre',
    label: 'Nombre',
    field: 'nombre',
    align: 'left',
    classes: 'product-name-cell',
    headerClasses: 'product-name-cell',
  },
  {
    name: 'cantidad',
    label: 'Cantidad',
    field: 'cantidad',
    align: 'center',
    classes: 'product-number-cell',
    headerClasses: 'product-number-cell',
    style: 'width: 100px',
    headerStyle: 'width: 100px',
  },
  {
    name: 'precio',
    label: 'Precio',
    field: 'precio',
    align: 'right',
    classes: 'product-money-cell',
    headerClasses: 'product-money-cell',
    style: 'width: 130px',
    headerStyle: 'width: 130px',
  },
  {
    name: 'tipoPrecio',
    label: 'Tipo/Precio',
    field: 'tipoPrecio',
    align: 'center',
    style: 'width: 128px',
    headerStyle: 'width: 128px',
  },
  {
    name: 'importe',
    label: 'Importe',
    field: 'importe',
    align: 'right',
    classes: 'product-money-cell',
    headerClasses: 'product-money-cell',
    style: 'width: 140px',
    headerStyle: 'width: 140px',
  },
]

async function loadTicketItems(ticketId) {
  if (!ticketId) return

  try {
    const response = await api.listTicketItems(ticketId)
    const items = response.data || []
    ticketProducts.value = {
      ...ticketProducts.value,
      [ticketId]: items,
    }
    keepActiveProductRow(items)
  } catch (error) {
    notifyError(error.message)
  }
}

function handleProductSearchInput(value) {
  clearActiveProductRow()
  window.clearTimeout(productSearchTimer)
  const search = String(value || '').trim()

  if (search.length < 1) {
    productSearchRequestId += 1
    productSuggestions.value = []
    productSuggestionsMenuOpen.value = false
    highlightedProductIndex.value = -1
    return
  }

  const requestId = (productSearchRequestId += 1)
  productSearchTimer = window.setTimeout(() => {
    searchProductSuggestions(search, requestId)
  }, 150)
}

async function searchProductSuggestions(search, requestId) {
  if (!activeTicketId.value) return

  loadingProductSuggestions.value = true

  try {
    const response = await api.searchProducts(search)
    if (requestId !== productSearchRequestId || search !== codigoBusqueda.value.trim()) {
      return
    }
    productSuggestions.value = response.data || []
    productSuggestionsMenuOpen.value = codigoBusqueda.value.trim().length > 0
    highlightedProductIndex.value = -1
  } catch (error) {
    if (requestId !== productSearchRequestId) return
    notifyError(error.message)
    productSuggestions.value = []
    productSuggestionsMenuOpen.value = false
    highlightedProductIndex.value = -1
  } finally {
    if (requestId === productSearchRequestId) {
      loadingProductSuggestions.value = false
    }
  }
}

function resetProductSearchState({ focus = true } = {}) {
  window.clearTimeout(productSearchTimer)
  productSearchRequestId += 1
  codigoBusqueda.value = ''
  productSuggestions.value = []
  productSuggestionsMenuOpen.value = false
  highlightedProductIndex.value = -1
  loadingProductSuggestions.value = false

  if (focus) {
    nextTick(() => inputCodigo.value?.focus())
  } else {
    nextTick(() => inputCodigo.value?.blur())
  }
}

function openProductSuggestions() {
  clearActiveProductRow()

  if (codigoBusqueda.value.trim()) {
    productSuggestionsMenuOpen.value = true
  }
}

function closeProductSuggestions() {
  productSuggestionsMenuOpen.value = false
  highlightedProductIndex.value = -1
}

function closeProductSuggestionsLater() {
  window.setTimeout(closeProductSuggestions, 120)
}

function moveProductHighlight(direction) {
  if (!productSuggestionsMenuOpen.value && productSuggestions.value.length > 0) {
    productSuggestionsMenuOpen.value = true
  }

  if (productSuggestions.value.length === 0) return

  const lastIndex = productSuggestions.value.length - 1
  const nextIndex = highlightedProductIndex.value + direction

  if (nextIndex < 0) {
    highlightedProductIndex.value = lastIndex
    return
  }

  if (nextIndex > lastIndex) {
    highlightedProductIndex.value = 0
    return
  }

  highlightedProductIndex.value = nextIndex
}

async function addSelectedProduct(product) {
  if (!product) return

  productSuggestionsMenuOpen.value = false
  await addProductToTicket(product.codigo)
}

async function agregarProducto() {
  if (!codigoBusqueda.value.trim() || !activeTicketId.value) return

  const highlightedProduct = productSuggestionsMenuOpen.value
    ? productSuggestions.value[highlightedProductIndex.value]
    : null

  productSuggestionsMenuOpen.value = false
  await addProductToTicket(
    highlightedProduct?.codigo || extractTypedProductCode(codigoBusqueda.value),
  )
}

async function addProductToTicket(codigo) {
  if (!codigo || !activeTicketId.value || loadingAddProduct.value) return

  loadingAddProduct.value = true
  let productAdded = false

  try {
    const response = await api.addTicketItem({
      id_ticket: activeTicketId.value,
      codigo,
    })
    ticketProducts.value = {
      ...ticketProducts.value,
      [activeTicketId.value]: response.data || [],
    }
    selectLastChangedProduct(codigo, response.data || [])
    productAdded = true
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingAddProduct.value = false
    resetProductSearchState({ focus: !productAdded })
  }
}

function keepActiveProductRow(items) {
  if (items.some((item) => item.id === activeProductRowId.value)) return

  activeProductRowId.value = items[0]?.id || null
}

function selectLastChangedProduct(codigo, items) {
  const normalizedCode = normalizeProductCode(codigo)
  const row = [...items]
    .reverse()
    .find((item) => normalizeProductCode(item.codigo) === normalizedCode)
  activeProductRowId.value = row?.id || items.at(-1)?.id || null
  scrollActiveProductIntoView()
}

function normalizeProductCode(codigo) {
  return String(codigo || '')
    .trim()
    .toUpperCase()
}

function selectProductRow(id) {
  activeProductRowId.value = id
}

function clearActiveProductRow() {
  activeProductRowId.value = null
}

function moveActiveProductRow(direction) {
  const rows = productosNota.value

  if (rows.length === 0) return

  const currentIndex = rows.findIndex((row) => row.id === activeProductRowId.value)
  const nextIndex =
    currentIndex === -1 ? 0 : Math.min(rows.length - 1, Math.max(0, currentIndex + direction))

  activeProductRowId.value = rows[nextIndex].id
  scrollActiveProductIntoView()
}

function activeProductRow() {
  return productosNota.value.find((row) => row.id === activeProductRowId.value) || null
}

function scrollActiveProductIntoView() {
  nextTick(() => {
    const activeRowIndex = productosNota.value.findIndex(
      (row) => row.id === activeProductRowId.value,
    )

    if (activeRowIndex === -1) return

    productsTableRef.value?.scrollTo?.(activeRowIndex)

    window.requestAnimationFrame(() => {
      document.querySelector('.tabla-productos .product-row--active')?.scrollIntoView({
        block: 'nearest',
        inline: 'nearest',
        behavior: 'smooth',
      })
    })
  })
}

function openQuantityDialog(row = activeProductRow()) {
  if (!row) return

  quantityDialogReady.value = false
  activeProductRowId.value = row.id
  quantityItemId.value = row.id
  quantityProductName.value = `(${row.codigo}) ${row.nombre}`
  quantityValue.value = Number(row.cantidad) || 1
  quantityDialogOpen.value = true

  window.setTimeout(() => {
    quantityDialogReady.value = true
    quantityInputRef.value?.focus()
    quantityInputRef.value?.select()
  }, 80)
}

async function saveQuantity() {
  if (!quantityDialogReady.value) return

  const quantity = Number(quantityValue.value)

  if (
    !activeTicketId.value ||
    !quantityItemId.value ||
    !Number.isInteger(quantity) ||
    quantity < 1
  ) {
    notifyError('Escribe una cantidad valida')
    return
  }

  await updateProductQuantity(quantityItemId.value, quantity)
  quantityDialogOpen.value = false
  quantityDialogReady.value = false
  nextTick(() => inputCodigo.value?.blur())
}

function openPriceDialog(row = activeProductRow()) {
  if (!row) return

  priceDialogReady.value = false
  activeProductRowId.value = row.id
  priceItemId.value = row.id
  priceProductName.value = `(${row.codigo}) ${row.nombre}`
  priceValue.value = Number(row.precio) || 0
  priceReference.value = {
    precioUnidad: row.precioUnidad,
    precioMayoreo: row.precioMayoreo,
    precioCaja: row.precioCaja,
    topeMayoreo: row.topeMayoreo,
    topeCaja: row.topeCaja,
    precioOfertaGeneral: row.precioOfertaGeneral,
    precioOfertaEspecial: row.precioOfertaEspecial,
    precioCosto: row.precioCosto,
  }
  priceDialogOpen.value = true

  window.setTimeout(() => {
    priceDialogReady.value = true
    priceInputRef.value?.focus()
    priceInputRef.value?.select()
  }, 80)
}

async function saveManualPrice() {
  if (!priceDialogReady.value) return

  const price = Number(priceValue.value)

  if (!activeTicketId.value || !priceItemId.value || Number.isNaN(price) || price < 0) {
    notifyError('Escribe un precio valido')
    return
  }

  loadingPrice.value = true

  try {
    const response = await api.updateTicketItemPrice({
      id_ticket: activeTicketId.value,
      id: priceItemId.value,
      precio: price,
    })
    ticketProducts.value = {
      ...ticketProducts.value,
      [activeTicketId.value]: response.data || [],
    }
    activeProductRowId.value = priceItemId.value
    priceDialogOpen.value = false
    priceDialogReady.value = false
    nextTick(() => inputCodigo.value?.blur())
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingPrice.value = false
  }
}

async function adjustActiveProductQuantity(delta) {
  const row = activeProductRow()

  if (!row || loadingQuantity.value) return

  const nextQuantity = Number(row.cantidad) + delta

  if (nextQuantity < 1) return

  quantityItemId.value = row.id
  quantityValue.value = nextQuantity
  await updateProductQuantity(row.id, nextQuantity)
}

async function updateProductQuantity(itemId, quantity) {
  if (!activeTicketId.value || !itemId || !Number.isInteger(quantity) || quantity < 1) {
    notifyError('Escribe una cantidad valida')
    return
  }

  loadingQuantity.value = true

  try {
    const response = await api.updateTicketItem({
      id_ticket: activeTicketId.value,
      id: itemId,
      cantidad: quantity,
    })
    ticketProducts.value = {
      ...ticketProducts.value,
      [activeTicketId.value]: response.data || [],
    }
    activeProductRowId.value = itemId
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingQuantity.value = false
  }
}

async function deleteActiveProductRow() {
  const rows = productosNota.value
  const currentIndex = rows.findIndex((row) => row.id === activeProductRowId.value)
  const row = rows[currentIndex]

  if (!row || loadingQuantity.value) return

  const nextRow = rows[currentIndex - 1] || rows[currentIndex + 1] || null
  loadingQuantity.value = true

  try {
    const response = await api.deleteTicketItem({
      id_ticket: activeTicketId.value,
      id: row.id,
    })
    ticketProducts.value = {
      ...ticketProducts.value,
      [activeTicketId.value]: response.data || [],
    }
    activeProductRowId.value = nextRow?.id || null
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingQuantity.value = false
  }
}

async function cycleActiveProductPrice() {
  const row = activeProductRow()

  if (!row || loadingQuantity.value || row.tipoPrecio === 'oferta') return

  loadingQuantity.value = true

  try {
    const response = await api.cycleTicketItemPrice({
      id_ticket: activeTicketId.value,
      id: row.id,
    })
    ticketProducts.value = {
      ...ticketProducts.value,
      [activeTicketId.value]: response.data || [],
    }
    activeProductRowId.value = row.id
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingQuantity.value = false
  }
}

function extractTypedProductCode(value) {
  const typedValue = value.trim()
  const suggestionMatch = typedValue.match(/^\(([^)]+)\)/)

  return (suggestionMatch?.[1] || typedValue).trim()
}

const totalProductos = computed(() => productosNota.value.length)
const totalImporte = computed(() =>
  productosNota.value.reduce((sum, product) => sum + product.precio * product.cantidad, 0),
)
const paymentTotal = computed(() =>
  paymentRows.value.reduce((sum, payment) => sum + paymentRowChargedAmount(payment), 0),
)
const paymentTaxBase = computed(() =>
  paymentRows.value.reduce(
    (sum, payment) => sum + (payment.facturacion ? Number(payment.monto || 0) : 0),
    0,
  ),
)
const paymentTaxAmount = computed(() =>
  paymentRows.value.reduce((sum, payment) => sum + paymentRowTaxAmount(payment), 0),
)
const paymentChargeTotal = computed(() => totalImporte.value + paymentTaxAmount.value)
const paymentBalance = computed(() => Math.max(paymentChargeTotal.value - paymentTotal.value, 0))
const paymentChange = computed(() => Math.max(paymentTotal.value - paymentChargeTotal.value, 0))
const paymentBillingSummaryRows = computed(() =>
  paymentRows.value
    .filter((payment) => payment.facturacion && paymentRowTaxAmount(payment) > 0)
    .map((payment) => ({
      type: payment.tipo_pago,
      base: Number(payment.monto || 0),
      rate: Number(payment.facturacionRate || 0),
      tax: paymentRowTaxAmount(payment),
      total: paymentRowChargedAmount(payment),
    })),
)

function descargarCotizacion() {
  if (!activeTicketId.value) {
    notifyError('Selecciona un ticket')
    return
  }

  if (productosNota.value.length === 0) {
    notifyError('Agrega productos para cotizar')
    return
  }

  quoteDialogOpen.value = true
}

function copyQuoteText() {
  navigator.clipboard
    ?.writeText(quotePlainText())
    .then(() => {
      $q.notify({
        type: 'positive',
        message: 'Cotización copiada',
        position: 'top',
      })
    })
    .catch(() => {
      notifyError('No se pudo copiar la cotización')
    })
}

function printQuote() {
  printHtml(quotePrintHtml())
}

function quotePlainText() {
  const lines = [
    'IMPORTADORA SUPERNOVA',
    `COTIZACIÓN - ${quoteDate.value}`,
    `Cliente: ${activeTicket.value?.nombre || 'Ticket'}`,
    '',
    ...productosNota.value.map(
      (product) =>
        `${product.cantidad} x ${product.codigo} - ${product.nombre} | ${formatMoney(product.precio)} | ${formatMoney(product.precio * product.cantidad)}`,
    ),
    '',
    `Cantidad total: ${totalQuoteQuantity.value}`,
    `Total: ${formatMoney(totalImporte.value)}`,
  ]

  if (activeTicketNotes.value) {
    lines.push('', `Observaciones: ${activeTicketNotes.value}`)
  }

  return lines.join('\n')
}

function quotePrintHtml() {
  const rows = productosNota.value
    .map(
      (product) => `
        <tr>
          <td>${escapeHtml(product.cantidad)}</td>
          <td>${escapeHtml(product.codigo)}</td>
          <td>${escapeHtml(product.nombre)}</td>
          <td>${escapeHtml(formatMoney(product.precio))}</td>
          <td>${escapeHtml(formatMoney(product.precio * product.cantidad))}</td>
        </tr>
      `,
    )
    .join('')
  const notes = activeTicketNotes.value
    ? `<div class="notes"><strong>Observaciones:</strong> ${escapeHtml(activeTicketNotes.value)}</div>`
    : ''

  return `
    <!doctype html>
    <html>
      <head>
        <meta charset="utf-8" />
        <title>Cotización ${escapeHtml(activeTicket.value?.nombre || 'Ticket')}</title>
        <style>
          * { box-sizing: border-box; }
          @page { size: A4 portrait; margin: 12mm; }
          html, body { margin: 0; padding: 0; background: #fff; font-family: Arial, sans-serif; color: #000; }
          .sheet { width: 100%; margin: 0; padding: 0; background: #fff; }
          .header { display: flex; align-items: center; gap: 12px; }
          .logo { width: 64px; height: 64px; object-fit: contain; }
          .brand { color: #f00; font-size: 18px; font-weight: 900; line-height: .9; text-transform: uppercase; }
          .brand strong { font-size: 26px; }
          .meta { display: grid; grid-template-columns: 1fr 1fr; align-items: end; margin-top: 18px; font-size: 12px; line-height: 1.25; }
          h1 { margin: 0; text-align: center; font-size: 16px; }
          table { width: 100%; margin-top: 34px; border-collapse: collapse; font-size: 12px; }
          th { background: #7fb0bc; padding: 6px; text-align: center; }
          td { padding: 6px; font-weight: 700; text-align: center; }
          td:nth-child(3) { text-align: left; }
          tbody tr:nth-child(even) { background: #d5edf2; }
          .notes { margin-top: 18px; padding: 10px; background: #eef7ff; border-left: 4px solid #1976d2; font-size: 12px; }
          .totals { display: flex; justify-content: space-between; margin-top: 26px; padding: 0 12px; font-size: 16px; font-weight: 900; }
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
          <div class="meta">
            <div>
              <strong>ISU80223L27</strong><br>
              PEÑA 18<br>
              CALLE PEÑA Y PEÑA N.18 LOCAL 5-6<br>
              Teléfono: 5633533333<br>
              Fecha: ${escapeHtml(quoteDate.value)}<br>
              Nombre cliente: ${escapeHtml(activeTicket.value?.nombre || 'Ticket')}
            </div>
            <h1>COTIZACIÓN</h1>
          </div>
          <table>
            <thead>
              <tr>
                <th>CANT</th>
                <th>CODIGO</th>
                <th>DESCRIPCION</th>
                <th>PRECIO</th>
                <th>IMPORTE</th>
              </tr>
            </thead>
            <tbody>${rows}</tbody>
          </table>
          ${notes}
          <div class="totals">
            <span>Cantidad Total de Productos: ${escapeHtml(totalQuoteQuantity.value)}</span>
            <span>Precio Total: ${escapeHtml(formatMoney(totalImporte.value))}</span>
          </div>
        </main>
      </body>
    </html>
  `
}

function imprimirOrden() {
  if (!activeTicketId.value) {
    notifyError('Selecciona un ticket')
    return
  }

  if (productosNota.value.length === 0) {
    notifyError('Agrega productos para imprimir la orden')
    return
  }

  printHtml(pickupOrderPrintHtml())
}

function pickupOrderPrintHtml() {
  const rows = productosNota.value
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
  const notes = activeTicketNotes.value
    ? `<div class="notes"><strong>Observaciones:</strong> ${escapeHtml(activeTicketNotes.value)}</div>`
    : ''

  return `
    <!doctype html>
    <html>
      <head>
        <meta charset="utf-8" />
        <title>Orden de recojo ${escapeHtml(activeTicket.value?.nombre || 'Ticket')}</title>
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
          .notes { margin-top: 16px; padding: 10px; background: #eef7ff; border-left: 4px solid #1976d2; font-size: 12px; }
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
            <div><strong>Nombre cliente:</strong> <span class="dot"></span> ${escapeHtml(activeTicket.value?.nombre || 'Ticket')}</div>
            <div><strong>Fecha:</strong> ${escapeHtml(quoteDate.value)}</div>
          </div>
          <table>
            <thead>
              <tr>
                <th>Cantidad</th>
                <th>Código</th>
                <th>Nombre</th>
                <th>Estatus</th>
              </tr>
            </thead>
            <tbody>${rows}</tbody>
          </table>
          ${notes}
          <div class="internal-note">
            Esta orden es de uso interno de la empresa y se usa en la recolección del pedido del cliente.
            No es válido como nota de compra o factura.
          </div>
          <div class="totals">
            <span>Cantidad total de productos: ${escapeHtml(productosNota.value.length)}</span>
            <span>Cantidad total de piezas: ${escapeHtml(totalQuoteQuantity.value)}</span>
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

function salesNotePrintHtml({
  folio,
  ticketName,
  date,
  products,
  subtotal,
  taxRows = [],
  taxAmount,
  total,
  totalPieces,
  store,
}) {
  const storeName = escapeHtml(store?.nombre_tienda || 'Sucursal')
  const storeAddress = escapeHtml(store?.direccion_tienda || 'Direccion de tienda')
  const storeRfc = escapeHtml(store?.rfc_tienda || 'RFC')
  const storePhone = escapeHtml(store?.phone_tienda || 'Telefono')
  const rows = products
    .map(
      (product) => `
        <tr>
          <td>${escapeHtml(product.codigo)}</td>
          <td>${escapeHtml(product.nombre)}</td>
          <td>${escapeHtml(product.cantidad)}</td>
          <td>${escapeHtml(formatMoney(product.precio))}</td>
          <td>${escapeHtml(formatMoney(product.precio * product.cantidad))}</td>
        </tr>
      `,
    )
    .join('')

  return `
    <!doctype html>
<html>
  <head>
    <meta charset="utf-8" />
    <title>Nota ${escapeHtml(folio || '')}</title>

    <style>
      * {
        box-sizing: border-box;
      }

      @page {
        size: A4 portrait;
        margin: 8mm;
      }

      html,
      body {
        margin: 0;
        padding: 0;
        background: #fff;
        font-family: Arial, Helvetica, sans-serif;
        color: #000;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }

      .sheet {
        width: 100%;
        margin: 0;
        padding: 0;
        background: #fff;
      }

      /* =========================
         ENCABEZADO
      ========================= */

      .top {
        display: grid;
        grid-template-columns: 145px 1fr 175px;
        gap: 14px;
        align-items: stretch;
        margin-bottom: 8px;
      }

      .brand-box {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        border-right: 1px solid #000;
        padding-right: 14px;
        text-align: center;
      }

      .logo {
        width: 72px;
        height: 72px;
        object-fit: contain;
        filter: grayscale(1) contrast(1.4);
        margin-bottom: 4px;
      }

      .brand-small {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.8px;
        line-height: 1;
        text-transform: uppercase;
      }

      .brand-big {
        margin-top: 2px;
        font-size: 22px;
        font-weight: 900;
        line-height: 1;
        letter-spacing: -0.4px;
        text-transform: uppercase;
      }

      .company-box {
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 2px 0;
      }

      .doc-title {
        margin: 0 0 7px;
        text-align: center;
        font-size: 24px;
        font-weight: 900;
        line-height: 1;
        letter-spacing: 0.8px;
      }

      .company-line {
        display: none;
      }

      .store-db-line {
        display: grid;
        grid-template-columns: 58px 1fr;
        gap: 4px;
        margin-bottom: 2px;
        font-size: 9.5px;
        line-height: 1.25;
      }

      .store-db-line strong {
        font-weight: 900;
      }

      .right-box {
        display: flex;
        flex-direction: column;
        justify-content: center;
        border-left: 1px solid #000;
        padding-left: 14px;
      }

      .folio-box {

        color: black;
        border-radius: 5px;
        padding: 8px 10px;
        margin-bottom: 7px;
        border: 1px dashed #000;
      }

      .folio-label {
        display: block;
        margin-bottom: 2px;
        font-size: 8px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.8px;
      }

      .folio-value {
        display: block;
        font-size: 20px;
        font-weight: 900;
        line-height: 1;
      }

      .date-box {
        border: 1px solid #777;
        border-radius: 4px;
        padding: 7px 8px;
        font-size: 8.5px;
        line-height: 1.45;
      }

      .date-row {
        display: grid;
        grid-template-columns: 48px 1fr;
        gap: 4px;
      }

      .date-row strong {
        font-weight: 900;
      }

      /* =========================
         DATOS DEL CLIENTE
      ========================= */

      .customer-bar {
        display: grid;
        grid-template-columns: 1fr 190px;
        gap: 10px;
        align-items: center;
        margin-bottom: 5px;
        padding: 5px 7px;
        border-top: 1px solid #000;
        border-bottom: 1px solid #000;
        font-size: 9.5px;
      }

      .customer-bar strong {
        font-weight: 900;
      }

      .customer-date {
        text-align: right;
        white-space: nowrap;
      }

      /* =========================
         TABLA
      ========================= */

      table {
        width: 100%;
        margin: 0;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 8.8px;
      }

      thead {
        display: table-header-group;
      }

      th {
        padding: 4px;
        background: #000;
        color: #fff;
        border-right: 1px solid #fff;
        font-size: 8.2px;
        font-weight: 900;
        text-align: center;
        letter-spacing: 0.15px;
      }

      th:last-child {
        border-right: none;
      }

      td {
        padding: 3px 5px;
        border-bottom: 0.5px solid #bcbcbc;
        vertical-align: middle;
        line-height: 1.12;
      }

      tbody tr:last-child td {
        border-bottom: 1px solid #000;
      }

      th:nth-child(1),
      td:nth-child(1) {
        width: 10%;
        text-align: center;
        font-weight: 700;
      }

      th:nth-child(2),
      td:nth-child(2) {
        width: 53%;
        text-align: left;
      }

      th:nth-child(3),
      td:nth-child(3) {
        width: 7%;
        text-align: center;
      }

      th:nth-child(4),
      td:nth-child(4) {
        width: 14%;
        text-align: right;
        white-space: nowrap;
      }

      th:nth-child(5),
      td:nth-child(5) {
        width: 16%;
        text-align: right;
        white-space: nowrap;
        font-weight: 800;
      }

      /* =========================
         RESUMEN FINAL
      ========================= */

      .summary-card {
        margin-top: 7px;
        border: 1px solid #000;
        border-radius: 5px;
        display: grid;
        grid-template-columns: 180px 1fr 315px;
        align-items: stretch;
        overflow: hidden;
        min-height: 60px;
        break-inside: avoid;
      }

      .pieces-box {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 10px;
        border-right: 1px solid #000;
      }

      .pieces-icon {
        width: 40px;
        height: 40px;
        flex: 0 0 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 5px;
        background: #000;
        color: #fff;
        font-size: 18px;
        font-weight: 900;
      }

      .pieces-value {
        font-size: 18px;
        font-weight: 900;
        line-height: 1;
      }

      .pieces-label {
        margin-top: 4px;
        font-size: 7.5px;
        font-weight: 700;
        text-transform: uppercase;
      }

      .thanks-box {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 8px 10px;
        text-align: center;
      }

      .thanks-title {
        margin-bottom: 3px;
        font-size: 10.5px;
        font-weight: 900;
        text-transform: uppercase;
      }

      .thanks-text {
        font-size: 7.5px;
        line-height: 1.2;
      }

      .totals-box {
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        border-left: 1px solid #000;
      }

      .tax-lines {
        padding: 6px 9px 4px;
        font-size: 8px;
      }

      .tax-lines div {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 10px;
        margin-bottom: 2px;
      }

      .tax-lines strong {
        font-weight: 900;
      }

      .grand-total {
        display: grid;
        grid-template-columns: 95px 1fr;
        min-height: 43px;
        border-top: 1px solid #000;
      }

      .grand-total-label {
        display: flex;
        align-items: center;
        justify-content: center;
        background: #000;
        color: #fff;
        font-size: 16px;
        font-weight: 900;
        text-transform: uppercase;
      }

      .grand-total-value {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        padding: 6px 10px;
        font-size: 21px;
        font-weight: 900;
        line-height: 1;
        white-space: nowrap;
      }

      /* =========================
         PIE
      ========================= */

      .footer {
        margin-top: 8px;
        text-align: center;
        break-inside: avoid;
      }

      .policy {
        font-size: 8.5px;
        font-weight: 900;
        text-transform: uppercase;
      }

      .site {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        gap: 10px;
        align-items: center;
        margin-top: 7px;
        font-size: 8px;
        font-weight: 700;
        letter-spacing: 2px;
      }

      .site::before,
      .site::after {
        content: "";
        height: 1px;
        background: #000;
      }

      /* =========================
         IMPRESIÓN
      ========================= */

      @media print {
        html,
        body {
          width: 100%;
          height: auto;
        }

        .sheet {
          break-after: auto;
          page-break-after: auto;
          box-shadow: none;
        }

        .top,
        .customer-bar,
        .summary-card,
        .footer {
          break-inside: avoid;
        }

        tr {
          break-inside: avoid;
          page-break-inside: avoid;
        }
      }
    </style>
  </head>

  <body>
    <main class="sheet">

      <section class="top">

        <div class="brand-box">
          <img
            class="logo"
            src="${window.location.origin}/img/logo_super.png"

          />


        </div>

        <div class="company-box">

          <h1 class="doc-title">
            NOTA DE VENTA
          </h1>

          <div class="store-db-line">
            <strong>SUCURSAL</strong>
            <span>${storeName}</span>
          </div>

          <div class="store-db-line">
            <strong>DIRECCION</strong>
            <span>${storeAddress}</span>
          </div>

          <div class="store-db-line">
            <strong>RFC</strong>
            <span>${storeRfc}</span>
          </div>

          <div class="store-db-line">
            <strong>TEL.</strong>
            <span>${storePhone}</span>
          </div>



        </div>

        <div class="right-box">

          <div class="folio-box">
            <span class="folio-label">
              Folio
            </span>
            <span class="folio-value">
              ${escapeHtml(folio || '')}
            </span>
          </div>

          <div class="date-box">

            <div class="date-row">
              <strong>FECHA:</strong>
              <span>${escapeHtml(date)}</span>
            </div>

            <div class="date-row">
              <strong>CLIENTE:</strong>
              <span>${escapeHtml(ticketName || 'Ticket')}</span>
            </div>

          </div>
        </div>

      </section>

      <section class="customer-bar">
        <div>
          <strong>CLIENTE / TICKET:</strong>
          ${escapeHtml(ticketName || 'Ticket')}
        </div>

        <div class="customer-date">
          <strong>FECHA:</strong>
          ${escapeHtml(date)}
        </div>
      </section>

      <table>
        <thead>
          <tr>
            <th>COD</th>
            <th>DESCRIPCIÓN</th>
            <th>CANT.</th>
            <th>P. UNITARIO</th>
            <th>IMPORTE</th>
          </tr>
        </thead>

        <tbody>
          ${rows}
        </tbody>
      </table>

      <section class="summary-card">

        <div class="pieces-box">

          <div class="pieces-icon">
            □
          </div>

          <div>
            <div class="pieces-value">
              ${escapeHtml(totalPieces)} PZ
            </div>

            <div class="pieces-label">
              N° de artículos
            </div>
          </div>

        </div>

        <div class="thanks-box">
          <div>
            <div class="thanks-title">
              ¡Gracias por su compra!
            </div>

            <div class="thanks-text">
              Conserva esta nota para cualquier aclaración.
            </div>
          </div>
        </div>

        <div class="totals-box">

          ${
            taxRows.length > 0
              ? `
                <div class="tax-lines">

                  <div>
                    <span>Subtotal</span>
                    <strong>${escapeHtml(formatMoney(subtotal))}</strong>
                  </div>

                  ${taxRows
                    .map(
                      (tax) => `
                        <div>
                          <span>${escapeHtml(tax.type)} ${escapeHtml(tax.rate)}%</span>
                          <strong>${escapeHtml(formatMoney(tax.tax))}</strong>
                        </div>
                      `,
                    )
                    .join('')}

                  <div>
                    <span>Impuestos</span>
                    <strong>${escapeHtml(formatMoney(taxAmount))}</strong>
                  </div>

                </div>
              `
              : ''
          }

          <div class="grand-total">
            <div class="grand-total-label">
              TOTAL
            </div>

            <div class="grand-total-value">
              ${escapeHtml(formatMoney(total))}
            </div>
          </div>

        </div>

      </section>

      <footer class="footer">

        <div class="policy">
          NO HAY CAMBIOS NI DEVOLUCIONES
        </div>

        <div class="site">
          <span>www.importadorasupernova.com</span>
        </div>

      </footer>

    </main>
  </body>
</html>
  `
}

function printHtml(html) {
  const iframe = document.createElement('iframe')
  iframe.setAttribute('title', 'Vista de impresión')
  iframe.style.position = 'fixed'
  iframe.style.right = '0'
  iframe.style.bottom = '0'
  iframe.style.width = '0'
  iframe.style.height = '0'
  iframe.style.border = '0'
  iframe.style.opacity = '0'

  document.body.appendChild(iframe)

  const iframeWindow = iframe.contentWindow
  const iframeDocument = iframe.contentDocument || iframeWindow?.document

  if (!iframeWindow || !iframeDocument) {
    iframe.remove()
    notifyError('No se pudo preparar la impresión')
    return
  }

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
function reimprimirTicket() {
  api
    .getLastOrderRegistry()
    .then((response) => {
      const rows = response.data || []

      if (rows.length === 0) {
        notifyError('No hay folios para reimprimir')
        return
      }

      const firstRow = rows[0]
      const products = rows.map((row) => ({
        codigo: row.codigo,
        nombre: row.producto,
        cantidad: Number(row.cantidad || 0),
        precio: Number(row.costo_venta || 0),
      }))
      const total = rows.reduce((sum, row) => sum + Number(row.importe || 0), 0)
      const totalPieces = rows.reduce((sum, row) => sum + Number(row.cantidad || 0), 0)

      printHtml(
        salesNotePrintHtml({
          folio: firstRow.folio,
          ticketName: firstRow.nombre_ticket || 'Ticket',
          date: formatDate(firstRow.fecha ? new Date(firstRow.fecha) : new Date()),
          products,
          total,
          totalPieces,
          store: storeConfiguration.value,
        }),
      )
    })
    .catch((error) => {
      notifyError(error.message)
    })
}
function paymentNeedsAccount(type) {
  return Boolean(paymentMethodMeta(type).requiere_cuenta)
}

function paymentNeedsDescription(type) {
  return Boolean(paymentMethodMeta(type).requiere_descripcion)
}

function paymentCanBill(type) {
  return billingPaymentTypes.has(type)
}

function paymentMethodMeta(type) {
  return (
    paymentMethods.value.find((method) => method.value === type) ||
    defaultPaymentMethods.find((method) => method.value === type) ||
    defaultPaymentMethods[0]
  )
}

function createPaymentRow(type = 'Efectivo', amount = 0, fixed = false) {
  return {
    uid: `${Date.now()}-${Math.random().toString(16).slice(2)}`,
    tipo_pago: type,
    id_banco: null,
    id_cuenta: null,
    descripcion: '',
    monto: Number(amount || 0),
    facturacion: false,
    facturacionRate: 3,
    fixed,
  }
}

function resetPaymentRowMeta(payment) {
  if (!paymentNeedsAccount(payment.tipo_pago)) {
    payment.id_banco = null
    payment.id_cuenta = null
  }

  if (!paymentNeedsDescription(payment.tipo_pago)) {
    payment.descripcion = ''
  }

  if (!paymentCanBill(payment.tipo_pago)) {
    payment.facturacion = false
    payment.facturacionRate = 3
  }
}

function resetPaymentBilling(payment) {
  if (!payment.facturacion) {
    payment.facturacionRate = 3
  }
}

function paymentRowTaxAmount(payment) {
  if (!payment.facturacion || !paymentCanBill(payment.tipo_pago)) {
    return 0
  }

  return Number(payment.monto || 0) * (Number(payment.facturacionRate || 0) / 100)
}

function paymentRowChargedAmount(payment) {
  return Number(payment.monto || 0) + paymentRowTaxAmount(payment)
}

function setPaymentAmountRef(el, index) {
  if (el) {
    paymentAmountRefs.value[index] = el
  }
}

function focusPaymentAmount(index) {
  nextTick(() => {
    const input = paymentAmountRefs.value[index]
    input?.focus?.()
    input?.select?.()
  })
}

function handleAddPaymentSelection(type) {
  addPaymentRow(type)
}

function addPaymentRow(type = 'Efectivo') {
  paymentRows.value.push(createPaymentRow(type, 0))
  newPaymentType.value = null
  focusPaymentAmount(paymentRows.value.length - 1)
}

function removePaymentRow(index) {
  if (paymentRows.value[index]?.fixed) {
    return
  }

  paymentRows.value.splice(index, 1)
  paymentAmountRefs.value.splice(index, 1)
}

async function saveNewPaymentType() {
  const name = newTypeName.value.trim()

  if (!name) {
    notifyError('Escribe el nombre del tipo de pago')
    return
  }

  loadingPaymentType.value = true

  try {
    await api.createPaymentMethod({
      nombre: name,
      requiere_cuenta: newTypeRequiresAccount.value,
      requiere_descripcion: newTypeRequiresDescription.value,
    })
    await loadPaymentOptions()
    newPaymentType.value = name
    newTypeName.value = ''
    newTypeRequiresAccount.value = false
    newTypeRequiresDescription.value = false
    newTypeDialogOpen.value = false
    addPaymentRow(name)
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingPaymentType.value = false
  }
}

async function loadPaymentOptions() {
  const response = await api.listPaymentOptions()
  paymentBanks.value = response.data?.bancos || []
  paymentAccounts.value = response.data?.cuentas || []
  paymentMethods.value = (response.data?.tipos_pago || defaultPaymentMethods).map((method) => ({
    label: method.nombre || method.label,
    value: method.nombre || method.value,
    icon: method.icon || 'payments',
    requiere_cuenta: Number(method.requiere_cuenta || 0) === 1 || Boolean(method.requiere_cuenta),
    requiere_descripcion:
      Number(method.requiere_descripcion || 0) === 1 || Boolean(method.requiere_descripcion),
  }))

  if (!paymentMethods.value.some((method) => method.value === 'Efectivo')) {
    paymentMethods.value.unshift(defaultPaymentMethods[0])
  }
}

async function loadTicketPayments(ticketId) {
  const response = await api.listTicketPayments(ticketId)
  const rows = response.data || []

  paymentRows.value = rows.map((payment) => ({
    uid: `saved-${payment.id}`,
    tipo_pago: payment.tipo_pago,
    id_banco: payment.id_banco ? Number(payment.id_banco) : null,
    id_cuenta: payment.id_cuenta ? Number(payment.id_cuenta) : null,
    descripcion: payment.descripcion || '',
    monto: Number(payment.monto || 0),
    facturacion: false,
    facturacionRate: 3,
    fixed: payment.tipo_pago === 'Efectivo',
  }))

  if (!paymentRows.value.some((payment) => payment.tipo_pago === 'Efectivo')) {
    paymentRows.value.unshift(createPaymentRow('Efectivo', 0, true))
  }
}

function paymentPayload() {
  return paymentRows.value
    .map((payment) => {
      const taxAmount = paymentRowTaxAmount(payment)
      const billingDescription =
        taxAmount > 0
          ? `Facturacion ${payment.facturacionRate}% sobre ${formatMoney(Number(payment.monto || 0))}`
          : ''
      const description = [payment.descripcion, billingDescription].filter(Boolean).join(' | ')

      return {
        tipo_pago: payment.tipo_pago,
        id_banco: payment.id_banco,
        id_cuenta: payment.id_cuenta,
        descripcion: description,
        monto: paymentRowChargedAmount(payment),
      }
    })
    .filter((payment) => payment.monto > 0)
}

async function cobrarVenta() {
  if (!activeTicketId.value) {
    notifyError('Selecciona un ticket')
    return
  }

  if (productosNota.value.length === 0) {
    notifyError('Agrega productos para cobrar')
    return
  }

  paymentDialogOpen.value = true
  loadingPayments.value = true
  paymentAmountRefs.value = []

  try {
    await loadPaymentOptions()
    await loadTicketPayments(activeTicketId.value)
    focusPaymentAmount(0)
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingPayments.value = false
  }
}

async function finishPayment() {
  if (paymentBalance.value > 0) {
    notifyError('El monto recibido no cubre el total')
    return
  }

  const pagos = paymentPayload()

  if (pagos.length === 0) {
    notifyError('Agrega al menos un pago')
    return
  }

  loadingPayments.value = true

  try {
    const processedTicketId = activeTicketId.value
    const notePrintData = {
      ticketName: activeTicket.value?.nombre || 'Ticket',
      date: formatDate(new Date()),
      products: productosNota.value.map((product) => ({ ...product })),
      subtotal: totalImporte.value,
      taxRows: paymentBillingSummaryRows.value,
      taxAmount: paymentTaxAmount.value,
      total: paymentChargeTotal.value,
      totalPieces: totalQuoteQuantity.value,
    }
    const response = await api.saveTicketPayments({
      id_ticket: processedTicketId,
      monto_nota: paymentChargeTotal.value,
      pagos,
    })

    ticketProducts.value = {
      ...ticketProducts.value,
      [processedTicketId]: [],
    }
    tickets.value = tickets.value.map((ticket) =>
      ticket.id === processedTicketId ? { ...ticket, observaciones: null } : ticket,
    )
    activeProductRowId.value = null
    paymentRows.value = [createPaymentRow('Efectivo', 0, true)]
    paymentAmountRefs.value = []
    newPaymentType.value = null
    paymentDialogOpen.value = false

    $q.notify({
      type: 'positive',
      message: response.folio?.folio
        ? `Nota procesada. Folio ${response.folio.folio}`
        : 'Nota procesada',
      position: 'top',
    })
    nextTick(() => {
      printHtml(
        salesNotePrintHtml({
          ...notePrintData,
          folio: response.folio?.folio || '',
          store: storeConfiguration.value,
        }),
      )
    })
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingPayments.value = false
  }
}

function notifyError(message) {
  $q.notify({
    type: 'negative',
    message,
    position: 'top',
  })
}

function handleShortcutKeys(event) {
  if (paymentDialogOpen.value) {
    if (event.key === 'F2') {
      event.preventDefault()
      if (!loadingPayments.value && paymentBalance.value <= 0) {
        finishPayment()
      }
      return
    }

    if (event.key === 'Escape' || event.key === 'Esc') {
      event.preventDefault()
      paymentDialogOpen.value = false
      return
    }

    return
  }

  if (
    quantityDialogOpen.value ||
    priceDialogOpen.value ||
    notesDialogOpen.value ||
    quoteDialogOpen.value
  )
    return

  if (event.key === 'F6') {
    event.preventDefault()
    openCreateDialog()
    return
  }

  if (event.key === 'F1') {
    event.preventDefault()
    reimprimirTicket()
    return
  }

  if (event.key === 'F8' && !createDialogOpen.value && !editDialogOpen.value) {
    event.preventDefault()
    openNotesDialog()
    return
  }

  if (event.key === 'Enter' && createDialogOpen.value && !loadingCreate.value) {
    event.preventDefault()
    createTicket()
    return
  }

  if (event.key === 'Enter' && editDialogOpen.value && !loadingUpdate.value) {
    event.preventDefault()
    updateTicket()
    return
  }

  if (shouldEditProductSearchFromShortcut(event)) {
    event.preventDefault()
    editProductSearchFromShortcut(event.key)
    return
  }

  if (event.key === 'ArrowDown' && shouldNavigateProductRows(event)) {
    event.preventDefault()
    moveActiveProductRow(1)
    return
  }

  if (event.key === 'ArrowUp' && shouldNavigateProductRows(event)) {
    event.preventDefault()
    moveActiveProductRow(-1)
    return
  }

  if (event.key === 'Enter' && shouldNavigateProductRows(event)) {
    event.preventDefault()
    openQuantityDialog()
    return
  }

  if ((event.key === '+' || event.key === 'Add') && shouldNavigateProductRows(event)) {
    event.preventDefault()
    adjustActiveProductQuantity(1)
    return
  }

  if ((event.key === '-' || event.key === 'Subtract') && shouldNavigateProductRows(event)) {
    event.preventDefault()
    adjustActiveProductQuantity(-1)
    return
  }

  if ((event.key === 'Delete' || event.key === 'Del') && shouldNavigateProductRows(event)) {
    event.preventDefault()
    deleteActiveProductRow()
    return
  }

  if (event.key === 'F9' && shouldNavigateProductRows(event)) {
    event.preventDefault()
    cycleActiveProductPrice()
    return
  }

  if (event.key === 'F12') {
    event.preventDefault()
    cobrarVenta()
    return
  }

  if (shouldFocusProductInput(event)) {
    event.preventDefault()
    codigoBusqueda.value += event.key
    handleProductSearchInput(codigoBusqueda.value)
    nextTick(() => inputCodigo.value?.focus())
  }
}

function shouldEditProductSearchFromShortcut(event) {
  if (
    !activeTicketId.value ||
    createDialogOpen.value ||
    editDialogOpen.value ||
    quantityDialogOpen.value ||
    priceDialogOpen.value ||
    notesDialogOpen.value ||
    quoteDialogOpen.value ||
    paymentDialogOpen.value ||
    !codigoBusqueda.value
  ) {
    return false
  }

  if (event.ctrlKey || event.altKey || event.metaKey) return false
  if (!['Backspace', 'Delete', 'Del', 'Escape', 'Esc'].includes(event.key)) return false

  return !isTypingTarget(event.target)
}

function editProductSearchFromShortcut(key) {
  if (key === 'Escape' || key === 'Esc' || key === 'Delete' || key === 'Del') {
    resetProductSearchState()
    return
  }

  codigoBusqueda.value = codigoBusqueda.value.slice(0, -1)
  handleProductSearchInput(codigoBusqueda.value)
  nextTick(() => inputCodigo.value?.focus())
}

function shouldNavigateProductRows(event) {
  if (
    !activeTicketId.value ||
    createDialogOpen.value ||
    editDialogOpen.value ||
    quantityDialogOpen.value ||
    priceDialogOpen.value ||
    notesDialogOpen.value ||
    quoteDialogOpen.value ||
    paymentDialogOpen.value
  ) {
    return false
  }

  const target = event.target

  return !isTypingTarget(target) && productosNota.value.length > 0
}

function shouldFocusProductInput(event) {
  if (
    !activeTicketId.value ||
    createDialogOpen.value ||
    editDialogOpen.value ||
    quantityDialogOpen.value ||
    priceDialogOpen.value ||
    notesDialogOpen.value ||
    quoteDialogOpen.value ||
    paymentDialogOpen.value
  ) {
    return false
  }
  if (event.ctrlKey || event.altKey || event.metaKey) return false
  if (!/^[a-z0-9]$/i.test(event.key)) return false

  return !isTypingTarget(event.target)
}

function isTypingTarget(target) {
  const tagName = target?.tagName?.toLowerCase()

  return (
    tagName === 'input' ||
    tagName === 'textarea' ||
    tagName === 'select' ||
    target?.isContentEditable
  )
}

function persistSelectedTicket() {
  if (activeTicketId.value) {
    localStorage.setItem(selectedTicketStorageKey, String(activeTicketId.value))
    return
  }

  localStorage.removeItem(selectedTicketStorageKey)
}

function formatMoney(val) {
  return `$${Number(val).toFixed(2)}`
}

function formatDate(date) {
  return new Intl.DateTimeFormat('es-MX', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  }).format(date)
}

function escapeHtml(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;')
}

function priceTypeLabel(type) {
  const labels = {
    unidad: 'Unidad',
    mayoreo: 'Mayoreo',
    caja: 'Caja',
    oferta: 'Oferta G',
    oferta_general: 'Oferta G',
    oferta_especial: 'Oferta E',
    costo: 'Costo',
  }

  return labels[type] || type || '-'
}

function priceTypeClass(type) {
  return `price-type-badge--${type || 'default'}`
}
</script>

<style scoped>
.ventas-page {
  height: 100vh;
  overflow: hidden;
  background: #f3f4f6;
}

.tickets-header {
  padding: 12px 16px 14px;
  background: #ffffff;
  border-bottom: 1px solid #d9d9d9;
  box-shadow: 0 2px 14px rgba(0, 0, 0, 0.06);
}

.tickets-strip {
  display: flex;
  max-height: 96px;
  min-height: 40px;
  align-items: center;
  align-content: flex-start;
  gap: 2px 5px;
  flex-wrap: wrap;
  overflow-x: hidden;
  overflow-y: auto;
  padding-right: 4px;
}

.create-ticket-btn {
  min-height: 36px;
  padding: 0 18px;
  border-radius: 2px;
  font-weight: 900;
}

.ticket-chip {
  min-height: 36px;
  border: 1px solid #d7d7d7;
  background: #ffffff;
  color: #333333;
  cursor: grab;
  font-weight: 800;
}

.ticket-chip:active {
  cursor: grabbing;
}

.ticket-chip--active {
  border-color: #1976d2;
  background: #c9e3ff;
  color: #1976d2;
  box-shadow: inset 0 -3px 0 #1976d2;
}

.ticket-chip--dragging {
  opacity: 0.55;
}

.ticket-chip--drop-target {
  border-color: #0d47a1;
  background: #e3f2fd;
  box-shadow:
    inset 0 0 0 2px #1976d2,
    0 4px 12px rgba(25, 118, 210, 0.18);
}

.ticket-chip__name {
  max-width: 170px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.tickets-empty {
  color: #777777;
  font-size: 13px;
  font-weight: 600;
}

.ingreso-bar {
  min-height: 52px;
  background: #ededed;
  border-bottom: 1px solid #d9d9d9;
}

.product-search-wrapper {
  position: relative;
  min-width: 460px;
}

.product-search {
  width: 100%;
}

.product-suggestions-menu {
  position: absolute;
  z-index: 20;
  top: calc(100% + 2px);
  right: 0;
  left: 0;
  max-height: 390px;
  overflow-y: auto;
  border: 1px solid #b8b8b8;
  border-radius: 0;
  background: #ffffff;
  box-shadow: 0 5px 14px rgba(0, 0, 0, 0.18);
}

.product-suggestion-item {
  display: block;
  width: 100%;
  min-height: 28px;
  padding: 4px 8px;
  border: 0;
  background: #ffffff;
  color: #111111;
  font-size: 14px;
  line-height: 1.25;
  text-align: left;
  cursor: pointer;
}

.product-suggestion-item:hover,
.product-suggestion-item--active {
  background: #1976d2;
  color: #ffffff;
}

.product-suggestion-code {
  font-weight: 700;
}

.product-no-options {
  padding: 8px;
  color: #777777;
  font-size: 13px;
}

.tabla-productos {
  overflow: hidden;
  background: #ffffff;
}

.tabla-productos :deep(.q-table) {
  width: 100%;
  table-layout: fixed;
}

.tabla-productos :deep(th),
.tabla-productos :deep(td) {
  overflow: hidden;
  white-space: nowrap;
}

.tabla-productos :deep(.product-name-cell) {
  min-width: 240px;
  max-width: 1px;
  overflow: hidden;
  text-overflow: ellipsis;
}

.tabla-productos :deep(.product-number-cell),
.tabla-productos :deep(.product-money-cell) {
  font-variant-numeric: tabular-nums;
}

.tabla-productos :deep(.product-money-cell) {
  padding-right: 16px;
}

.product-row {
  cursor: pointer;
}

.product-row--active {
  background: #c9e3ff !important;
  outline: 2px solid #1976d2;
  outline-offset: -2px;
}

.product-row--active :deep(td) {
  color: #0d47a1;
  font-weight: 700;
}

.price-cell-button {
  display: inline-block;
  min-width: 96px;
  border: 0;
  background: transparent;
  color: inherit;
  font: inherit;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  cursor: pointer;
  text-align: right;
}

.price-cell-button:hover {
  color: #1976d2;
  text-decoration: underline;
}

.price-type-badge {
  display: inline-flex;
  min-width: 80px;
  min-height: 28px;
  align-items: center;
  justify-content: center;
  border-radius: 2px;
  color: #ffffff;
  font-size: 12px;
  font-weight: 800;
  line-height: 1;
}

.price-type-badge--unidad {
  background: #1eb7c6;
}

.price-type-badge--mayoreo {
  background: #3faa4f;
}

.price-type-badge--caja {
  background: #f2b400;
}

.price-type-badge--oferta,
.price-type-badge--oferta_general {
  background: #673ab7;
}

.price-type-badge--oferta_especial {
  background: #e91e63;
}

.price-type-badge--costo {
  background: #d91600;
}

.price-type-badge--default {
  background: #757575;
}

.full-height-table {
  height: 100%;
}

.full-height-table :deep(.q-table__container) {
  height: 100%;
}

.ventas-footer {
  min-height: 68px;
  background: #ffffff;
  border-top: 2px solid #d9d9d9;
}

.clock-display {
  font-family: monospace;
  letter-spacing: 1px;
}

.footer-note {
  display: flex;
  width: min(520px, 36vw);
  min-height: 46px;
  align-items: center;
  gap: 10px;
  margin-right: 18px;
  padding: 6px 14px;
  border: 1px solid #b7d7fb;
  border-radius: 6px;
  background: #eaf4ff;
  color: #0d47a1;
  cursor: pointer;
  text-align: left;
  box-shadow: inset 4px 0 0 #1976d2;
}

.footer-note:disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.footer-note--empty {
  border-color: #d7d7d7;
  background: #f3f4f6;
  color: #777777;
  box-shadow: inset 4px 0 0 #bdbdbd;
}

.footer-note__content {
  min-width: 0;
}

.footer-note__content span {
  display: block;
  font-size: 11px;
  font-weight: 900;
  letter-spacing: 0.04em;
  line-height: 1;
  text-transform: uppercase;
}

.footer-note__content strong {
  display: block;
  margin-top: 4px;
  overflow: hidden;
  font-size: 14px;
  font-weight: 800;
  line-height: 1.15;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.total-display {
  font-weight: 800;
}

.footer-total {
  min-width: 310px;
  text-align: right;
}

.footer-total__actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 2px;
}

.footer-total__actions button {
  padding: 0;
  border: 0;
  background: transparent;
  color: #5f6368;
  cursor: pointer;
  font-size: 12px;
  font-weight: 800;
  line-height: 1.2;
}

.footer-total__actions button:hover:not(:disabled) {
  color: #1976d2;
  text-decoration: underline;
}

.footer-total__actions button:disabled {
  cursor: not-allowed;
  opacity: 0.45;
}

.create-ticket-card,
.ticket-dialog-card,
.quantity-dialog-card,
.price-dialog-card {
  width: min(460px, calc(100vw - 32px));
  border-radius: 8px;
}

.price-dialog-card {
  width: min(520px, calc(100vw - 32px));
  overflow: hidden;
  border: 1px solid rgba(25, 118, 210, 0.18);
  box-shadow: 0 22px 60px rgba(8, 31, 45, 0.35);
}

.price-dialog-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  background: linear-gradient(135deg, #0d47a1 0%, #1976d2 100%);
  color: #ffffff;
  padding: 20px 24px;
}

.price-dialog-eyebrow {
  color: rgba(255, 255, 255, 0.78);
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.price-dialog-title {
  font-size: 28px;
  font-weight: 900;
  line-height: 1.1;
}

.price-dialog-product {
  max-width: 390px;
  margin-top: 6px;
  overflow: hidden;
  color: rgba(255, 255, 255, 0.86);
  font-size: 13px;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.price-dialog-body {
  padding: 18px 24px 12px;
  background: #f6f8fb;
}

.price-reference-box {
  overflow: hidden;
  border: 1px solid #cfe1f6;
  border-radius: 6px;
  background: #ffffff;
  color: #243447;
  box-shadow: 0 8px 22px rgba(13, 71, 161, 0.08);
}

.price-reference-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  min-height: 38px;
  padding: 0 14px;
  border-bottom: 1px solid #e4edf8;
  font-size: 15px;
  font-weight: 700;
}

.price-reference-row:nth-child(odd) {
  background: #eef7ff;
}

.price-reference-row:last-child {
  border-bottom: 0;
}

.price-reference-row strong {
  color: #0d47a1;
  font-weight: 900;
}

.price-input :deep(.q-field__control) {
  height: 56px;
  border-radius: 6px;
  background: #ffffff;
  font-weight: 900;
}

.price-input :deep(.q-field__prefix) {
  color: #1976d2;
  font-size: 20px;
  font-weight: 900;
}

.price-input :deep(input[type='number']) {
  appearance: textfield;
}

.price-input :deep(input[type='number']::-webkit-outer-spin-button),
.price-input :deep(input[type='number']::-webkit-inner-spin-button) {
  margin: 0;
  appearance: none;
}

.price-input-control {
  color: #0d47a1;
  font-size: 24px;
  font-weight: 900;
  text-align: center;
}

.price-dialog-actions {
  padding: 0 24px 22px;
  background: #f6f8fb;
}

.notes-dialog-card {
  width: 100%;
  overflow: hidden;
  border: 1px solid rgba(25, 118, 210, 0.18);
  border-radius: 8px;
  box-shadow: 0 22px 60px rgba(8, 31, 45, 0.35);
}

.notes-dialog-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  background: linear-gradient(135deg, #0d47a1 0%, #1976d2 100%);
  color: #ffffff;
  padding: 20px 24px;
}

.notes-dialog-eyebrow {
  color: rgba(255, 255, 255, 0.78);
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.notes-dialog-title {
  font-size: 28px;
  font-weight: 900;
  line-height: 1.1;
}

.notes-dialog-ticket {
  max-width: 420px;
  margin-top: 6px;
  overflow: hidden;
  color: rgba(255, 255, 255, 0.86);
  font-size: 13px;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.notes-dialog-body {
  padding: 18px 24px 12px;
  background: #f6f8fb;
}

.notes-input-control {
  min-height: 150px;
  color: #243447;
  font-size: 16px;
  font-weight: 600;
  line-height: 1.45;
}

.notes-dialog-actions {
  padding: 0 24px 22px;
  background: #f6f8fb;
}

.payment-dialog :deep(.q-dialog__inner > div) {
  max-width: none;
}

.payment-dialog-card {
  width: min(900px, calc(100vw - 48px));
  max-width: none;
  overflow: hidden;
  border-radius: 8px;
  background: #ffffff;
}

.payment-dialog-toolbar {
  display: flex;
  min-height: 98px;
  align-items: center;
  gap: 16px;
  padding: 26px 28px 18px;
  background: #ffffff;
  color: #3aa64a;
}

.payment-dialog-title {
  font-size: 31px;
  font-weight: 500;
  line-height: 1.05;
}

.payment-dialog-ticket {
  margin-top: 4px;
  color: #6b7280;
  font-size: 14px;
  font-weight: 700;
}

.payment-dialog-tax {
  margin-top: 6px;
  color: #0d47a1;
  font-size: 13px;
  font-weight: 800;
}

.payment-dialog-total {
  color: #43a047;
  font-size: 52px;
  font-weight: 500;
  line-height: 1;
}

.payment-dialog-body {
  padding: 0 28px 28px;
}

.payment-panel {
  overflow: hidden;
  background: #ffffff;
}

.payment-panel {
  padding: 0;
}

.payment-panel-title {
  color: #0d47a1;
  font-size: 18px;
  font-weight: 900;
}

.payment-summary-list {
  min-height: 0;
  margin-top: 14px;
  overflow: auto;
}

.payment-summary-row {
  display: grid;
  gap: 2px 12px;
  padding: 9px 0;
  border-bottom: 1px solid #edf1f5;
  grid-template-columns: 1fr auto;
}

.payment-summary-row span,
.payment-summary-row strong {
  font-size: 14px;
  font-weight: 900;
}

.payment-summary-row small {
  overflow: hidden;
  color: #5f6368;
  font-size: 12px;
  font-weight: 700;
  grid-column: 1 / -1;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.payment-summary-note {
  margin-top: 14px;
  padding: 10px;
  border-left: 4px solid #1976d2;
  background: #eef7ff;
  color: #243447;
  font-size: 12px;
  font-weight: 700;
}

.payment-change-card span,
.payment-status-card span {
  display: block;
  font-size: 12px;
  font-weight: 900;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.payment-rows {
  display: flex;
  max-height: 420px;
  flex-direction: column;
  overflow: auto;
}

.payment-row {
  display: grid;
  align-items: start;
  gap: 8px 10px;
  min-height: 70px;
  padding: 8px 10px;
  background: #cfeaff;
  grid-template-columns: minmax(260px, 1fr) minmax(150px, 190px) minmax(150px, 190px) 180px 38px;
}

.payment-row:nth-child(even) {
  background: #f1f1f1;
}

.payment-row-method {
  display: grid;
  align-items: center;
  gap: 16px;
  grid-row: 1;
  grid-template-columns: 58px 1fr;
  color: #404040;
  font-size: 22px;
  font-weight: 900;
}

.payment-row-method .q-icon {
  display: grid;
  width: 58px;
  height: 58px;
  place-items: center;
  border-radius: 50%;
  background: #ffd95b;
  color: #0068a8;
}

.payment-row-method :deep(.q-field__control) {
  min-height: 42px;
}

.payment-row-select :deep(.q-field__control),
.payment-row-description :deep(.q-field__control),
.payment-row-amount :deep(.q-field__control) {
  min-height: 38px;
  border-radius: 4px;
  background: #ffffff;
}

.payment-row-description {
  grid-column: 2 / 4;
  grid-row: 1;
}

.payment-row-select {
  grid-row: 1;
}

.payment-row-amount {
  min-width: 0;
  grid-column: 4;
  grid-row: 1;
}

.payment-row-billing {
  display: flex;
  align-items: center;
  gap: 12px;
  grid-column: 2 / 5;
  grid-row: 2;
  min-width: 0;
  min-height: 32px;
  margin-top: -2px;
}

.payment-row-billing :deep(.q-checkbox__inner) {
  width: 26px;
  min-width: 26px;
  height: 26px;
}

.payment-row-billing :deep(.q-checkbox__label) {
  padding-left: 4px;
  color: #111111;
  font-size: 14px;
  font-weight: 700;
}

.payment-row-billing-toggle {
  width: 228px;
  flex: 0 0 228px;
  overflow: hidden;
  border-radius: 3px;
}

.payment-row-billing-toggle :deep(.q-btn) {
  flex: 1 1 0;
  min-width: 0;
  min-height: 32px;
  padding-right: 6px;
  padding-left: 6px;
  font-size: 13px;
  font-weight: 900;
}

.payment-row-billing-total {
  color: #0d47a1;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 900;
  white-space: nowrap;
  line-height: 32px;
}

.payment-row > .q-btn {
  grid-column: 5;
  grid-row: 1;
  align-self: center;
}

.payment-row-amount-input {
  color: #5a5a5a;
  font-size: 20px;
  font-weight: 700;
  text-align: right;
}

.payment-add-box {
  display: grid;
  align-items: center;
  gap: 8px;
  padding: 12px 0 24px;
  grid-template-columns: minmax(320px, 1fr) auto auto;
}

.payment-add-box :deep(.q-field__control) {
  min-height: 40px;
  border-radius: 4px;
}

.payment-tax-box {
  display: grid;
  gap: 10px;
  padding: 0 0 18px;
}

.payment-tax-options {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  color: #263238;
  font-size: 15px;
  font-weight: 800;
}

.payment-tax-title {
  color: #0d47a1;
  font-size: 13px;
  font-weight: 900;
  text-transform: uppercase;
}

.payment-tax-options button {
  min-width: 58px;
}

.payment-tax-summary {
  display: grid;
  gap: 8px;
  padding: 12px 14px;
  border: 1px solid #b7d7f2;
  border-radius: 6px;
  background: #eef7ff;
}

.payment-tax-summary div {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  color: #0d47a1;
  font-size: 15px;
  font-weight: 800;
}

.payment-tax-summary div:last-child {
  padding-top: 8px;
  border-top: 1px solid #c5dff4;
  color: #1b5e20;
  font-size: 18px;
}

.payment-status-grid {
  display: grid;
  gap: 12px;
  margin-top: 4px;
  padding: 0 18px;
  grid-template-columns: minmax(180px, auto);
  justify-content: end;
}

.payment-status-card,
.payment-change-card {
  padding: 4px 0 10px;
  background: transparent;
  color: #ff4a1c;
  text-align: right;
}

.payment-status-card {
  color: #1976d2;
  text-align: left;
}

.payment-status-card strong,
.payment-change-card strong {
  display: block;
  margin-top: 4px;
  font-size: 36px;
  font-weight: 500;
  line-height: 1;
}

.payment-change-amount {
  cursor: help;
  font-variant-numeric: tabular-nums;
}

.payment-balance-tooltip {
  font-size: 13px;
  font-weight: 800;
}

.payment-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 18px;
}

.payment-select-menu {
  font-size: 16px;
}

.new-type-card {
  width: min(420px, calc(100vw - 32px));
  border-radius: 8px;
}

.new-type-title {
  color: #0d47a1;
  font-size: 22px;
  font-weight: 900;
}

.new-type-body {
  display: grid;
  gap: 10px;
}

.quote-dialog-card {
  display: flex;
  height: 100vh;
  flex-direction: column;
  background: #263238;
}

.quote-dialog-toolbar {
  display: flex;
  min-height: 64px;
  align-items: center;
  gap: 10px;
  background: #0d47a1;
  color: #ffffff;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.28);
}

.quote-dialog-eyebrow {
  color: rgba(255, 255, 255, 0.72);
  font-size: 11px;
  font-weight: 900;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.quote-dialog-title {
  font-size: 20px;
  font-weight: 900;
  line-height: 1.1;
}

.quote-preview-wrap {
  flex: 1;
  overflow: auto;
  padding: 28px;
  background: #2f2f2f;
}

.quote-sheet {
  width: min(920px, 100%);
  min-height: 1120px;
  margin: 0 auto;
  padding: 48px 54px;
  background: #ffffff;
  color: #000000;
  box-shadow: 0 18px 44px rgba(0, 0, 0, 0.35);
}

.quote-header {
  display: flex;
  align-items: center;
  gap: 12px;
}

.quote-logo {
  width: 66px;
  height: 66px;
  object-fit: contain;
}

.quote-brand {
  color: #ff0000;
  font-size: 18px;
  font-weight: 900;
  line-height: 0.9;
  text-transform: uppercase;
}

.quote-brand strong {
  font-size: 27px;
}

.quote-meta {
  display: grid;
  align-items: end;
  margin-top: 20px;
  font-size: 12px;
  font-weight: 700;
  grid-template-columns: 1fr 1fr;
  line-height: 1.25;
}

.quote-meta h2 {
  margin: 0;
  font-size: 16px;
  font-weight: 900;
  text-align: center;
}

.quote-table {
  width: 100%;
  margin-top: 34px;
  border-collapse: collapse;
  font-size: 12px;
}

.quote-table th {
  padding: 7px 6px;
  background: #7fb0bc;
  font-weight: 900;
  text-align: center;
}

.quote-table td {
  padding: 7px 6px;
  font-weight: 800;
  text-align: center;
}

.quote-table td:nth-child(3) {
  text-align: left;
}

.quote-table tbody tr:nth-child(even) {
  background: #d5edf2;
}

.quote-notes {
  margin-top: 18px;
  padding: 10px 12px;
  border-left: 4px solid #1976d2;
  background: #eef7ff;
  font-size: 12px;
  font-weight: 700;
}

.quote-totals {
  display: flex;
  justify-content: space-between;
  margin-top: 28px;
  padding: 0 14px;
  font-size: 16px;
}
</style>
