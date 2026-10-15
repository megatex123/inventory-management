<template>
  <div class="container my-5">
    <div class="card shadow-sm form-card">
      <div class="card-body">
        <div class="text-center mb-4">
          <h2>Create Build Proposal</h2>
        </div>
        <form @submit.prevent="submit">
          <div class="form-group">
            <label>Draft Case</label>
            <select v-model="form.draft_case_id" class="form-control" required>
              <option value="" disabled>Select a draft case</option>
              <option v-for="draftCase in draftCases" :key="draftCase.id" :value="draftCase.id">
                {{ draftCase.draft_case_id }}
              </option>
            </select>
          </div>

          <div class="form-group">
            <label class="mt-2">Valid Until</label>
            <input type="date" v-model="form.valid_date" class="form-control">
          </div>

          <div class="form-group">
            <label class="mt-2">Build (parts / spec summary)</label>
            <textarea v-model="form.build" class="form-control" rows="5"></textarea>
          </div>

          <div class="form-group">
            <label class="mt-2">Price (RM)</label>
            <input type="number" step="0.01" min="0" v-model="form.price" class="form-control">
          </div>

          <button class="btn btn-success mt-3" :disabled="loading">
            {{ loading ? 'Saving...' : 'Save' }}
          </button>
          <router-link to="/build-proposal" class="btn btn-secondary mt-3 ml-2">Back</router-link>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  data() {
    return {
      draftCases: [],
      form: { draft_case_id: '', valid_date: '', build: '', price: '' },
      loading: false,
    };
  },
  mounted() {
    axios.get('/api/draft-case', { params: { per_page: 100 } }).then(res => {
      this.draftCases = res.data.data || [];
      if (this.$route.query.draft_case_id) {
        const id = Number(this.$route.query.draft_case_id);
        if (this.draftCases.some(dc => dc.id === id)) {
          this.form.draft_case_id = id;
        }
      }
    });
  },
  methods: {
    submit() {
      this.loading = true;
      axios.post('/api/build-proposal', this.form)
        .then(() => this.$router.push('/build-proposal'))
        .finally(() => this.loading = false);
    },
  },
};
</script>
