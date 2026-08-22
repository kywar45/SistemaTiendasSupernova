const routes = [
  {
    path: '/login',
    component: () => import('pages/LoginPage.vue'),
    meta: { public: true },
  },
  {
    path: '/',
    component: () => import('layouts/MainLayout.vue'),
    children: [
      { path: '', component: () => import('pages/IndexPage.vue') },
      { path: 'caja', component: () => import('pages/VentasSn.vue') },
      {
        path: 'ventas',
        component: () => import('pages/VentasHistorial.vue'),
        meta: { title: 'Ventas' },
      },
      {
        path: 'gastos',
        component: () => import('pages/GastosPage.vue'),
        meta: { title: 'Gastos' },
      },
      {
        path: 'almacenes',
        component: () => import('pages/MenuPlaceholderPage.vue'),
        meta: { title: 'Almacenes' },
      },
      {
        path: 'pedidos-traslados',
        component: () => import('pages/PedidosTrasladosPage.vue'),
        meta: { title: 'Pedidos y Traslados' },
      },
      {
        path: 'corte',
        component: () => import('pages/MenuPlaceholderPage.vue'),
        meta: { title: 'Corte' },
      },
      {
        path: 'clientes',
        component: () => import('pages/ClientesPage.vue'),
        meta: { title: 'Clientes' },
      },
      {
        path: 'productos',
        component: () => import('pages/MenuPlaceholderPage.vue'),
        meta: { title: 'Productos' },
      },
      {
        path: 'configuracion',
        component: () => import('pages/MenuPlaceholderPage.vue'),
        meta: { title: 'Configuración' },
      },
    ],
  },

  {
    path: '/:catchAll(.*)*',
    component: () => import('pages/ErrorNotFound.vue'),
  },
]

export default routes
