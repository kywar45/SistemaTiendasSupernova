<template>
  <main class="login-page">
    <section class="login-shell">
      <div class="brand-panel">
        <img src="img/logo_super.png" alt="Importadora Supernova" class="brand-logo" />
        <div>
          <p class="brand-kicker">Sistema de ventas</p>
          <h1>Importadora Supernova</h1>
          <p class="brand-copy">Acceso interno para caja, ventas, gastos y control operativo.</p>
        </div>
      </div>

      <div v-if="checkingConfig" class="login-form setup-loading">
        <q-spinner color="blue-8" size="42px" />
        <strong>Revisando configuracion...</strong>
      </div>

      <q-form v-else-if="needsStoreConfig" class="login-form setup-form" @submit="submitStoreConfig">
        <div class="form-header">
          <q-icon name="storefront" />
          <div>
            <h2>Configurar tienda</h2>
            <p>Crea la cuenta inicial para esta tienda.</p>
          </div>
        </div>

        <q-select
          v-model="selectedStore"
          :options="storeOptions"
          label="Selecciona una tienda"
          option-label="nombre_tienda"
          outlined
          dense
          :loading="loadingStores"
          :rules="[(value) => !!value || 'Selecciona una tienda']"
          @update:model-value="applySelectedStore"
        >
          <template #option="scope">
            <q-item v-bind="scope.itemProps">
              <q-item-section>
                <q-item-label>{{ scope.opt.nombre_tienda }}</q-item-label>
                <q-item-label caption>{{ scope.opt.identificador }}</q-item-label>
              </q-item-section>
            </q-item>
          </template>
          <template #selected-item="scope">
            {{ scope.opt.nombre_tienda }}
          </template>
        </q-select>

        <div class="setup-grid">
          <q-input
            v-model.trim="storeForm.code_tienda"
            outlined
            dense
            label="Codigo de tienda"
            :rules="[(value) => !!value || 'Escribe el codigo']"
          />
          <q-input v-model.trim="storeForm.identificador" outlined dense label="Identificador" />
          <q-input
            v-model.trim="storeForm.nombre_tienda"
            outlined
            dense
            label="Nombre de tienda"
            :rules="[(value) => !!value || 'Escribe el nombre']"
          />
          <q-input v-model.trim="storeForm.rfc_tienda" outlined dense label="RFC" />
          <q-input
            v-model.trim="storeForm.direccion_tienda"
            outlined
            dense
            label="Direccion"
            class="setup-grid-wide"
          />
          <q-input v-model.trim="storeForm.contact_tienda" outlined dense label="Contacto" />
          <q-input v-model.trim="storeForm.phone_tienda" outlined dense label="Telefono" />
          <q-input v-model.trim="storeForm.responsable" outlined dense label="Responsable" />
          <q-input
            v-model.trim="storeForm.usuario"
            outlined
            dense
            label="Usuario"
            autocomplete="username"
            :rules="[(value) => !!value || 'Escribe el usuario']"
          />
          <q-input
            v-model="storeForm.password"
            outlined
            dense
            label="Contrasena"
            :type="showSetupPassword ? 'text' : 'password'"
            autocomplete="new-password"
            :rules="[(value) => !!value || 'Escribe la contrasena']"
          >
            <template #append>
              <q-btn
                flat
                round
                dense
                :icon="showSetupPassword ? 'visibility_off' : 'visibility'"
                @click="showSetupPassword = !showSetupPassword"
              />
            </template>
          </q-input>
        </div>

        <q-btn
          unelevated
          color="blue-8"
          type="submit"
          icon-right="save"
          label="Guardar configuracion"
          class="login-btn"
          :loading="savingConfig"
        />
      </q-form>

      <q-form v-else class="login-form" @submit="submitLogin">
        <div class="form-header">
          <q-icon name="lock" />
          <div>
            <h2>Iniciar sesion</h2>
            <p>Ingresa tus datos para continuar.</p>
          </div>
        </div>

        <q-input
          v-model.trim="username"
          outlined
          dense
          label="Usuario"
          autocomplete="username"
          :rules="[(value) => !!value || 'Escribe tu usuario']"
        >
          <template #prepend>
            <q-icon name="person" />
          </template>
        </q-input>

        <q-input
          v-model="password"
          outlined
          dense
          label="Contrasena"
          :type="showPassword ? 'text' : 'password'"
          autocomplete="current-password"
          :rules="[(value) => !!value || 'Escribe tu contrasena']"
        >
          <template #prepend>
            <q-icon name="key" />
          </template>
          <template #append>
            <q-btn
              flat
              round
              dense
              :icon="showPassword ? 'visibility_off' : 'visibility'"
              @click="showPassword = !showPassword"
            >
              <q-tooltip>{{ showPassword ? 'Ocultar contrasena' : 'Mostrar contrasena' }}</q-tooltip>
            </q-btn>
          </template>
        </q-input>

        <q-btn
          unelevated
          color="blue-8"
          type="submit"
          icon-right="login"
          label="Entrar"
          class="login-btn"
          :loading="loading"
        />
      </q-form>
    </section>
  </main>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import { useRouter } from 'vue-router'
import { login } from 'src/services/auth'
import { api } from 'src/services/api'

const router = useRouter()
const $q = useQuasar()
const username = ref('')
const password = ref('')
const showPassword = ref(false)
const showSetupPassword = ref(false)
const loading = ref(false)
const checkingConfig = ref(true)
const needsStoreConfig = ref(false)
const savingConfig = ref(false)
const loadingStores = ref(false)
const selectedStore = ref(null)
const storeOptions = ref([])
const storeForm = reactive({
  code_tienda: '',
  identificador: '',
  nombre_tienda: '',
  direccion_tienda: '',
  contact_tienda: '',
  phone_tienda: '',
  rfc_tienda: '',
  responsable: '',
  usuario: '',
  password: '',
})

onMounted(loadStoreConfiguration)

async function loadStoreConfiguration() {
  checkingConfig.value = true

  try {
    const response = await api.getStoreConfiguration()
    needsStoreConfig.value = !response.configured

    if (needsStoreConfig.value) {
      await loadStoreOptions()
    }
  } catch (error) {
    needsStoreConfig.value = true
    notifyError(error.message)
  } finally {
    checkingConfig.value = false
  }
}

async function loadStoreOptions() {
  loadingStores.value = true

  try {
    const response = await api.listStoreConfigurationOptions()
    storeOptions.value = (response.data || []).filter((store) => store.estatus === 1)
  } catch (error) {
    notifyError(error.message)
  } finally {
    loadingStores.value = false
  }
}

function applySelectedStore(store) {
  if (!store) return

  storeForm.code_tienda = store.code_tienda || store.identificador || ''
  storeForm.identificador = store.identificador || ''
  storeForm.nombre_tienda = store.nombre_tienda || ''
  storeForm.direccion_tienda = store.direccion_tienda || ''
  storeForm.contact_tienda = store.contact_tienda || ''
  storeForm.phone_tienda = store.phone_tienda || ''
  storeForm.rfc_tienda = store.rfc_tienda || ''
  storeForm.responsable = store.contact_tienda || ''
}

async function submitStoreConfig() {
  if (!selectedStore.value) {
    notifyError('Selecciona una tienda')
    return
  }

  savingConfig.value = true

  try {
    await api.createStoreConfiguration({ ...storeForm })
    $q.notify({
      type: 'positive',
      message: 'Tienda configurada',
      position: 'top',
    })
    needsStoreConfig.value = false
    username.value = storeForm.usuario
    password.value = ''
    storeForm.password = ''
  } catch (error) {
    notifyError(error.message)
  } finally {
    savingConfig.value = false
  }
}

async function submitLogin() {
  loading.value = true

  window.setTimeout(() => {
    login()
    loading.value = false
    router.push('/caja')
  }, 250)
}

function notifyError(message) {
  $q.notify({
    type: 'negative',
    message,
    position: 'top',
  })
}
</script>

<style scoped>
.login-page {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 100vh;
  padding: 28px;
  background:
    radial-gradient(circle at 12% 18%, rgba(76, 151, 255, 0.2), transparent 28%),
    linear-gradient(135deg, #071118 0%, #0d1c25 52%, #111111 100%);
}

.login-shell {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(390px, 520px);
  width: min(1120px, 100%);
  min-height: 560px;
  overflow: hidden;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.96);
  box-shadow: 0 28px 80px rgba(0, 0, 0, 0.34);
}

.brand-panel {
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
  gap: 28px;
  padding: 48px;
  background:
    linear-gradient(180deg, rgba(12, 25, 33, 0.2), rgba(12, 25, 33, 0.95)),
    url('/img/Mundo.png') center 18% / 245px no-repeat,
    #0c1921;
  color: #ffffff;
}

.brand-logo {
  width: 148px;
  height: 148px;
  object-fit: contain;
  filter: drop-shadow(0 14px 24px rgba(0, 0, 0, 0.35));
}

.brand-kicker {
  margin: 0 0 10px;
  color: #9ebefb;
  font-size: 13px;
  font-weight: 900;
  letter-spacing: 0;
  text-transform: uppercase;
}

.brand-panel h1 {
  margin: 0;
  font-size: 38px;
  font-weight: 900;
  line-height: 1.05;
  letter-spacing: 0;
}

.brand-copy {
  max-width: 430px;
  margin: 18px 0 0;
  color: #d5dde3;
  font-size: 15px;
  line-height: 1.45;
}

.login-form {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 18px;
  padding: 42px 36px;
}

.setup-form {
  justify-content: flex-start;
  overflow-y: auto;
}

.setup-loading {
  align-items: center;
  color: #17212a;
  font-size: 16px;
  font-weight: 900;
}

.setup-grid {
  display: grid;
  gap: 12px;
  grid-template-columns: 1fr 1fr;
}

.setup-grid-wide {
  grid-column: 1 / -1;
}

.form-header {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 8px;
}

.form-header > .q-icon {
  display: grid;
  width: 46px;
  height: 46px;
  place-items: center;
  border-radius: 8px;
  background: #e8f0ff;
  color: #1d63c5;
  font-size: 25px;
}

.form-header h2 {
  margin: 0;
  color: #17212a;
  font-size: 24px;
  font-weight: 900;
  line-height: 1.15;
  letter-spacing: 0;
}

.form-header p {
  margin: 4px 0 0;
  color: #64717d;
  font-size: 13px;
}

.login-btn {
  min-height: 44px;
  border-radius: 8px;
  font-weight: 900;
}

@media (max-width: 760px) {
  .login-page {
    align-items: stretch;
    padding: 18px;
  }

  .login-shell {
    grid-template-columns: 1fr;
    min-height: auto;
  }

  .brand-panel {
    min-height: 270px;
    padding: 28px;
  }

  .brand-logo {
    width: 112px;
    height: 112px;
  }

  .brand-panel h1 {
    font-size: 30px;
  }

  .login-form {
    padding: 30px 24px;
  }

  .setup-grid {
    grid-template-columns: 1fr;
  }

  .setup-grid-wide {
    grid-column: auto;
  }
}
</style>
