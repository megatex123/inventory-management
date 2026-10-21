<template>
  <div class="container my-5">
        <div class="card shadow-sm form-card">
          <div class="card-body">
            <div class="text-center mb-4">
                <h2>Edit Consultation</h2>
            </div>
            <form @submit.prevent="submitMeeting" enctype="multipart/form-data">
            <label>Customer</label>
            <select v-model="form.customer_id" class="form-control" required>
                <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                {{ customer.full_name }}
                </option>
            </select>

            <label class="mt-2">Meeting Title</label>
            <input type="text" v-model="form.title" class="form-control" required>

            <label class="mt-2">Meeting Date</label>
            <input type="date" v-model="form.meeting_date" class="form-control" required>

            <label class="mt-2">Meeting Notes</label>
            <textarea v-model="form.meeting_notes" class="form-control"></textarea>

            <label class="mt-2">Current Document</label>
            <div v-if="existingDocument" class="mb-2">
                <a :href="`/storage/${existingDocument}`" target="_blank" class="text-primary">
                    View uploaded document
                </a>
                <small class="text-muted d-block">{{ existingDocument.split('/').pop() }}</small>
            </div>

            <label class="mt-2">Upload New Document</label>
            <input type="file" @change="handleFileUpload" class="form-control">
            <small class="text-success d-block mt-1" v-if="form.document">Uploaded: {{ form.document.name }}</small>
            <small class="text-muted d-block mt-1" v-else-if="existingDocument">Choosing a file here will replace the current document</small>

            <button class="btn btn-success mt-3" :disabled="loading">
                {{ loading ? 'Updating...' : 'Update' }}
            </button>
            <router-link :to="`/meeting/view/${$route.params.id}`" class="btn btn-secondary mt-3 ml-2">Back</router-link>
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
      customers: [],
      existingDocument: null,
      form: { customer_id: '', title: '', meeting_date: '', meeting_notes: '', document: null },
      loading: false,
      id: this.$route.params.id,
    };
  },
  mounted() {
    axios.get('/api/customer/all').then(res => {
        this.customers = res.data;
        console.log(this.customers);
    });
    axios.get(`/api/meetings/${this.id}`).then(res => {
        this.form.customer_id = res.data.customer.id;
        this.form.title = res.data.title;
        this.form.meeting_date = res.data.meeting_date;
        this.form.meeting_notes = res.data.meeting_notes;
        this.existingDocument = res.data.document; // 👈 HERE
    });
  },
  methods: {
    handleFileUpload(event) {
      this.form.document = event.target.files[0];
    },
    submitMeeting() {
      this.loading = true;
      let formData = new FormData();
      formData.append('customer_id', this.form.customer_id);
      formData.append('title', this.form.title);
      formData.append('meeting_date', this.form.meeting_date);
      formData.append('meeting_notes', this.form.meeting_notes);
      if (this.form.document) formData.append('document', this.form.document);

      axios.post(`/api/meetings/${this.id}?_method=PUT`, formData)
        .then(() => this.$router.push('/meeting'))
        .finally(() => this.loading = false);
    },
  },
};
</script>
