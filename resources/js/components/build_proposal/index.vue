<template>
  <div class="row justify-content-center">
    <div class="card">
      <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h2 class="mb-1 font-weight-bold text-primary">Build Proposal List</h2>
        <router-link to="/build-proposal/create" class="btn btn-primary m-0">
          Create Build Proposal
        </router-link>
      </div>

      <div v-if="$route.query.draft_case_id" class="alert alert-light border d-flex justify-content-between align-items-center mx-3 mt-3 mb-0">
        <span>Filtered by draft case</span>
        <router-link to="/build-proposal" class="btn btn-sm btn-outline-secondary">Clear filter</router-link>
      </div>

      <div class="card-body">
        <div v-if="loading" class="text-center py-5">
          <div class="spinner-border text-primary" role="status"></div>
        </div>

        <div v-else class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="thead-light">
              <tr>
                <th>Build Proposal ID</th>
                <th>Draft Case</th>
                <th>Customer</th>
                <th>Status</th>
                <th>Valid Date</th>
                <th>Price (RM)</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!buildProposals.length">
                <td colspan="7" class="text-center text-muted py-4">No build proposals found.</td>
              </tr>
              <tr v-for="proposal in buildProposals" :key="proposal.id">
                <td>{{ proposal.build_proposal_id }}</td>
                <td>{{ proposal.draft_case ? proposal.draft_case.draft_case_id : '-' }}</td>
                <td>{{ customerName(proposal) }}</td>
                <td>
                  <span class="badge" :class="statusBadgeClass(proposal.status)">{{ proposal.status }}</span>
                </td>
                <td>{{ proposal.valid_date || '-' }}</td>
                <td>{{ proposal.price || '-' }}</td>
                <td>
                  <div v-if="proposal.status === 'pending'" class="btn-group">
                    <button class="btn btn-sm btn-success" :disabled="actingId === proposal.id" @click="approve(proposal, true)">Approve</button>
                    <button class="btn btn-sm btn-danger" :disabled="actingId === proposal.id" @click="approve(proposal, false)">Reject</button>
                  </div>
                  <router-link
                    v-else-if="proposal.status === 'approved' && proposal.orders && proposal.orders.length"
                    :to="`/order/view/${proposal.orders[0].id}`"
                    class="btn btn-sm btn-outline-primary"
                  >
                    View Order
                  </router-link>
                  <router-link
                    v-else-if="proposal.status === 'approved'"
                    :to="`/pos?build_proposal_id=${proposal.id}`"
                    class="btn btn-sm btn-primary"
                  >
                    Create QuiviCraft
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
      buildProposals: [],
      loading: true,
      actingId: null,
    };
  },
  mounted() {
    this.fetchBuildProposals();
  },
  methods: {
    fetchBuildProposals() {
      this.loading = true;
      axios.get('/api/build-proposal', { params: { draft_case_id: this.$route.query.draft_case_id } })
        .then(res => {
          this.buildProposals = res.data.data || [];
        })
        .finally(() => this.loading = false);
    },
    customerName(proposal) {
      const uatMeeting = proposal.draft_case ? proposal.draft_case.uat_meeting : null;
      const customer = uatMeeting && uatMeeting.meeting ? uatMeeting.meeting.customer : null;
      return customer ? customer.full_name : '-';
    },
    approve(proposal, approve) {
      this.actingId = proposal.id;
      axios.put(`/api/build-proposal/${proposal.id}/approve`, { approve })
        .then(() => this.fetchBuildProposals())
        .finally(() => this.actingId = null);
    },
    statusBadgeClass(status) {
      return {
        pending: 'badge-secondary',
        approved: 'badge-success',
        rejected: 'badge-danger',
      }[status] || 'badge-light';
    },
  },
};
</script>
