<template>
  <div class="container my-5">
    <supplier-order-tabs :order-id="form.id" :supplier-id="form.supplier_id" active-tab="order" />

    <div class="card shadow-sm form-card">
      <div class="card-header bg-primary text-white">
        <div class="d-flex justify-content-between align-items-center">
          <h4 class="mb-0"><i class="fas fa-edit mr-2"></i>Edit Main Order</h4>
          <router-link to="/supplier-orders" class="btn btn-light btn-sm"><i class="fas fa-arrow-left mr-1"></i> Back to List</router-link>
        </div>
      </div>
      <div class="card-body">
        <div v-if="loadingData" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>
        <form v-else @submit.prevent="submit">
          <div class="form-group">
            <label class="form-label">Invoice ID</label>
            <input type="text" v-model="form.invoice_id" class="form-control" maxlength="100">
          </div>

          <div class="form-group">
            <label class="form-label">Supplier <span class="text-danger">*</span></label>
            <select v-model="form.supplier_id" class="form-control" required>
              <option value="">Select Supplier</option>
              <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">{{ supplier.name }}</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Date Order <span class="text-danger">*</span></label>
            <input type="datetime-local" v-model="form.order_date" class="form-control" required>
          </div>

          <div class="form-group">
            <label class="form-label">Cost Overall (RM) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0" v-model="form.cost_overall" class="form-control" required>
          </div>

          <div v-if="errors.length > 0" class="alert alert-danger mt-3">
            <ul class="mb-0 pl-3"><li v-for="error in errors" :key="error">{{ error }}</li></ul>
          </div>

          <div class="form-actions mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-primary" :disabled="loading">
              <span v-if="loading" class="spinner-border spinner-border-sm mr-2"></span>
              <i v-else class="fas fa-save mr-2"></i> Update Main Order
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import Swal from 'sweetalert2';
import SupplierOrderTabs from '../shared/SupplierOrderTabs.vue';

function toDatetimeLocal(value) {
  if (!value) return '';
  const d = new Date(value);
  const pad = n => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

export default {
  components: { SupplierOrderTabs },
  data() {
    return {
      suppliers: [],
      form: { id: null, invoice_id: '', supplier_id: '', order_date: '', cost_overall: '' },
      loading: false,
      loadingData: true,
      errors: [],
    };
  },
  mounted() {
    this.fetchSuppliers();
    this.fetchEditData();
  },
  methods: {
    async fetchSuppliers() {
      try {
        const res = await axios.get('/api/suppliers/all');
        this.suppliers = res.data;
      } catch (error) {
        console.error('Error fetching suppliers:', error);
      }
    },
    async fetchEditData() {
      this.loadingData = true;
      try {
        const res = await axios.get(`/api/supplier-orders/${this.$route.params.id}/edit`);
        const record = res.data.data.supplier_order;
        this.form = {
          id: record.id,
          invoice_id: record.invoice_id,
          supplier_id: record.supplier_id,
          order_date: toDatetimeLocal(record.order_date),
          cost_overall: record.cost_overall,
        };
      } catch (error) {
        console.error('Error fetching main order:', error);
        Swal.fire('Error!', 'Failed to load main order', 'error').then(() => this.$router.push('/supplier-orders'));
      } finally {
        this.loadingData = false;
      }
    },
    submit() {
      this.loading = true;
      this.errors = [];

      axios.put(`/api/supplier-orders/${this.$route.params.id}`, this.form)
        .then(() => {
          Swal.fire({ title: 'Success!', text: 'Main order updated successfully', icon: 'success', timer: 1500, showConfirmButton: false })
            .then(() => this.$router.push(`/supplier-orders/view/${this.$route.params.id}`));
        })
        .catch(error => {
          if (error.response && error.response.status === 422) {
            const validationErrors = error.response.data.errors;
            for (const field in validationErrors) {
              this.errors.push(`${field}: ${validationErrors[field].join(', ')}`);
            }
          } else {
            this.errors.push(error.response?.data?.message || 'Failed to update main order');
          }
          Swal.fire('Error!', this.errors.join('<br>'), 'error');
        })
        .finally(() => { this.loading = false; });
    },
  },
};
</script>

<style scoped>
.form-card { border-radius: 10px; border: none; }
.form-label { font-weight: 600; color: #495057; }
</style>
