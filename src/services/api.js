const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://localhost/VentasSupernova/api'

async function request(path, options = {}) {
  const response = await fetch(`${apiBaseUrl}${path}`, {
    headers: {
      'Content-Type': 'application/json',
      ...(options.headers || {}),
    },
    ...options,
  })

  const data = await response.json().catch(() => null)

  if (!response.ok) {
    throw new Error(data?.error || 'Error de API')
  }

  return data
}

export const api = {
  health: () => request('/health.php'),
  getStoreConfiguration: () => request('/configuracion_tienda.php'),
  listStoreConfigurationOptions: () => request('/configuracion_tienda.php?action=tiendas'),
  createStoreConfiguration: (payload) =>
    request('/configuracion_tienda.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  listClients: (query = '') =>
    request(`/clientes.php${query ? `?q=${encodeURIComponent(query)}` : ''}`),
  getClientDetail: (id) => request(`/clientes.php?id=${encodeURIComponent(id)}`),
  createClient: (payload) =>
    request('/clientes.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  updateClient: (payload) =>
    request('/clientes.php', {
      method: 'PUT',
      body: JSON.stringify(payload),
    }),
  deleteClient: (id) =>
    request(`/clientes.php?id=${encodeURIComponent(id)}`, {
      method: 'DELETE',
    }),
  listTickets: () => request('/tickets.php'),
  createTicket: (payload) =>
    request('/tickets.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  updateTicket: (payload) =>
    request('/tickets.php', {
      method: 'PUT',
      body: JSON.stringify(payload),
    }),
  updateTicketNotes: (payload) =>
    request('/tickets.php', {
      method: 'PUT',
      body: JSON.stringify({ action: 'update_notes', ...payload }),
    }),
  reorderTickets: (ids) =>
    request('/tickets.php', {
      method: 'PUT',
      body: JSON.stringify({ action: 'reorder', ids }),
    }),
  syncProducts: () =>
    request('/productos_sync.php', {
      method: 'POST',
    }),
  searchProducts: (query) => request(`/productos.php?q=${encodeURIComponent(query)}`),
  searchServerProducts: (query) =>
    request(`/productos_servidor.php?q=${encodeURIComponent(query)}`),
  listTicketItems: (ticketId) =>
    request(`/pedido_temporal.php?id_ticket=${encodeURIComponent(ticketId)}`),
  addTicketItem: (payload) =>
    request('/pedido_temporal.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  updateTicketItem: (payload) =>
    request('/pedido_temporal.php', {
      method: 'PUT',
      body: JSON.stringify(payload),
    }),
  cycleTicketItemPrice: (payload) =>
    request('/pedido_temporal.php', {
      method: 'PUT',
      body: JSON.stringify({ action: 'cycle_price', ...payload }),
    }),
  updateTicketItemPrice: (payload) =>
    request('/pedido_temporal.php', {
      method: 'PUT',
      body: JSON.stringify({ action: 'manual_price', ...payload }),
    }),
  listPaymentOptions: () => request('/payment_options.php'),
  listExpenses: ({ fecha } = {}) =>
    request(`/gastos.php${fecha ? `?fecha=${encodeURIComponent(fecha)}` : ''}`),
  createExpense: (payload) =>
    request('/gastos.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  deleteExpense: (id) =>
    request(`/gastos.php?id=${encodeURIComponent(id)}`, {
      method: 'DELETE',
    }),
  createPaymentMethod: (payload) =>
    request('/payment_options.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  listTicketPayments: (ticketId) =>
    request(`/ticket_pagos.php?id_ticket=${encodeURIComponent(ticketId)}`),
  listPedidos: ({ q } = {}) => {
    const params = new URLSearchParams()
    if (q) params.set('q', q)
    const query = params.toString()
    return request(`/pedidos.php${query ? `?${query}` : ''}`)
  },
  getPedidoDetail: (id) => request(`/pedidos.php?id=${encodeURIComponent(id)}`),
  createPedido: (payload) =>
    request('/pedidos.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  listPedidoProducts: (pedidoId) =>
    request(`/pedidos_productos.php?id_pedido=${encodeURIComponent(pedidoId)}`),
  addPedidoProduct: (payload) =>
    request('/pedidos_productos.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  updatePedidoProduct: (payload) =>
    request('/pedidos_productos.php', {
      method: 'PUT',
      body: JSON.stringify(payload),
    }),
  deletePedidoProduct: (id) =>
    request(`/pedidos_productos.php?id=${encodeURIComponent(id)}`, {
      method: 'DELETE',
    }),
  getLastOrderRegistry: () => request('/registro_pedidos.php'),
  listSalesHistory: ({ fecha, q } = {}) => {
    const params = new URLSearchParams()
    if (fecha) params.set('fecha', fecha)
    if (q) params.set('q', q)
    const query = params.toString()
    return request(`/ventas_historial.php${query ? `?${query}` : ''}`)
  },
  getSaleHistoryDetail: (folio) =>
    request(`/ventas_historial.php?folio=${encodeURIComponent(folio)}`),
  listAdminSales: (payload) =>
    request('/ventas_admin.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  createSaleReturn: (payload) =>
    request('/devoluciones_ventas.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  cancelSale: (payload) =>
    request('/cancelar_venta.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  saveTicketPayments: (payload) =>
    request('/ticket_pagos.php', {
      method: 'PUT',
      body: JSON.stringify(payload),
    }),
  deleteTicketItem: ({ id_ticket, id }) =>
    request(
      `/pedido_temporal.php?id_ticket=${encodeURIComponent(id_ticket)}&id=${encodeURIComponent(id)}`,
      {
        method: 'DELETE',
      },
    ),
  deleteTicket: (id) =>
    request(`/tickets.php?id=${encodeURIComponent(id)}`, {
      method: 'DELETE',
    }),
}

export default api
