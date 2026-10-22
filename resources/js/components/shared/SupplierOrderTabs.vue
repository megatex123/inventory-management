<template>
  <ul class="nav nav-pills supplier-order-tabs mb-3" v-if="orderId || supplierId">
    <li class="nav-item">
      <button type="button" class="nav-link" :class="{ active: activeTab === 'order' }" @click="goToOrder">
        Supplier Order
      </button>
    </li>
    <li class="nav-item">
      <button type="button" class="nav-link" :class="{ active: activeTab === 'inventory' }" :disabled="!supplierId || navigating" @click="goToInventory">
        Inventory
      </button>
    </li>
    <li class="nav-item">
      <button type="button" class="nav-link" :class="{ active: activeTab === 'movement' }" :disabled="!supplierId || navigating" @click="goToMovement">
        Movement
      </button>
    </li>
  </ul>
</template>

<script>
import axios from 'axios';

export default {
  props: {
    orderId: { type: [Number, String], default: null },
    supplierId: { type: [Number, String], default: null },
    // 'order' | 'inventory' | 'movement'
    activeTab: { type: String, required: true },
  },
  data() {
    return { navigating: false };
  },
  methods: {
    goToOrder() {
      if (this.orderId) {
        this.$router.push(`/supplier-orders/view/${this.orderId}`);
      } else if (this.supplierId) {
        this.$router.push(`/supplier-orders?supplier_id=${this.supplierId}`);
      }
    },
    // Same "open existing if found, else go to its create form pre-filled"
    // pattern as OrderModuleTabs/ConsultationTabs -- an empty filtered list
    // isn't a useful landing page, so skip straight to create when there's
    // nothing yet for this supplier.
    async goToInventory() {
      this.navigating = true;
      try {
        const res = await axios.get('/api/master-sku', { params: { supplier_id: this.supplierId, per_page: 1 } });
        const qs = `supplier_id=${this.supplierId}&main_order_id=${this.orderId || ''}`;
        if (res.data.meta && res.data.meta.total > 0) {
          this.$router.push(`/master-sku?${qs}`);
        } else {
          this.$router.push(`/master-sku/create?${qs}`);
        }
      } finally {
        this.navigating = false;
      }
    },
    async goToMovement() {
      this.navigating = true;
      try {
        const res = await axios.get('/api/inventory-movements', { params: { supplier_id: this.supplierId, per_page: 1 } });
        const qs = `supplier_id=${this.supplierId}&main_order_id=${this.orderId || ''}`;
        if (res.data.meta && res.data.meta.total > 0) {
          this.$router.push(`/inventory-movements?${qs}`);
        } else {
          this.$router.push(`/inventory-movements/create?${qs}`);
        }
      } finally {
        this.navigating = false;
      }
    },
  },
};
</script>

<style scoped>
.supplier-order-tabs .nav-link {
  border: 1px solid #d1d3e2;
  border-radius: 999px;
  padding: 0.35rem 1rem;
  font-size: 0.85rem;
  font-weight: 600;
  color: #4e73df;
  background: #fff;
  margin-right: 0.4rem;
}
.supplier-order-tabs .nav-link.active {
  background: #4e73df;
  color: #fff;
  border-color: #4e73df;
}
.supplier-order-tabs .nav-link:disabled {
  opacity: 0.6;
}
</style>
