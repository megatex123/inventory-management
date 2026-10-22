<template>
  <div class="container my-5">
    <supplier-order-tabs :order-id="$route.query.main_order_id" :supplier-id="form.supplier_id" active-tab="inventory" />

    <div class="card shadow-sm form-card">
      <div class="card-header bg-primary text-white">
        <div class="d-flex justify-content-between align-items-center">
          <h4 class="mb-0"><i class="fas fa-plus-circle mr-2"></i>Create New Master SKU</h4>
          <router-link to="/master-sku" class="btn btn-light btn-sm"><i class="fas fa-arrow-left mr-1"></i> Back to List</router-link>
        </div>
      </div>
      <div class="card-body">
        <form @submit.prevent="submit">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label">SKU Code</label>
                <div class="form-control-plaintext bg-light p-2 rounded text-muted">
                  Auto-generated on save (QV-MSKU-000001, ...)
                </div>
              </div>
              <div class="form-group">
                <label class="form-label">Item Name</label>
                <input type="text" v-model="form.product_name" class="form-control" maxlength="50">
              </div>
              <div class="form-group">
                <label class="form-label">Supplier</label>
                <select v-model="form.supplier_id" class="form-control" @change="onSupplierChange">
                  <option value="">Select Supplier</option>
                  <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">{{ supplier.name }}</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Origin</label>
                <div class="form-control-plaintext bg-light p-2 rounded">
                  <span v-if="form.from">{{ form.from }}</span>
                  <span v-else class="text-muted">Set automatically from the supplier's address</span>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label">Cost (RM)</label>
                <input type="number" step="0.01" min="0" v-model="form.cost" class="form-control">
              </div>
              <div class="form-group">
                <label class="form-label">Unit Type</label>
                <input type="text" v-model="form.unit_type" class="form-control" placeholder="e.g. pcs, box, kg" maxlength="50">
              </div>
              <div class="form-group">
                <label class="form-label">Quantity (new stock)</label>
                <input type="number" min="0" v-model="form.new_stock" class="form-control">
                <small class="text-muted d-block mt-1">
                  Max stock and the low-stock alert (1/4 of max) are set automatically from this.
                </small>
              </div>
              <div class="form-group">
                <label class="form-label">Status</label>
                <select v-model="form.lkp_status_sku" class="form-control">
                  <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                </select>
              </div>
            </div>
          </div>

          <div v-if="errors.length > 0" class="alert alert-danger mt-3">
            <ul class="mb-0 pl-3"><li v-for="error in errors" :key="error">{{ error }}</li></ul>
          </div>

          <div class="form-actions mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-primary" :disabled="loading">
              <span v-if="loading" class="spinner-border spinner-border-sm mr-2"></span>
              <i v-else class="fas fa-save mr-2"></i> Create Master SKU
            </button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm form-card mt-4" v-if="form.supplier_id">
      <div class="card-header bg-light">
        <h5 class="mb-0">Registered Items for this Supplier</h5>
      </div>
      <div class="card-body p-0">
        <div v-if="loadingItems" class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></div>
        <div v-else class="table-responsive">
          <table class="table table-sm mb-0">
            <thead class="thead-light">
              <tr>
                <th>SKU Code</th>
                <th>Item Name</th>
                <th>Unit Type</th>
                <th>Cost (RM)</th>
                <th>Current Stock</th>
                <th>Min / Max</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!supplierItems.length">
                <td colspan="7" class="text-center text-muted py-3">No items registered yet for this supplier.</td>
              </tr>
              <tr v-for="item in supplierItems" :key="item.id">
                <td>{{ item.sku_code }}</td>
                <td>{{ item.product_name || '-' }}</td>
                <td>{{ item.unit_type || '-' }}</td>
                <td>RM{{ parseFloat(item.cost || 0).toFixed(2) }}</td>
                <td>{{ item.current_stock ?? 0 }}</td>
                <td>{{ item.min_stock ?? 0 }} / {{ item.max_stock ?? 0 }}</td>
                <td>
                  <div class="btn-group" role="group">
                    <router-link :to="`/master-sku/edit/${item.id}?supplier_id=${form.supplier_id}&main_order_id=${$route.query.main_order_id || ''}`" class="btn btn-sm btn-outline-primary mr-1" title="Edit">
                      <i class="fas fa-edit"></i>
                    </router-link>
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Delete" @click="deleteItem(item)">
                      <i class="fas fa-trash"></i>
                    </button>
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
import Swal from 'sweetalert2';
import SupplierOrderTabs from '../shared/SupplierOrderTabs.vue';

export default {
  components: { SupplierOrderTabs },
  data() {
    return {
      suppliers: [],
      statusOptions: [
        { value: 1, label: 'Active' },
        { value: 2, label: 'Discontinued' },
        { value: 3, label: 'Deprecated' },
        { value: 4, label: 'Testing' },
        { value: 5, label: 'Reserved' },
        { value: 6, label: 'Out of Stock' },
        { value: 7, label: 'Archived' },
        { value: 8, label: 'Occupied' }
      ],
      form: { product_name: '', supplier_id: '', from: '', cost: '', unit_type: '', lkp_status_sku: 1, new_stock: '' },
      loading: false,
      errors: [],
      supplierItems: [],
      loadingItems: false,
    };
  },
  watch: {
    'form.supplier_id'(id) {
      this.fetchSupplierItems(id);
    },
  },
  mounted() {
    this.fetchSuppliers();
    if (this.$route.query.supplier_id) {
      this.form.supplier_id = this.$route.query.supplier_id;
    }
  },
  methods: {
    async fetchSuppliers() {
      try {
        const res = await axios.get('/api/suppliers/all');
        this.suppliers = res.data;
        this.onSupplierChange();
      } catch (error) {
        console.error('Error fetching suppliers:', error);
        Swal.fire('Error!', 'Failed to load suppliers', 'error');
      }
    },
    async fetchSupplierItems(supplierId) {
      if (!supplierId) {
        this.supplierItems = [];
        return;
      }
      this.loadingItems = true;
      try {
        const res = await axios.get('/api/master-sku', { params: { supplier_id: supplierId, per_page: 100 } });
        this.supplierItems = res.data.data || [];
      } catch (error) {
        console.error('Error fetching supplier items:', error);
      } finally {
        this.loadingItems = false;
      }
    },
    onSupplierChange() {
      const supplier = this.suppliers.find(s => s.id == this.form.supplier_id);
      this.form.from = supplier ? (supplier.address || '') : '';
    },
    deleteItem(item) {
      Swal.fire({
        title: 'Delete this item?',
        text: `${item.sku_code} will be removed.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Delete',
      }).then(result => {
        if (!result.isConfirmed) return;
        axios.delete(`/api/master-sku/${item.id}`)
          .then(() => {
            this.supplierItems = this.supplierItems.filter(i => i.id !== item.id);
            Swal.fire({ title: 'Deleted', icon: 'success', timer: 1200, showConfirmButton: false });
          })
          .catch(() => {
            Swal.fire('Error!', 'Failed to delete item', 'error');
          });
      });
    },
    submit() {
      this.loading = true;
      this.errors = [];

      const keepSupplierId = this.form.supplier_id;
      axios.post('/api/master-sku', this.form)
        .then(res => {
          const skuCode = res.data?.data?.sku_code || '';
          Swal.fire({ title: 'Success!', text: `Master SKU ${skuCode} created successfully`, icon: 'success', timer: 2000, showConfirmButton: false });
          this.form = { product_name: '', supplier_id: keepSupplierId, from: this.form.from, cost: '', unit_type: '', lkp_status_sku: 1, new_stock: '' };
          this.fetchSupplierItems(keepSupplierId);
        })
        .catch(error => {
          if (error.response && error.response.status === 422) {
            const validationErrors = error.response.data.errors;
            for (const field in validationErrors) {
              this.errors.push(`${field}: ${validationErrors[field].join(', ')}`);
            }
          } else {
            this.errors.push(error.response?.data?.message || 'Failed to create master SKU');
          }
          Swal.fire('Error!', this.errors.join('<br>'), 'error');
        })
        .finally(() => { this.loading = false; });
    }
  }
};
</script>

<style scoped>
.form-card { border-radius: 10px; border: none; }
.form-label { font-weight: 600; color: #495057; }
</style>
