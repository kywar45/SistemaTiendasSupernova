<template>
  <q-page class="expenses-page">
    <section class="expenses-main">
      <header class="expenses-header">
        <div>
          <div class="eyebrow">Gastos de tienda</div>
          <h1>Gastos del dia</h1>
        </div>
        <div class="expenses-total">
          <span>Total gastos</span>
          <strong>{{ formatMoney(dayTotal) }}</strong>
        </div>
      </header>

      <div class="expense-form">
        <q-input
          v-model="selectedDate"
          type="date"
          outlined
          dense
          label="Fecha"
          @update:model-value="loadExpenses"
        />
        <q-select v-model="form.tipo" :options="expenseTypes" outlined dense label="Tipo de gasto" />
        <q-input v-model="form.descripcion" outlined dense label="Descripcion" placeholder="Opcional" />
        <q-input
          v-model.number="form.monto"
          type="number"
          outlined
          dense
          label="Monto"
          min="0"
          step="0.01"
          @keyup.enter="saveExpense"
        />
        <q-btn
          unelevated
          color="blue-8"
          icon="add"
          label="Registrar gasto"
          :loading="saving"
          @click="saveExpense"
        />
      </div>

      <div class="expense-type-grid">
        <div v-for="type in expenseTypes" :key="type" class="expense-type-card">
          <span>{{ type }}</span>
          <strong>{{ formatMoney(summaryByType[type] || 0) }}</strong>
        </div>
      </div>

      <div class="expense-table-card">
        <div class="expense-table-header">
          <div>
            <span>Movimientos</span>
            <strong>{{ expenses.length }} gastos registrados</strong>
          </div>
          <q-btn dense flat color="blue-8" icon="refresh" label="Actualizar" @click="loadExpenses" />
        </div>

        <div class="expense-table-wrap">
          <table class="expense-table">
            <thead>
              <tr>
                <th>Hora</th>
                <th>Tipo</th>
                <th>Descripcion</th>
                <th>Monto</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="expense in expenses" :key="expense.id">
                <td>{{ formatTime(expense.created) }}</td>
                <td>
                  <span class="type-pill" :class="typeClass(expense.tipo)">{{ expense.tipo }}</span>
                </td>
                <td>{{ expense.descripcion || 'Sin descripcion' }}</td>
                <td class="text-right strong-cell">{{ formatMoney(expense.monto) }}</td>
                <td class="text-center">
                  <q-btn
                    dense
                    flat
                    round
                    color="red-8"
                    icon="delete"
                    :loading="deletingId === expense.id"
                    @click="removeExpense(expense)"
                  />
                </td>
              </tr>
            </tbody>
          </table>

          <div v-if="!loading && expenses.length === 0" class="empty-state">
            No hay gastos registrados para este dia.
          </div>
        </div>
      </div>

      <q-inner-loading :showing="loading">
        <q-spinner color="blue-8" size="42px" />
      </q-inner-loading>
    </section>
  </q-page>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import api from 'src/services/api'

const $q = useQuasar()
const today = mexicoDateInput()

const defaultTypes = ['Alimentos', 'Nomina', 'Repuestos', 'CFE', 'Telmex', 'Renta', 'Otros']
const selectedDate = ref(today)
const expenseTypes = ref(defaultTypes)
const expenses = ref([])
const summaryByType = ref({})
const dayTotal = ref(0)
const loading = ref(false)
const saving = ref(false)
const deletingId = ref(null)
const form = reactive({
  tipo: 'Alimentos',
  descripcion: '',
  monto: null,
})

onMounted(loadExpenses)

async function loadExpenses() {
  loading.value = true

  try {
    const response = await api.listExpenses({ fecha: selectedDate.value })
    expenseTypes.value = response.tipos || defaultTypes
    expenses.value = response.data || []
    summaryByType.value = response.resumen?.por_tipo || {}
    dayTotal.value = Number(response.resumen?.total || 0)
  } catch (error) {
    notifyError(error.message)
  } finally {
    loading.value = false
  }
}

async function saveExpense() {
  if (saving.value) return

  if (!form.tipo) {
    notifyError('Selecciona el tipo de gasto')
    return
  }

  if (Number(form.monto || 0) <= 0) {
    notifyError('Ingresa un monto mayor a cero')
    return
  }

  saving.value = true

  try {
    await api.createExpense({
      fecha: selectedDate.value,
      tipo: form.tipo,
      descripcion: form.descripcion,
      monto: Number(form.monto),
    })

    form.descripcion = ''
    form.monto = null
    await loadExpenses()

    $q.notify({
      type: 'positive',
      message: 'Gasto registrado',
    })
  } catch (error) {
    notifyError(error.message)
  } finally {
    saving.value = false
  }
}

async function removeExpense(expense) {
  deletingId.value = expense.id

  try {
    await api.deleteExpense(expense.id)
    await loadExpenses()
  } catch (error) {
    notifyError(error.message)
  } finally {
    deletingId.value = null
  }
}

function typeClass(type) {
  return `type-pill--${String(type || '').toLowerCase().replace(/\s+/g, '-')}`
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

function formatTime(value) {
  const date = parseDate(value)

  if (!date) return ''

  return new Intl.DateTimeFormat('es-MX', {
    timeZone: 'America/Mexico_City',
    hour: 'numeric',
    minute: '2-digit',
  }).format(date)
}

function notifyError(message) {
  $q.notify({
    type: 'negative',
    message: message || 'No se pudo procesar el gasto',
  })
}
</script>

<style scoped>
.expenses-page {
  height: calc(100vh - 1px);
  min-height: 0;
  padding: 12px;
  background: #f3f6f9;
  color: #20324a;
  overflow: hidden;
}

.expenses-main {
  position: relative;
  height: 100%;
  min-height: 0;
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 18px;
  border: 1px solid #dde5ec;
  border-radius: 8px;
  background: #fff;
  box-shadow: 0 4px 14px rgba(21, 38, 64, 0.08);
}

.expenses-header,
.expense-table-header {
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

h1 {
  margin: 0;
  color: #172235;
  font-size: 30px;
  font-weight: 900;
}

.expenses-total {
  text-align: right;
}

.expenses-total span,
.expense-table-header span,
.expense-type-card span {
  display: block;
  color: #6d7c8f;
  font-size: 12px;
  font-weight: 900;
  text-transform: uppercase;
}

.expenses-total strong {
  color: #1b75d0;
  font-size: 34px;
  font-weight: 900;
}

.expense-form {
  display: grid;
  grid-template-columns: 150px 170px minmax(220px, 1fr) 140px 180px;
  gap: 10px;
  align-items: start;
  padding: 12px;
  border-radius: 8px;
  background: #f8fbfe;
  border: 1px solid #dce6ee;
}

.expense-type-grid {
  display: grid;
  grid-template-columns: repeat(7, minmax(100px, 1fr));
  gap: 8px;
}

.expense-type-card {
  min-height: 66px;
  padding: 10px;
  border: 1px solid #dce6ee;
  border-radius: 8px;
  background: #fff;
}

.expense-type-card strong {
  display: block;
  margin-top: 5px;
  color: #172235;
  font-size: 18px;
  font-weight: 900;
}

.expense-table-card {
  min-height: 0;
  display: flex;
  flex: 1;
  flex-direction: column;
  border: 1px solid #dce6ee;
  border-radius: 8px;
  overflow: hidden;
}

.expense-table-header {
  flex: 0 0 auto;
  padding: 10px 14px;
  background: #f8fbfe;
  border-bottom: 1px solid #dce6ee;
}

.expense-table-header strong {
  display: block;
  color: #172235;
  font-size: 17px;
  font-weight: 900;
}

.expense-table-wrap {
  min-height: 0;
  flex: 1;
  overflow: auto;
}

.expense-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.expense-table th,
.expense-table td {
  padding: 11px 10px;
  border-bottom: 1px solid #e1e8ef;
}

.expense-table th {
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

.expense-table tbody tr:hover {
  background: #f4f9ff;
}

.type-pill {
  display: inline-flex;
  align-items: center;
  min-height: 22px;
  padding: 3px 10px;
  border-radius: 999px;
  background: #1976d2;
  color: #fff;
  font-size: 11px;
  font-weight: 900;
}

.type-pill--alimentos {
  background: #008b58;
}

.type-pill--nomina {
  background: #6a1b9a;
}

.type-pill--repuestos {
  background: #c17c00;
}

.type-pill--cfe {
  background: #f9a825;
  color: #1d1d1d;
}

.type-pill--telmex {
  background: #0277bd;
}

.type-pill--renta {
  background: #455a64;
}

.type-pill--otros {
  background: #b71c1c;
}

.strong-cell {
  color: #0d47a1;
  font-weight: 900;
}

.text-right {
  text-align: right;
}

.text-center {
  text-align: center;
}

.empty-state {
  padding: 44px 12px;
  color: #7b899b;
  font-weight: 900;
  text-align: center;
}

@media (max-width: 1180px) {
  .expenses-page {
    height: auto;
    min-height: 100vh;
    overflow: auto;
  }

  .expense-form,
  .expense-type-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 720px) {
  .expenses-header,
  .expense-table-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .expense-form,
  .expense-type-grid {
    grid-template-columns: 1fr;
  }
}
</style>
