<template>
  <div class="row justify-content-center">
    <div class="card">
      <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h2 class="mb-1 font-weight-bold text-primary">Draft Case List</h2>
        <router-link to="/draft-case/create" class="btn btn-primary m-0">
          Create Draft Case
        </router-link>
      </div>

      <div class="card-body">
        <div v-if="$route.query.meeting_id" class="alert alert-light border d-flex justify-content-between align-items-center">
          <span>Filtered by consultation</span>
          <router-link to="/draft-case" class="btn btn-sm btn-outline-secondary">Clear filter</router-link>
        </div>

        <div v-if="loading" class="text-center py-5">
          <div class="spinner-border text-primary" role="status"></div>
        </div>

        <div v-else class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="thead-light">
              <tr>
                <th>Draft Case ID</th>
                <th>Customer</th>
                <th>UAT Meeting</th>
                <th>Status</th>
                <th>Notes</th>
                <th>Created</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!draftCases.length">
                <td colspan="7" class="text-center text-muted py-4">No draft cases found.</td>
              </tr>
              <tr v-for="draftCase in draftCases" :key="draftCase.id">
                <td>{{ draftCase.draft_case_id }}</td>
                <td>{{ customerName(draftCase) }}</td>
                <td>{{ draftCase.uat_meeting ? draftCase.uat_meeting.uat_id : '-' }}</td>
                <td>
                  <span class="badge" :class="statusBadgeClass(draftCase.status)">{{ draftCase.status }}</span>
                </td>
                <td>{{ draftCase.notes || '-' }}</td>
                <td>{{ formatDate(draftCase.created_at) }}</td>
                <td>
                  <router-link :to="`/build-proposal/create?draft_case_id=${draftCase.id}`" class="btn btn-sm btn-success">
                    Create Proposal
                  </router-link>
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

export default {
  data() {
    return {
      draftCases: [],
      loading: true,
    };
  },
  mounted() {
    this.fetchDraftCases();
  },
  methods: {
    fetchDraftCases() {
      this.loading = true;
      axios.get('/api/draft-case', { params: { meeting_id: this.$route.query.meeting_id } })
        .then(res => {
          this.draftCases = res.data.data || [];
        })
        .finally(() => this.loading = false);
    },
    customerName(draftCase) {
      const uatMeeting = draftCase.uat_meeting;
      const customer = uatMeeting && uatMeeting.meeting ? uatMeeting.meeting.customer : null;
      return customer ? customer.full_name : '-';
    },
    statusBadgeClass(status) {
      return {
        draft: 'badge-secondary',
        proposed: 'badge-info',
        cancelled: 'badge-danger',
      }[status] || 'badge-light';
    },
    formatDate(value) {
      if (!value) return '-';
      return new Date(value).toLocaleDateString();
    },
  },
};
</script>
