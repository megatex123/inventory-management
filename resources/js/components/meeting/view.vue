<template>
  <div class="container my-5">
    <ul class="nav nav-pills module-tabs mb-3" v-if="!loading">
      <li class="nav-item">
        <button type="button" class="nav-link active" disabled>Consultation</button>
      </li>
      <li class="nav-item">
        <button type="button" class="nav-link" :disabled="navigating" @click="goToGuideline">Guideline</button>
      </li>
      <li class="nav-item" v-for="(uat, idx) in uatMeetings" :key="uat.id">
        <button type="button" class="nav-link" :disabled="navigating" @click="$router.push(`/uat-meeting/edit/${uat.id}`)">
          {{ idx === 0 ? 'UAT' : `UAT ${idx + 1}` }}
        </button>
      </li>
      <li class="nav-item">
        <button type="button" class="nav-link add-tab" :disabled="navigating" title="Add UAT" @click="goToCreateUat">
          <i class="fas fa-plus"></i>
        </button>
      </li>
    </ul>

    <div class="card shadow-sm form-card">
      <div class="card-body">
        <div class="text-center mb-4">
          <h2>Consultation Details</h2>
        </div>

        <div v-if="loading" class="text-center py-5">
          <div class="spinner-border text-primary" role="status"></div>
        </div>

        <dl v-else class="row">
          <dt class="col-sm-4">Meeting ID</dt>
          <dd class="col-sm-8">{{ meeting.meeting_id }}</dd>

          <dt class="col-sm-4">Customer</dt>
          <dd class="col-sm-8">{{ meeting.customer ? meeting.customer.full_name : '-' }}</dd>

          <dt class="col-sm-4">Title</dt>
          <dd class="col-sm-8">{{ meeting.title }}</dd>

          <dt class="col-sm-4">Date</dt>
          <dd class="col-sm-8">{{ meeting.meeting_date }}</dd>

          <dt class="col-sm-4">Notes</dt>
          <dd class="col-sm-8">{{ meeting.meeting_notes || '-' }}</dd>

          <dt class="col-sm-4">Document</dt>
          <dd class="col-sm-8">
            <a v-if="meeting.document" :href="`/storage/${meeting.document}`" target="_blank">
              <i class="fas fa-file-alt mr-1"></i>View Document
            </a>
            <span v-else class="text-muted">No document</span>
          </dd>
        </dl>

        <router-link to="/meeting" class="btn btn-secondary mt-3">Back</router-link>
        <router-link :to="`/meeting/edit/${id}`" class="btn btn-primary mt-3 ml-2">Edit</router-link>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  data() {
    return {
      meeting: {},
      meetingDetailsId: null,
      uatMeetings: [],
      loading: true,
      navigating: false,
      id: this.$route.params.id,
    };
  },
  mounted() {
    axios.get(`/api/meetings/${this.id}`)
      .then(res => { this.meeting = res.data; })
      .finally(() => this.loading = false);

    axios.get('/api/meeting-details', { params: { meetingId: this.id, per_page: 1 } })
      .then(res => {
        const existing = (res.data.data || [])[0];
        this.meetingDetailsId = existing ? existing.id : null;
      });

    axios.get('/api/uat-meeting', { params: { meetingId: this.id, per_page: 100 } })
      .then(res => {
        // API default-sorts newest first; tabs read better oldest-first
        // (UAT, UAT 2, UAT 3 in the order they were actually created).
        this.uatMeetings = (res.data.data || []).slice().reverse();
      });
  },
  methods: {
    goToGuideline() {
      this.navigating = true;
      if (this.meetingDetailsId) {
        this.$router.push(`/meeting-details/edit/${this.meetingDetailsId}`);
      } else {
        this.$router.push(`/meeting-details/create?meeting_id=${this.id}`);
      }
    },
    goToCreateUat() {
      this.navigating = true;
      this.$router.push(`/uat-meeting/create?meeting_id=${this.id}`);
    },
  },
};
</script>

<style scoped>
.module-tabs .nav-link {
  border: 1px solid #d1d3e2;
  border-radius: 999px;
  padding: 0.35rem 1rem;
  font-size: 0.85rem;
  font-weight: 600;
  color: #4e73df;
  background: #fff;
  margin-right: 0.4rem;
}
.module-tabs .nav-link.active {
  background: #4e73df;
  color: #fff;
  border-color: #4e73df;
}
.module-tabs .nav-link.add-tab {
  color: #1cc88a;
  border-color: #1cc88a;
  border-style: dashed;
}
.module-tabs .nav-link:disabled {
  opacity: 0.6;
}
</style>
