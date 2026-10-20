<template>
  <div class="container my-5">
    <consultation-tabs :meeting-id="id" active-tab="consultation" />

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
import ConsultationTabs from '../shared/ConsultationTabs.vue';

export default {
  components: { ConsultationTabs },
  data() {
    return {
      meeting: {},
      loading: true,
      id: this.$route.params.id,
    };
  },
  mounted() {
    axios.get(`/api/meetings/${this.id}`)
      .then(res => { this.meeting = res.data; })
      .finally(() => this.loading = false);
  },
};
</script>
