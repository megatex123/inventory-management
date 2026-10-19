<template>
  <div class="container my-5">
    <div class="card shadow-sm form-card">
      <div class="card-body">
        <div class="text-center mb-4">
          <h2>Create Draft Case</h2>
        </div>

        <div v-if="!loadingUatMeetings && !uatMeetings.length" class="alert alert-warning">
          No approved UAT Meetings available. A UAT Meeting must have customer approval before a Draft Case can be created from it.
        </div>

        <form v-else @submit.prevent="submit">
          <div class="form-group">
            <label>Approved UAT Meeting</label>
            <select v-model="form.uat_meeting_id" class="form-control" required>
              <option value="" disabled>Select an approved UAT Meeting</option>
              <option v-for="uat in uatMeetings" :key="uat.id" :value="uat.id">
                {{ uat.uat_id }} - {{ uat.meeting && uat.meeting.customer ? uat.meeting.customer.full_name : '' }}
              </option>
            </select>
          </div>

          <div class="form-group">
            <label class="mt-2">Notes</label>
            <textarea v-model="form.notes" class="form-control"></textarea>
          </div>

          <button class="btn btn-success mt-3" :disabled="loading">
            {{ loading ? 'Saving...' : 'Save' }}
          </button>
          <router-link to="/draft-case" class="btn btn-secondary mt-3 ml-2">Back</router-link>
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
      uatMeetings: [],
      loadingUatMeetings: true,
      form: { uat_meeting_id: '', notes: '' },
      loading: false,
    };
  },
  mounted() {
    axios.get('/api/uat-meeting', { params: { customerApproval: 'approved', per_page: 100 } })
      .then(res => {
        this.uatMeetings = res.data.data || [];
        if (this.$route.query.uat_meeting_id) {
          const id = Number(this.$route.query.uat_meeting_id);
          if (this.uatMeetings.some(u => u.id === id)) {
            this.form.uat_meeting_id = id;
          }
        }
      })
      .finally(() => this.loadingUatMeetings = false);
  },
  methods: {
    submit() {
      this.loading = true;
      axios.post('/api/draft-case', this.form)
        .then(() => this.$router.push('/draft-case'))
        .catch(err => {
          alert(err.response && err.response.data && err.response.data.message ? err.response.data.message : 'Failed to create draft case');
        })
        .finally(() => this.loading = false);
    },
  },
};
</script>
