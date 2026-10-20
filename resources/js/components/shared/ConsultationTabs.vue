<template>
  <ul class="nav nav-pills consultation-tabs mb-3" v-if="meetingId">
    <li class="nav-item">
      <button type="button" class="nav-link" :class="{ active: activeTab === 'consultation' }" :disabled="navigating" @click="$router.push(`/meeting/view/${meetingId}`)">
        Consultation
      </button>
    </li>
    <li class="nav-item">
      <button type="button" class="nav-link" :class="{ active: activeTab === 'guideline' }" :disabled="navigating" @click="goToGuideline">
        Guideline
      </button>
    </li>
    <li class="nav-item" v-for="(uat, idx) in uatMeetings" :key="uat.id">
      <button
        type="button"
        class="nav-link"
        :class="{ active: activeTab === 'uat' && activeUatId === uat.id }"
        :disabled="navigating"
        @click="$router.push(`/uat-meeting/edit/${uat.id}`)"
      >
        {{ idx === 0 ? 'UAT' : `UAT ${idx + 1}` }}
      </button>
    </li>
    <li class="nav-item">
      <button type="button" class="nav-link add-tab" :disabled="navigating" title="Add UAT" @click="$router.push(`/uat-meeting/create?meeting_id=${meetingId}`)">
        <i class="fas fa-plus"></i>
      </button>
    </li>
  </ul>
</template>

<script>
import axios from 'axios';

export default {
  props: {
    meetingId: { type: [Number, String], default: null },
    // 'consultation' | 'guideline' | 'uat'
    activeTab: { type: String, required: true },
    // When activeTab === 'uat', the id of the UAT currently being viewed/edited.
    activeUatId: { type: [Number, String], default: null },
  },
  data() {
    return {
      meetingDetailsId: null,
      uatMeetings: [],
      navigating: false,
    };
  },
  watch: {
    meetingId: {
      immediate: true,
      handler(id) {
        if (id) this.fetchRelated(id);
      },
    },
  },
  methods: {
    fetchRelated(id) {
      axios.get('/api/meeting-details', { params: { meetingId: id, per_page: 1 } })
        .then(res => {
          const existing = (res.data.data || [])[0];
          this.meetingDetailsId = existing ? existing.id : null;
        });

      axios.get('/api/uat-meeting', { params: { meetingId: id, per_page: 100 } })
        .then(res => {
          // API default-sorts newest first; tabs read better oldest-first.
          this.uatMeetings = (res.data.data || []).slice().reverse();
        });
    },
    goToGuideline() {
      this.navigating = true;
      if (this.meetingDetailsId) {
        this.$router.push(`/meeting-details/edit/${this.meetingDetailsId}`);
      } else {
        this.$router.push(`/meeting-details/create?meeting_id=${this.meetingId}`);
      }
    },
  },
};
</script>

<style scoped>
.consultation-tabs .nav-link {
  border: 1px solid #d1d3e2;
  border-radius: 999px;
  padding: 0.35rem 1rem;
  font-size: 0.85rem;
  font-weight: 600;
  color: #4e73df;
  background: #fff;
  margin-right: 0.4rem;
}
.consultation-tabs .nav-link.active {
  background: #4e73df;
  color: #fff;
  border-color: #4e73df;
}
.consultation-tabs .nav-link.add-tab {
  color: #1cc88a;
  border-color: #1cc88a;
  border-style: dashed;
}
.consultation-tabs .nav-link:disabled {
  opacity: 0.6;
}
</style>
