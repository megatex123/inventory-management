<template>
  <div class="row justify-content-center">
    <div class="card">
      <div class="card-header py-3">
        <h2 class="mb-1 font-weight-bold text-primary">Finance Log</h2>
      </div>

      <div class="card-body">
        <div class="row mb-4">
          <div class="col-md-4 mb-3">
            <div class="card border-left-success shadow-sm h-100 py-2">
              <div class="card-body">
                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Current Balance</div>
                <div class="h5 mb-0 font-weight-bold text-gray-800">RM{{ stats.balance.toFixed(2) }}</div>
              </div>
            </div>
          </div>
          <div class="col-md-4 mb-3">
            <div class="card border-left-primary shadow-sm h-100 py-2">
              <div class="card-body">
                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total In</div>
                <div class="h5 mb-0 font-weight-bold text-gray-800">RM{{ stats.total_in.toFixed(2) }}</div>
              </div>
            </div>
          </div>
          <div class="col-md-4 mb-3">
            <div class="card border-left-danger shadow-sm h-100 py-2">
              <div class="card-body">
                <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Total Out</div>
                <div class="h5 mb-0 font-weight-bold text-gray-800">RM{{ stats.total_out.toFixed(2) }}</div>
              </div>
            </div>
          </div>
        </div>

        <div v-if="loading" class="text-center py-5">
          <div class="spinner-border text-primary" role="status"></div>
        </div>

        <div v-else class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="thead-light">
              <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Description</th>
                <th class="text-right">In (RM)</th>
                <th class="text-right">Out (RM)</th>
                <th class="text-right">Previous</th>
                <th class="text-right">Balance</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!logs.length">
                <td colspan="7" class="text-center text-muted py-4">No finance activity yet.</td>
              </tr>
              <tr v-for="log in logs" :key="log.id">
                <td>{{ formatDate(log.date) }}</td>
                <td><span class="badge" :class="typeBadgeClass(log.type)">{{ typeLabel(log.type) }}</span></td>
                <td>{{ log.description || '-' }}</td>
                <td class="text-right text-success">{{ log.direction === 'in' ? parseFloat(log.amount).toFixed(2) : '' }}</td>
                <td class="text-right text-danger">{{ log.direction === 'out' ? parseFloat(log.amount).toFixed(2) : '' }}</td>
                <td class="text-right text-muted">{{ parseFloat(log.previous_balance).toFixed(2) }}</td>
                <td class="text-right font-weight-bold">{{ parseFloat(log.new_balance).toFixed(2) }}</td>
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

export default {
  data() {
    return {
      logs: [],
      stats: { balance: 0, total_in: 0, total_out: 0 },
      loading: true,
    };
  },
  mounted() {
    this.fetchLogs();
    this.fetchStats();
  },
  methods: {
    fetchLogs() {
      this.loading = true;
      axios.get('/api/finance-logs', { params: { per_page: 50 } })
        .then(res => { this.logs = res.data.data || []; })
        .finally(() => this.loading = false);
    },
    fetchStats() {
      axios.get('/api/finance-logs/statistics')
        .then(res => { this.stats = res.data.data; });
    },
    typeLabel(type) {
      return {
        order_payment: 'QuiviCraft Payment',
        supplier_purchase: 'Supplier Purchase',
        refund: 'Refund',
      }[type] || type;
    },
    typeBadgeClass(type) {
      return {
        order_payment: 'badge-success',
        supplier_purchase: 'badge-warning',
        refund: 'badge-danger',
      }[type] || 'badge-secondary';
    },
    formatDate(value) {
      if (!value) return '-';
      return new Date(value).toLocaleString();
    },
  },
};
</script>
