<template>
  <div class="row justify-content-center">
    <div class="card">
      <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h2 class="mb-1 font-weight-bold text-primary">Main Order List</h2>
        <router-link to="/supplier-orders/create" class="btn btn-primary m-0">
          Create Main Order
        </router-link>
      </div>

      <div class="card-body">
        <supplier-order-tabs :supplier-id="$route.query.supplier_id" active-tab="order" />

        <div v-if="$route.query.supplier_id" class="alert alert-light border d-flex justify-content-between align-items-center">
          <span>Filtered by supplier</span>
          <router-link to="/supplier-orders" class="btn btn-sm btn-outline-secondary">Clear filter</router-link>
        </div>

        <div v-if="loading" class="text-center py-5">
          <div class="spinner-border text-primary" role="status"></div>
        </div>

        <div v-else class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="thead-light">
              <tr>
                <th>Order ID</th>
                <th>Invoice ID</th>
                <th>Supplier</th>
                <th>Order Date</th>
                <th>Cost Overall</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!orders.length">
                <td colspan="6" class="text-center text-muted py-4">No main orders found.</td>
              </tr>
              <tr v-for="order in orders" :key="order.id">
                <td><span class="font-weight-bold">{{ order.supplier_order_id }}</span></td>
                <td>{{ order.invoice_id || '-' }}</td>
                <td>{{ order.supplier ? order.supplier.name : '-' }}</td>
                <td>{{ formatDate(order.order_date) }}</td>
                <td>RM{{ parseFloat(order.cost_overall || 0).toFixed(2) }}</td>
                <td>
                  <div class="btn-group" role="group">
                    <router-link :to="`/supplier-orders/view/${order.id}`" class="btn btn-sm btn-outline-secondary mr-1" title="View">
                      <i class="fas fa-eye"></i>
                    </router-link>
                    <router-link :to="`/supplier-orders/edit/${order.id}`" class="btn btn-sm btn-primary" title="Edit">
                      <i class="fas fa-edit"></i>
                    </router-link>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import SupplierOrderTabs from '../shared/SupplierOrderTabs.vue';

export default {
  components: { SupplierOrderTabs },
  data() {
    return {
      orders: [],
      loading: true,
    };
  },
  mounted() {
    this.fetchOrders();
  },
  watch: {
    '$route.query.supplier_id'() {
      this.fetchOrders();
    },
  },
  methods: {
    fetchOrders() {
      this.loading = true;
      axios.get('/api/supplier-orders/all', { params: { supplier_id: this.$route.query.supplier_id } })
        .then(res => {
          this.orders = res.data || [];
        })
        .finally(() => this.loading = false);
    },
    formatDate(value) {
      if (!value) return '-';
      return new Date(value).toLocaleDateString();
    },
  },
};
</script>
