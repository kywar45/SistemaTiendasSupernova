<template>
  <q-layout view="hHh Lpr lFf">
    <q-drawer
      v-model="leftDrawerOpen"
      class="app-sidebar"
      dark
      show-if-above
      :mini="true"
      :width="260"
      :mini-width="80"
    >
      <div class="sidebar-content">
        <q-list class="sidebar-list" padding>
          <div class="logo-container">
            <img src="img/Mundo.png" alt="Logo Supernova" class="logo-mini" />
          </div>

          <q-separator class="sidebar-separator" />

          <q-item
            v-for="item in menuItems"
            :key="item.label"
            :to="item.to"
            class="sidebar-item"
            :class="{ 'sidebar-item--active': isActive(item.to) }"
            clickable
            v-ripple
          >
            <q-item-section avatar>
              <q-icon :name="item.icon" />
            </q-item-section>

            <q-tooltip
              anchor="center right"
              self="center left"
              :offset="[12, 0]"
              class="sidebar-tooltip"
            >
              {{ item.label }}
            </q-tooltip>
          </q-item>
        </q-list>

        <div class="sidebar-actions">
          <q-btn
            unelevated
            color="blue-8"
            icon="sync"
            class="sync-products-btn"
            :loading="loadingSyncProducts"
            @click="syncProducts"
          >
            <q-tooltip
              anchor="center right"
              self="center left"
              :offset="[12, 0]"
              class="sidebar-tooltip"
            >
              Sincronizar productos
            </q-tooltip>
          </q-btn>
          <q-btn unelevated color="grey-9" icon="logout" class="logout-btn" @click="confirmLogout">
            <q-tooltip
              anchor="center right"
              self="center left"
              :offset="[12, 0]"
              class="sidebar-tooltip"
            >
              Cerrar sesion
            </q-tooltip>
          </q-btn>
        </div>
      </div>
    </q-drawer>

    <q-page-container>
      <router-view />
    </q-page-container>

    <q-dialog v-model="syncDialogOpen" persistent>
      <q-card class="sync-dialog-card">
        <q-card-section class="sync-dialog-content">
          <q-spinner color="blue-8" size="56px" thickness="4" />
          <div>
            <div class="sync-dialog-title">Sincronizando productos</div>
            <div class="sync-dialog-text">
              Espera un momento, estamos actualizando la informacion.
            </div>
          </div>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-layout>
</template>

<script setup>
import { ref } from 'vue'
import { useQuasar } from 'quasar'
import { useRoute, useRouter } from 'vue-router'
import api from 'src/services/api'
import { logout } from 'src/services/auth'

const $q = useQuasar()
const leftDrawerOpen = ref(true)
const route = useRoute()
const router = useRouter()
const loadingSyncProducts = ref(false)
const syncDialogOpen = ref(false)

const menuItems = [
  { label: 'Caja', icon: 'point_of_sale', to: '/caja' },
  { label: 'Ventas', icon: 'shopping_cart', to: '/ventas' },
  { label: 'Gastos', icon: 'money_off', to: '/gastos' },
  { label: 'Almacenes', icon: 'warehouse', to: '/almacenes' },
  { label: 'Pedidos y Traslados', icon: 'local_shipping', to: '/pedidos-traslados' },
  { label: 'Corte', icon: 'content_cut', to: '/corte' },
  { label: 'Clientes', icon: 'people', to: '/clientes' },
  { label: 'Productos', icon: 'inventory_2', to: '/productos' },
  { label: 'Configuración', icon: 'settings', to: '/configuracion' },
]

const isActive = (to) => route.path === to || route.path.startsWith(`${to}/`)

async function syncProducts() {
  if (loadingSyncProducts.value) return

  loadingSyncProducts.value = true
  syncDialogOpen.value = true

  try {
    const response = await api.syncProducts()
    syncDialogOpen.value = false
    $q.notify({
      type: 'positive',
      message: `${response.total} productos sincronizados`,
      position: 'top',
    })
  } catch (error) {
    syncDialogOpen.value = false
    $q.notify({
      type: 'negative',
      message: error.message,
      position: 'top',
    })
  } finally {
    loadingSyncProducts.value = false
  }
}

function confirmLogout() {
  $q.dialog({
    title: 'Cerrar sesion',
    message: 'Quieres salir del sistema?',
    cancel: true,
    persistent: true,
  }).onOk(() => {
    logout()
    router.push('/login')
  })
}
</script>

<style scoped>
.app-sidebar {
  background: #141414 !important;
  color: #cfcfcf;
  border-right: 0;
  box-shadow: 8px 0 28px rgba(0, 0, 0, 0.24);
  overflow-x: hidden;
}

.sidebar-content {
  display: flex;
  min-height: 100%;
  flex-direction: column;
  background: #0c1921;
  overflow-x: hidden;
}

.sidebar-list {
  flex: 1;
  padding: 0 12px 18px;
  background: #0c1921;
  overflow-x: hidden;
}

.logo-container {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 10px;
  min-height: 64px;
  padding: 12px 4px;
  transition: all 0.3s ease;
}

.logo-container img {
  transition: all 0.3s ease;
  object-fit: contain;
}

.logo-mini {
  width: 44px;
  height: 44px;
  flex: 0 0 44px;
}

.sidebar-separator {
  margin: 0 0 16px;
  background: rgba(255, 255, 255, 0.18);
}

.sidebar-item {
  position: relative;
  min-height: 56px;
  margin: 8px 0;
  padding: 0 10px;
  border-radius: 10px;
  color: #a3a3a3;
  font-weight: 700;
  letter-spacing: 0;
  text-transform: none;
  transition:
    color 0.22s ease,
    background-color 0.22s ease,
    box-shadow 0.22s ease;
}

.sidebar-item :deep(.q-item__section--avatar) {
  min-width: 40px;
  color: currentColor;
}

.sidebar-item :deep(.q-icon) {
  font-size: 27px;
}

.sidebar-item:hover {
  color: #ffffff;
  background: #183141;
}

.sidebar-item--active {
  color: #9ebefb;
  background: rgb(86 175 229 / 16%);
  box-shadow: inset 4px 0 0 #4d97ff;
}

.sidebar-item--active::after {
  position: absolute;
  top: 50%;
  right: -12px;
  width: 0;
  height: 0;
  border-top: 15px solid transparent;
  border-bottom: 15px solid transparent;
  border-left: 15px solid #4d97ff;
  content: '';
  transform: translateY(-50%);
}

.sidebar-actions {
  display: grid;
  gap: 10px;
  padding: 12px;
  border-top: 1px solid rgba(255, 255, 255, 0.14);
}

.sync-products-btn,
.logout-btn {
  width: 100%;
  max-width: 100%;
  min-height: 40px;
  border-radius: 8px;
  font-weight: 800;
}

.logout-btn {
  color: #f1f1f1 !important;
}

:global(.sidebar-tooltip) {
  padding: 8px 12px;
  border-radius: 6px;
  background: #0d47a1;
  color: #ffffff;
  font-size: 13px;
  font-weight: 800;
  letter-spacing: 0;
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.22);
}

.sync-dialog-card {
  width: min(420px, calc(100vw - 32px));
  border-radius: 8px;
}

.sync-dialog-content {
  display: flex;
  align-items: center;
  gap: 18px;
  padding: 28px;
}

.sync-dialog-title {
  color: #1f1f1f;
  font-size: 20px;
  font-weight: 900;
}

.sync-dialog-text {
  margin-top: 4px;
  color: #6f6f6f;
  font-size: 13px;
  line-height: 1.35;
}
</style>
