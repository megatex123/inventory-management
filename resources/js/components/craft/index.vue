<template>
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header py-3">
          <h2 class="mb-0 font-weight-bold text-primary">QuiviCraft Fee</h2>
        </div>
        <div class="card-body">
          <p class="text-muted">
            QuiviCraft doesn't have separate build types anymore -- every build is charged the same
            flat building fee, regardless of tier.
          </p>

          <div v-if="loading" class="text-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
          </div>

          <div v-else class="d-flex align-items-center">
            <template v-if="!editing">
              <h3 class="mb-0 mr-3 text-success font-weight-bold">RM {{ formatNumber(fee) }}</h3>
              <button class="btn btn-primary btn-sm" @click="startEdit">
                <i class="fas fa-edit mr-1"></i>Edit
              </button>
            </template>

            <template v-else>
              <div class="input-group" style="max-width: 260px;">
                <div class="input-group-prepend">
                  <span class="input-group-text">RM</span>
                </div>
                <input
                  type="number"
                  step="0.01"
                  min="0"
                  v-model.number="form.fee"
                  class="form-control"
                >
              </div>
              <button class="btn btn-success btn-sm ml-2" :disabled="saving" @click="save">
                <i class="fas fa-check mr-1"></i>{{ saving ? 'Saving...' : 'Save' }}
              </button>
              <button class="btn btn-secondary btn-sm ml-2" :disabled="saving" @click="cancelEdit">
                Cancel
              </button>
            </template>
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
      fee: 0,
      form: { fee: 0 },
      loading: true,
      editing: false,
      saving: false,
    };
  },
  mounted() {
    this.fetchFee();
  },
  methods: {
    fetchFee() {
      this.loading = true;
      axios.get('/api/craft/current-fee')
        .then(res => { this.fee = res.data.fee; })
        .finally(() => this.loading = false);
    },
    startEdit() {
      this.form.fee = this.fee;
      this.editing = true;
    },
    cancelEdit() {
      this.editing = false;
    },
    save() {
      this.saving = true;
      axios.put('/api/craft/fee', { fee: this.form.fee })
        .then(res => {
          this.fee = res.data.fee;
          this.editing = false;
          Swal.fire({ title: 'Saved!', text: 'QuiviCraft fee updated.', icon: 'success', timer: 1500, showConfirmButton: false });
        })
        .catch(() => {
          Swal.fire('Error', 'Failed to update the fee.', 'error');
        })
        .finally(() => this.saving = false);
    },
    formatNumber(value) {
      return Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    },
  },
};
</script>
