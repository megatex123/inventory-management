<template>
  <div class="container my-5">
    <div class="card shadow-sm form-card">
      <div class="card-header bg-primary text-white">
        <h4 class="mb-0"><i class="fas fa-exchange-alt mr-2"></i>Stock Movement</h4>
      </div>
      <div class="card-body">
        <div class="form-group">
          <label class="form-label">Search Item Name / Master SKU ID</label>
          <input type="text" v-model="search" class="form-control" placeholder="Type to search..." @input="onSearch">
          <div v-if="searchResults.length" class="list-group mt-1">
            <button
              type="button"
              v-for="item in searchResults"
              :key="item.id"
              class="list-group-item list-group-item-action"
              @click="selectItem(item)"
            >
              <strong>{{ item.sku_code }}</strong> — {{ item.product_name || 'Unnamed item' }}
            </button>
          </div>
        </div>

        <div v-if="selectedItem">
          <hr>
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label">Current Destination (source)</label>
                <select v-model="form.from_destination_id" class="form-control" @change="onFromChange">
                  <option value="">Select Destination</option>
                  <option v-for="d in stockByDestination" :key="d.destination_id" :value="d.destination_id">
                    {{ d.destination }} ({{ d.current_stock }} in stock)
                  </option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Quantity From Inventory</label>
                <div class="form-control-plaintext bg-light p-2 rounded">{{ availableQty }}</div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label">Target Destination</label>
                <select v-model="form.to_destination_id" class="form-control">
                  <option value="">Select Destination</option>
                  <option v-for="d in stockByDestination" :key="d.destination_id" :value="d.destination_id" :disabled="d.destination_id === form.from_destination_id">
                    {{ d.destination }}
                  </option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Input Quantity</label>
                <input type="number" min="1" :max="availableQty" v-model="form.quantity" class="form-control">
              </div>
            </div>
          </div>

          <div v-if="errors.length > 0" class="alert alert-danger mt-3">
            <ul class="mb-0 pl-3"><li v-for="error in errors" :key="error">{{ error }}</li></ul>
          </div>

          <div class="form-actions mt-4 pt-3 border-top">
            <button type="button" class="btn btn-primary" :disabled="loading || !canSubmit" @click="submit">
              <span v-if="loading" class="spinner-border spinner-border-sm mr-2"></span>
              <i v-else class="fas fa-exchange-alt mr-2"></i> Transfer Stock
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import Swal from 'sweetalert2';

export default {
  data() {
    return {
      search: '',
      searchResults: [],
      selectedItem: null,
      stockByDestination: [],
      form: { from_destination_id: '', to_destination_id: '', quantity: '' },
      loading: false,
      errors: [],
      searchTimer: null,
    };
  },
  computed: {
    availableQty() {
      const d = this.stockByDestination.find(d => d.destination_id === this.form.from_destination_id);
      return d ? d.current_stock : 0;
    },
    canSubmit() {
      return this.form.from_destination_id && this.form.to_destination_id && this.form.quantity > 0 && this.form.quantity <= this.availableQty;
    },
  },
  methods: {
    onSearch() {
      clearTimeout(this.searchTimer);
      if (!this.search.trim()) {
        this.searchResults = [];
        return;
      }
      this.searchTimer = setTimeout(async () => {
        const res = await axios.get('/api/master-sku/search', { params: { search: this.search, per_page: 10 } });
        this.searchResults = res.data.data || [];
      }, 300);
    },
    async selectItem(item) {
      this.selectedItem = item;
      this.searchResults = [];
      this.search = `${item.sku_code} — ${item.product_name || ''}`;
      this.form = { from_destination_id: '', to_destination_id: '', quantity: '' };
      const res = await axios.get(`/api/inventory-movements/sku-stock/${item.id}`);
      this.stockByDestination = res.data.data || [];
    },
    onFromChange() {
      if (this.form.to_destination_id === this.form.from_destination_id) {
        this.form.to_destination_id = '';
      }
    },
    submit() {
      this.loading = true;
      this.errors = [];

      axios.post('/api/inventory-movements/sku-transfer', {
        master_sku_id: this.selectedItem.id,
        from_destination_id: this.form.from_destination_id,
        to_destination_id: this.form.to_destination_id,
        quantity: this.form.quantity,
      })
        .then(async () => {
          Swal.fire({ title: 'Success!', text: 'Stock transferred successfully', icon: 'success', timer: 1500, showConfirmButton: false });
          this.form = { from_destination_id: '', to_destination_id: '', quantity: '' };
          const res = await axios.get(`/api/inventory-movements/sku-stock/${this.selectedItem.id}`);
          this.stockByDestination = res.data.data || [];
        })
        .catch(error => {
          if (error.response && error.response.status === 422) {
            if (error.response.data.errors) {
              const validationErrors = error.response.data.errors;
              for (const field in validationErrors) {
                this.errors.push(`${field}: ${validationErrors[field].join(', ')}`);
              }
            } else {
              this.errors.push(error.response.data.message);
            }
          } else {
            this.errors.push('Failed to transfer stock');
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
