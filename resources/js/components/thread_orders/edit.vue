<template>
  <div class="container-fluid my-5">
    <order-module-tabs :order-id="form.order_id" active-module="quivithread" />

    <div class="card shadow-sm form-card">
      <div class="card-header bg-primary text-white">
        <div class="d-flex justify-content-between align-items-center">
          <h4 class="mb-0"><i class="fas fa-edit mr-2"></i>QuiviThread</h4>
          <router-link to="/orders/all" class="btn btn-light btn-sm"><i class="fas fa-arrow-left mr-1"></i> Back to List</router-link>
        </div>
      </div>
      <div class="card-body">
        <div v-if="loadingData" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>
        <form v-else @submit.prevent="submit">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label">Customer <span class="text-danger">*</span></label>
                <select v-model="form.customer_id" class="form-control" required>
                  <option value="">Select Customer</option>
                  <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.customer_id }} - {{ c.full_name }}</option>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label">Status</label>
                <select v-model="form.status" class="form-control">
                  <option value="pending">Pending</option>
                  <option value="cutting">Cutting</option>
                  <option value="sleeving">Sleeving</option>
                  <option value="qc">QC</option>
                  <option value="complete">Complete</option>
                </select>
              </div>
            </div>
          </div>

          <div v-if="psuParts.length" class="alert alert-light border d-flex align-items-center mb-3">
            <i class="fas fa-plug text-primary mr-2"></i>
            <span>
              <strong>PSU on this order:</strong>
              <span v-for="(p, i) in psuParts" :key="p.id">{{ i > 0 ? ', ' : ' ' }}{{ p.product_name }} ({{ p.product_code }})<span v-if="p.pro_qty > 1"> x{{ p.pro_qty }}</span></span>
              -- match the PSU Brand below to this.
            </span>
          </div>

          <hr>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0">Cables</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" @click="addLine"><i class="fas fa-plus mr-1"></i> Add Cable</button>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle line-items-table">
              <thead>
                <tr>
                  <th style="min-width: 150px;">PSU Brand</th>
                  <th style="min-width: 170px;">Cable Type</th>
                  <th style="width: 130px;">Qty</th>
                  <th style="width: 120px;">Wire (cm)</th>
                  <th style="width: 120px;">Sleeve (cm)</th>
                  <th style="width: 120px;">Unit Price (RM)</th>
                  <th class="text-right" style="width: 110px;">Line Total</th>
                  <th style="width: 50px;"></th>
                </tr>
              </thead>
              <tbody>
                <template v-for="(line, idx) in form.items">
                  <tr :key="`line-${idx}`">
                    <td>
                      <select v-model="line.psu_brand" class="form-control" required @change="previewLine(idx)">
                        <option value="">Select Brand</option>
                        <option v-for="b in psuBrands" :key="b" :value="b">{{ b }}</option>
                      </select>
                    </td>
                    <td>
                      <select v-model="line.cable_type" class="form-control" required @change="previewLine(idx)">
                        <option value="">Select Type</option>
                        <option value="24pin">24-Pin Motherboard</option>
                        <option value="8eps">8-Pin EPS</option>
                        <option value="8pcie">8-Pin PCIe</option>
                        <option value="12v2x6pcie">12V-2x6 PCIe</option>
                      </select>
                    </td>
                    <td>
                      <input type="number" min="1" v-model="line.qty" class="form-control" required @input="updateLineTotal(idx)">
                    </td>
                    <td>
                      <input type="number" step="0.01" min="0" v-model="line.wire_length_cm" class="form-control">
                    </td>
                    <td>
                      <input type="number" step="0.01" min="0" v-model="line.sleeve_length_cm" class="form-control">
                    </td>
                    <td>
                      <input type="number" step="0.01" min="0" v-model="line.unit_price" class="form-control" @input="updateLineTotal(idx)">
                    </td>
                    <td class="text-right">
                      <span class="font-weight-bold text-nowrap">RM{{ line.lineTotalDisplay }}</span>
                    </td>
                    <td class="text-right">
                      <button type="button" class="btn btn-sm btn-outline-danger" @click="removeLine(idx)" :disabled="form.items.length === 1"><i class="fas fa-times"></i></button>
                    </td>
                  </tr>
                  <tr :key="`bom-${idx}`" class="bom-row">
                    <td colspan="8" class="pt-0">
                      <div v-if="line.resolving" class="text-muted small"><i class="fas fa-spinner fa-spin mr-1"></i> Resolving BOM...</div>
                      <div v-else-if="line.components.length > 0" class="small">
                        <span class="text-muted">Components:</span>
                        <span v-for="(c, ci) in line.components" :key="ci" class="badge badge-light border mr-1">{{ c.item_name }} x{{ c.qty_per_cable }}</span>
                      </div>
                    </td>
                  </tr>
                </template>
              </tbody>
              <tfoot>
                <tr>
                  <td colspan="6" class="text-right"><strong>Order Total</strong></td>
                  <td class="text-right"><strong class="text-nowrap">RM{{ orderTotal }}</strong></td>
                  <td></td>
                </tr>
              </tfoot>
            </table>
          </div>

          <div v-if="errors.length > 0" class="alert alert-danger mt-3">
            <ul class="mb-0 pl-3"><li v-for="error in errors" :key="error">{{ error }}</li></ul>
          </div>

          <div class="form-actions mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-primary" :disabled="loading">
              <span v-if="loading" class="spinner-border spinner-border-sm mr-2"></span>
              <i v-else class="fas fa-save mr-2"></i> Update Thread Order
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
import OrderModuleTabs from '../shared/OrderModuleTabs.vue';

export default {
  components: { OrderModuleTabs },
  data() {
    return {
      customers: [],
      psuBrands: ['Asus', 'Corsair', 'SeaSonic'],
      form: { customer_id: '', order_id: null, status: 'pending', items: [] },
      orderParts: [],
      loading: false,
      loadingData: true,
      errors: []
    };
  },
  computed: {
    orderTotal() {
      return this.form.items.reduce((sum, l) => sum + parseFloat(l.lineTotalDisplay || 0), 0).toFixed(2);
    },
    psuParts() {
      return this.orderParts.filter(p => p.category_name === 'PSU');
    }
  },
  mounted() {
    this.fetchCustomers();
    this.fetchEditData();
  },
  methods: {
    async fetchOrderParts(orderId) {
      try {
        const res = await axios.get('/api/orders/orderdetails/' + orderId);
        this.orderParts = res.data || [];
      } catch (error) {
        console.error('Error fetching order parts:', error);
      }
    },
    async fetchCustomers() {
      try {
        const res = await axios.get('/api/customer', { params: { per_page: 1000 } });
        this.customers = res.data.data || res.data;
      } catch (error) {
        console.error('Error fetching customers:', error);
      }
    },
    async fetchEditData() {
      this.loadingData = true;
      try {
        const res = await axios.get(`/api/thread-orders/${this.$route.params.id}/edit`);
        const data = res.data.data;
        if (data.psu_brands && data.psu_brands.length) this.psuBrands = data.psu_brands;
        const record = data.thread_order;
        this.form = {
          customer_id: record.customer_id,
          order_id: record.order_id,
          status: record.status,
          items: (record.items || []).map(i => ({
            psu_brand: i.psu_brand,
            cable_type: i.cable_type,
            colour_variant: i.colour_variant || '',
            qty: i.qty,
            wire_length_cm: i.wire_length_cm,
            sleeve_length_cm: i.sleeve_length_cm,
            unit_price: i.unit_price,
            components: i.resolved_components || [],
            resolving: false,
            lineTotalDisplay: (parseFloat(i.unit_price || 0) * (parseInt(i.qty) || 0)).toFixed(2)
          }))
        };
        if (this.form.items.length === 0) {
          this.form.items = [{ psu_brand: '', cable_type: '', colour_variant: '', qty: 1, wire_length_cm: '', sleeve_length_cm: '', unit_price: '', components: [], resolving: false, lineTotalDisplay: '0.00' }];
        }
        if (this.form.order_id) this.fetchOrderParts(this.form.order_id);
      } catch (error) {
        console.error('Error fetching thread order:', error);
        Swal.fire('Error!', 'Failed to load thread order', 'error').then(() => this.$router.push('/thread-orders'));
      } finally {
        this.loadingData = false;
      }
    },
    async previewLine(idx) {
      const line = this.form.items[idx];
      if (!line.psu_brand || !line.cable_type) return;
      line.resolving = true;
      try {
        const res = await axios.get('/api/thread-bom/resolve', {
          params: { psu_brand: line.psu_brand, cable_type: line.cable_type, colour_variant: line.colour_variant || undefined }
        });
        line.components = res.data.data.components || [];
        line.unit_price = res.data.data.total_cost;
      } catch (error) {
        line.components = [];
      } finally {
        line.resolving = false;
        this.updateLineTotal(idx);
      }
    },
    updateLineTotal(idx) {
      const line = this.form.items[idx];
      line.lineTotalDisplay = (parseFloat(line.unit_price || 0) * (parseInt(line.qty) || 0)).toFixed(2);
    },
    addLine() {
      this.form.items.push({ psu_brand: '', cable_type: '', colour_variant: '', qty: 1, wire_length_cm: '', sleeve_length_cm: '', unit_price: '', components: [], resolving: false, lineTotalDisplay: '0.00' });
    },
    removeLine(idx) {
      if (this.form.items.length > 1) this.form.items.splice(idx, 1);
    },
    submit() {
      this.loading = true;
      this.errors = [];

      const payload = {
        customer_id: this.form.customer_id,
        status: this.form.status,
        items: this.form.items.map(l => ({
          psu_brand: l.psu_brand,
          cable_type: l.cable_type,
          colour_variant: l.colour_variant || null,
          qty: l.qty,
          wire_length_cm: l.wire_length_cm || null,
          sleeve_length_cm: l.sleeve_length_cm || null,
          unit_price: l.unit_price || null
        }))
      };

      axios.put(`/api/thread-orders/${this.$route.params.id}`, payload)
        .then(() => {
          Swal.fire({ title: 'Success!', text: 'Thread order updated successfully', icon: 'success', timer: 1500, showConfirmButton: false })
            .then(() => this.$router.push('/thread-orders'));
        })
        .catch(error => {
          if (error.response && error.response.status === 422) {
            const validationErrors = error.response.data.errors;
            for (const field in validationErrors) {
              this.errors.push(`${field}: ${validationErrors[field].join(', ')}`);
            }
          } else {
            this.errors.push(error.response?.data?.message || 'Failed to update thread order');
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
.line-items-table th { font-weight: 600; color: #495057; font-size: 0.85rem; }
.bom-row td { border-top: none; }
</style>
