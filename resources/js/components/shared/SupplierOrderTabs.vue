<template>
  <ul class="nav nav-pills supplier-order-tabs mb-3" v-if="orderId || supplierId">
    <li class="nav-item">
      <button type="button" class="nav-link" :class="{ active: activeTab === 'order' }" @click="goToOrder">
        Supplier Order
      </button>
    </li>
    <li class="nav-item">
      <button type="button" class="nav-link" :class="{ active: activeTab === 'inventory' }" :disabled="!supplierId" @click="$router.push(`/master-sku/create?supplier_id=${supplierId}&main_order_id=${orderId || ''}`)">
        Inventory
      </button>
    </li>
    <li class="nav-item">
      <button type="button" class="nav-link" :class="{ active: activeTab === 'movement' }" :disabled="!supplierId" @click="$router.push(`/inventory-movements/create?supplier_id=${supplierId}&main_order_id=${orderId || ''}`)">
        Movement
      </button>
    </li>
  </ul>
</template>

<script>
export default {
  props: {
    orderId: { type: [Number, String], default: null },
    supplierId: { type: [Number, String], default: null },
    // 'order' | 'inventory' | 'movement'
    activeTab: { type: String, required: true },
  },
  methods: {
    goToOrder() {
      if (this.orderId) {
        this.$router.push(`/supplier-orders/view/${this.orderId}`);
      } else if (this.supplierId) {
        this.$router.push(`/supplier-orders?supplier_id=${this.supplierId}`);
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
