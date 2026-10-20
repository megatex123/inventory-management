<template>
  <ul class="nav nav-pills order-module-tabs mb-3" v-if="orderId">
    <li class="nav-item" v-for="mod in modules" :key="mod.key">
      <button
        type="button"
        class="nav-link"
        :class="{ active: mod.key === activeModule }"
        :disabled="navigating"
        @click="goToModule(mod)"
      >
        {{ mod.label }}
      </button>
    </li>
  </ul>
</template>

<script>
import axios from 'axios';

const MODULE_CONFIG = {
  quiviserve: { relation: 'serve_data', editBase: '/serve-data/edit/', createBase: '/serve-data/create' },
  quivicare: { relation: 'care_data', editBase: '/care-data/edit/', createBase: '/care-data/create' },
  quivithread: { relation: 'thread_orders', editBase: '/thread-orders/edit/', createBase: '/thread-orders/create' },
  quiviplus: { relation: 'plus_orders', editBase: '/plus-orders/edit/', createBase: '/plus-orders/create' },
  quivimerch: { relation: 'merch_orders', editBase: '/merch-orders/edit/', createBase: '/merch-orders/create' },
};

export default {
  props: {
    orderId: { type: [Number, String], default: null },
    // 'quivicraft' | 'quiviserve' | 'quivicare' | 'quivithread' | 'quiviplus' | 'quivimerch'
    activeModule: { type: String, required: true },
  },
  data() {
    return {
      order: null,
      navigating: false,
      modules: [
        { key: 'quivicraft', label: 'QuiviCraft' },
        { key: 'quiviserve', label: 'QuiviServe' },
        { key: 'quivicare', label: 'QuiviCare' },
        { key: 'quivithread', label: 'QuiviThread' },
        { key: 'quiviplus', label: 'QuiviPlus' },
        { key: 'quivimerch', label: 'QuiviMerch' },
      ],
    };
  },
  watch: {
    orderId: {
      immediate: true,
      handler(id) {
        if (id) {
          axios.get('/api/orders/details/' + id).then(res => { this.order = res.data.order; });
        }
      },
    },
  },
  methods: {
    goToModule(mod) {
      if (mod.key === 'quivicraft') {
        if (this.activeModule !== 'quivicraft') this.$router.push(`/order/view/${this.orderId}`);
        return;
      }
      if (!this.order) return;

      const config = MODULE_CONFIG[mod.key];
      this.navigating = true;
      const existing = (this.order[config.relation] || [])[0];
      if (existing) {
        this.$router.push(`${config.editBase}${existing.id}`);
      } else {
        this.$router.push(`${config.createBase}?order_id=${this.orderId}`);
      }
      this.navigating = false;
    },
  },
};
</script>

<style scoped>
.order-module-tabs {
  flex-wrap: wrap;
  gap: 0.4rem;
}
.order-module-tabs .nav-link {
  border: 1px solid #d1d3e2;
  border-radius: 999px;
  padding: 0.35rem 1rem;
  font-size: 0.85rem;
  font-weight: 600;
  color: #4e73df;
  background: #fff;
}
.order-module-tabs .nav-link.active {
  background: #4e73df;
  color: #fff;
  border-color: #4e73df;
}
.order-module-tabs .nav-link:disabled {
  opacity: 0.6;
}
</style>
