<template>
  <div class="container my-5">
    <supplier-order-tabs :order-id="order ? order.id : null" :supplier-id="order ? order.supplier_id : null" active-tab="order" />

    <div class="card shadow-sm form-card">
      <div class="card-header bg-primary text-white">
        <div class="d-flex justify-content-between align-items-center">
          <h4 class="mb-0"><i class="fas fa-truck-loading mr-2"></i>Main Order</h4>
          <div>
            <router-link v-if="order" :to="`/supplier-orders/edit/${order.id}`" class="btn btn-light btn-sm mr-2"><i class="fas fa-edit mr-1"></i> Edit</router-link>
            <router-link to="/supplier-orders" class="btn btn-light btn-sm"><i class="fas fa-arrow-left mr-1"></i> Back to List</router-link>
          </div>
        </div>
      </div>
      <div class="card-body">
        <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>
        <dl v-else-if="order" class="row mb-0">
          <dt class="col-sm-3">Order ID</dt>
          <dd class="col-sm-9">{{ order.supplier_order_id }}</dd>

          <dt class="col-sm-3">Invoice ID</dt>
          <dd class="col-sm-9">{{ order.invoice_id || '-' }}</dd>

          <dt class="col-sm-3">Supplier</dt>
          <dd class="col-sm-9">{{ order.supplier ? order.supplier.name : '-' }}</dd>

          <dt class="col-sm-3">Order Date</dt>
          <dd class="col-sm-9">{{ formatDate(order.order_date) }}</dd>

          <dt class="col-sm-3">Cost Overall</dt>
          <dd class="col-sm-9">RM{{ parseFloat(order.cost_overall || 0).toFixed(2) }}</dd>
        </dl>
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
      order: null,
      loading: true,
    };
  },
  mounted() {
    this.fetchOrder();
  },
  methods: {
    fetchOrder() {
      this.loading = true;
      axios.get(`/api/supplier-orders/${this.$route.params.id}`)
        .then(res => { this.order = res.data.data; })
        .finally(() => this.loading = false);
    },
    formatDate(value) {
      if (!value) return '-';
      return new Date(value).toLocaleString();
    },
  },
};
</script>

<style scoped>
.form-card { border-radius: 10px; border: none; }
</style>
