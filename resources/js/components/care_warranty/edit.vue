<template>
  <div class="care-warranty-edit">
    <div class="page-header">
      <h2>Edit Care Warranty</h2>
      <router-link to="/care-warranty" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to List
      </router-link>
    </div>

    <div v-if="loading" class="text-center py-5">
      <div class="spinner-border text-primary" role="status">
        <span class="sr-only">Loading...</span>
      </div>
    </div>

    <div v-else class="card">
      <div class="card-body">
        <form @submit.prevent="updateWarranty">
          <div class="row">
            <div class="col-md-4">
              <div class="form-group">
                <label>Warranty ID <span class="text-danger">*</span></label>
                <input
                  type="text"
                  class="form-control"
                  v-model="form.care_warranty_id"
                  :class="{ 'is-invalid': errors.care_warranty_id }"
                  readonly
                  required
                >
                <div v-if="errors.care_warranty_id" class="invalid-feedback d-block">
                  {{ errors.care_warranty_id[0] }}
                </div>
              </div>
            </div>

            <!-- Care Data Search -->
            <div class="col-md-4 mb-3">
              <label class="form-label">Care Data <span class="text-danger">*</span></label>
              <div class="input-group">
                <input
                  v-model="searchQuery"
                  type="text"
                  class="form-control"
                  :class="{ 'is-invalid': errors.care_data_id }"
                  placeholder="Search by Care ID, Customer Name, etc."
                  @input="handleSearchInput"
                  @focus="onSearchFocus"
                  @blur="onSearchBlur"
                  @keydown.down="navigateDropdown('down')"
                  @keydown.up="navigateDropdown('up')"
                  @keydown.enter.prevent="selectHighlighted"
                  @keydown.esc="showDropdown = false"
                  :disabled="!!selectedCareData"
                  ref="searchInput"
                >
                <div class="input-group-append">
                  <button
                    class="btn btn-outline-secondary"
                    type="button"
                    @click="toggleDropdown"
                    :disabled="!!selectedCareData"
                    title="Toggle dropdown"
                  >
                    <i class="fas" :class="showDropdown ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                  </button>
                </div>
              </div>
              <div v-if="errors.care_data_id" class="invalid-feedback d-block">
                {{ errors.care_data_id[0] }}
              </div>

              <!-- Hidden input for care_data_id -->
              <input type="hidden" v-model="form.care_data_id">

              <!-- Search Results Dropdown -->
              <div v-if="showDropdown" class="search-dropdown mt-1" ref="dropdown">
                <div class="card shadow-sm">
                  <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                    <small class="text-muted">Search Results</small>
                    <span v-if="careDataResults.length > 0" class="badge badge-info">
                      {{ careDataResults.length }} found
                    </span>
                  </div>
                  <div class="card-body p-0">
                    <!-- Loading State -->
                    <div v-if="careDataLoading" class="text-center p-3">
                      <div class="spinner-border spinner-border-sm text-primary"></div>
                      <span class="ml-2">Searching...</span>
                    </div>

                    <!-- No Results -->
                    <div v-else-if="careDataResults.length === 0 && searchQuery" class="text-center p-3 text-muted">
                      <i class="fas fa-search fa-2x mb-2"></i>
                      <div>No results found for "{{ searchQuery }}"</div>
                    </div>

                    <!-- Empty State -->
                    <div v-else-if="careDataResults.length === 0 && !searchQuery" class="text-center p-3 text-muted">
                      <i class="fas fa-database fa-2x mb-2"></i>
                      <div>Type at least 2 characters to search</div>
                    </div>

                    <!-- Results -->
                    <div v-else class="list-group list-group-flush">
                      <button
                        type="button"
                        v-for="(item, index) in careDataResults"
                        :key="item.id"
                        class="list-group-item list-group-item-action text-left"
                        :class="{ 'active': highlightedIndex === index }"
                        @click="selectCareData(item)"
                        @mouseenter="highlightedIndex = index"
                        @mousedown.prevent
                      >
                        <div>
                          <div class="d-flex justify-content-between align-items-center">
                            <strong :class="{ 'text-white': highlightedIndex === index }">
                              Care ID: {{ item.care_id }}
                            </strong>
                            <span class="badge" :class="highlightedIndex === index ? 'badge-light' : 'badge-info'">
                              ID: {{ item.id }}
                            </span>
                          </div>
                          <div v-if="item.customer" class="small mt-1" :class="{ 'text-white': highlightedIndex === index }">
                            <div><i class="fas fa-user mr-1"></i> {{ item.customer.full_name }}</div>
                            <div v-if="item.customer.email"><i class="fas fa-envelope mr-1"></i> {{ item.customer.email }}</div>
                          </div>
                          <div v-if="item.order && item.order.invoice_id" class="small mt-1" :class="{ 'text-white': highlightedIndex === index }">
                            <i class="fas fa-file-invoice mr-1"></i> Invoice: {{ item.order.invoice_id }}
                          </div>
                        </div>
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <div class="form-group">
                <label>Invoice ID <span class="text-danger">*</span></label>
                <input
                  type="text"
                  class="form-control"
                  v-model="form.care_invoice_id"
                  :class="{ 'is-invalid': errors.care_invoice_id }"
                  required
                  readonly
                >
                <div v-if="errors.care_invoice_id" class="invalid-feedback d-block">
                  {{ errors.care_invoice_id[0] }}
                </div>
                <small v-if="autoPopulatedInvoice" class="form-text text-success">
                  <i class="fas fa-check-circle"></i> Auto-populated from order
                </small>
              </div>
            </div>
          </div>

          <!-- Customer Info Display -->
          <div class="row">
            <div class="col-md-6" v-if="selectedCareData && selectedCareData.customer">
              <div class="form-group">
                <label class="form-label">Customer Information</label>
                <div class="customer-info bg-light p-3 rounded">
                  <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-user text-primary mr-2"></i>
                    <strong>{{ selectedCareData.customer.full_name || 'N/A' }}</strong>
                  </div>
                  <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-envelope text-primary mr-2"></i>
                    <span>{{ selectedCareData.customer.email || 'N/A' }}</span>
                  </div>
                  <div class="d-flex align-items-center">
                    <i class="fas fa-phone text-primary mr-2"></i>
                    <span>{{ selectedCareData.customer.phone || 'N/A' }}</span>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-md-6" v-if="selectedCareData">
              <div class="form-group">
                <div class="alert alert-success">
                  <span v-if="selectedCareData && selectedCareData.care_id" class="ml-2 badge badge-light">
                    <i class="fas fa-check-circle mr-2"></i> Selected: <strong>{{ selectedCareData.care_id }}</strong>
                  </span>
                  <br>
                  <span v-if="selectedCareData.order && selectedCareData.order.invoice_id" class="ml-2 badge badge-light">
                    <i class="fas fa-file-invoice mr-1"></i> Invoice: {{ selectedCareData.order.invoice_id }}
                  </span>
                  <br>
                  <span v-if="selectedCareData.order && selectedCareData.order.order_id" class="ml-2 badge badge-light">
                    <i class="fas fa-box mr-1"></i> Order: {{ selectedCareData.order.order_id }}
                  </span>
                  <br>
                  <button type="button" class="btn btn-sm btn-outline-danger float-right" @click="clearCareData">
                    <i class="fas fa-times"></i> Change
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Status -->
          <div class="row">
            <div class="col-md-12 mb-3">
              <span class="badge badge-lg" :class="form.reset_status === '1' ? 'badge-secondary' : (form.date_start ? 'badge-success' : 'badge-warning')">
                {{ form.reset_status === '1' ? 'Retrieved / Done' : (form.date_start ? 'Active' : 'Not Started') }}
              </span>
              <span v-if="form.date_start && form.reset_status !== '1'" class="text-muted small ml-2">
                Product/item selection is locked once started.
              </span>
            </div>
          </div>

          <!-- Product Selection -->
          <div v-if="selectedCareData" class="row">
            <div class="col-md-12 mb-3">
              <label class="form-label">Item Name (Select Product from Order) <span class="text-danger">*</span></label>

              <!-- Loading State -->
              <div v-if="loadingProducts" class="text-center p-4">
                <div class="spinner-border text-primary"></div>
                <p class="mt-2">Loading products from order...</p>
              </div>

              <!-- Products Grid -->
              <div v-else>
                <!-- No Products Found -->
                <div v-if="orderProducts.length === 0" class="alert alert-warning">
                  <i class="fas fa-exclamation-triangle mr-2"></i>
                  <strong>No products found in this order</strong>
                  <p class="mt-2 mb-0 small">Order ID: {{ selectedCareData.order ? selectedCareData.order.order_id : 'N/A' }}</p>
                </div>

                <!-- Products Available -->
                <template v-else>
                  <div class="alert alert-info mb-3">
                    <i class="fas fa-info-circle mr-2"></i>
                    Please select a product from the order below ({{ orderProducts.filter(p => p.is_care == 1).length }} eligible product(s) found)
                  </div>

                  <div class="product-grid">
                    <div
                      v-for="product in orderProducts.filter(p => p.is_care == 1)"
                      :key="product.id"
                      class="product-card"
                      :class="{ 'selected': selectedProductId === product.pro_id, 'locked': isLocked }"
                      @click="!isLocked && selectProduct(product)"
                    >
                      <div class="product-card-body">
                        <!-- Product Header -->
                        <div class="d-flex justify-content-between align-items-start">
                          <strong class="product-name">{{ product.product_name || 'Unnamed Product' }}</strong>
                          <span class="badge" :class="selectedProductId === product.pro_id ? 'badge-success' : 'badge-primary'">
                            Qty: {{ product.pro_qty || 0 }}
                          </span>
                        </div>

                        <!-- Product Details -->
                        <div class="product-details mt-2">
                          <div v-if="product.product_code" class="small text-muted">
                            <i class="fas fa-barcode mr-1"></i> Code: {{ product.product_code }}
                          </div>
                          <div v-if="product.cat_id" class="small text-muted">
                            <i class="fas fa-tag mr-1"></i> Category ID: {{ product.cat_id }}
                          </div>
                          <div class="small text-muted">
                            <i class="fas fa-money-bill mr-1"></i> Price: {{ formatCurrency(product.pro_price) }}
                          </div>
                          <div class="small text-muted">
                            <i class="fas fa-cube mr-1"></i> Product ID: {{ product.pro_id }}
                          </div>
                          <div v-if="product.is_care !== undefined" class="small">
                            <span :class="product.is_care == 1 ? 'text-success' : 'text-muted'">
                              <i class="fas fa-heartbeat mr-1"></i> Care: {{ product.is_care == 1 ? 'Yes' : 'No' }}
                            </span>
                          </div>
                        </div>

                        <!-- Selected Indicator -->
                        <div v-if="selectedProductId === product.pro_id" class="selected-indicator">
                          <i class="fas fa-check-circle"></i> Selected
                        </div>
                      </div>
                    </div>
                  </div>
                </template>
              </div>
            </div>
          </div>

          <!-- Inventory QVCA ID Selection -->
          <div v-if="selectedProduct" class="row">
            <div class="col-md-12 mb-3">
              <label class="form-label">
                Inventory QVCA ID <span class="text-danger">*</span>
                <small class="text-muted ml-2">(Select from product warranties with same category)</small>
              </label>

              <!-- Loading State -->
              <div v-if="loadingWarranties" class="text-center p-4">
                <div class="spinner-border text-primary"></div>
                <p class="mt-2">Loading available warranties...</p>
              </div>

              <!-- No Warranties Found -->
              <div v-else-if="availableWarranties.length === 0" class="alert alert-warning">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <strong>No product warranties found for this category</strong>
                <p class="mt-2 mb-0">Category ID: {{ selectedProduct.cat_id }} ({{ getCategoryName(selectedProduct.cat_id) }})</p>
                <button @click="fetchAvailableWarranties(selectedProduct.cat_id)" class="btn btn-sm btn-warning mt-2">
                  <i class="fas fa-sync-alt"></i> Refresh
                </button>
              </div>

              <!-- Warranties Grid -->
              <template v-else>
                <div class="alert alert-info mb-3">
                  <i class="fas fa-info-circle mr-2"></i>
                  Please select a warranty from the list below ({{ availableWarranties.length }} available)
                </div>

                <!-- Warranty Search -->
                <div class="row mb-3">
                  <div class="col-md-6">
                    <input
                      type="text"
                      class="form-control"
                      v-model="warrantySearch"
                      placeholder="Search by warranty ID, serial no, product name..."
                      @input="filterWarranties"
                    >
                  </div>
                  <div class="col-md-6 text-right">
                    <span class="text-muted">Showing {{ filteredWarranties.length }} of {{ availableWarranties.length }}</span>
                  </div>
                </div>

                <div class="warranty-grid">
                  <div
                    v-for="warranty in filteredWarranties"
                    :key="warranty.id"
                    class="warranty-card"
                    :class="{ 'selected': selectedWarrantyId === warranty.id, 'locked': isLocked }"
                    @click="!isLocked && selectWarranty(warranty)"
                  >
                    <div class="warranty-card-body">
                      <!-- Warranty Header -->
                      <div class="d-flex justify-content-between align-items-start">
                        <strong class="warranty-id">{{ warranty.item_name || ('Warranty #' + warranty.id) }}</strong>
                        <span class="badge" :class="selectedWarrantyId === warranty.id ? 'badge-success' : 'badge-primary'">
                          ID: {{ warranty.id }}
                        </span>
                      </div>

                      <!-- Warranty Details -->
                      <div class="warranty-details mt-2">
                        <div v-if="warranty.inv_care" class="small">
                          <i class="fas fa-qrcode mr-1"></i>
                          <strong>Tag:</strong> {{ warranty.inv_care }}
                        </div>
                        <div v-if="warranty.serial_number" class="small">
                          <i class="fas fa-barcode mr-1"></i>
                          <strong>Serial No:</strong> {{ warranty.serial_number }}
                        </div>
                        <div class="small">
                          <i class="fas fa-tag mr-1"></i>
                          <strong>Category:</strong> {{ warranty.category_name }}
                        </div>
                        <div class="small text-muted">
                          <i class="fas fa-calendar mr-1"></i>
                          <strong>Created:</strong> {{ formatDate(warranty.created_at) }}
                        </div>
                      </div>

                      <!-- Selected Indicator -->
                      <div v-if="selectedWarrantyId === warranty.id" class="selected-indicator">
                        <i class="fas fa-check-circle"></i> Selected
                      </div>
                    </div>
                  </div>
                </div>
              </template>

              <input type="hidden" v-model="form.i_qvca_id">

              <div v-if="errors.i_qvca_id" class="invalid-feedback d-block">
                {{ errors.i_qvca_id[0] }}
              </div>
            </div>
          </div>

          <!-- Spare Item Fields -->
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Spare Item Name</label>
                <input
                  type="text"
                  class="form-control"
                  v-model="form.spare_item_name"
                  readonly
                >
                <small v-if="selectedWarranty" class="text-muted">
                  <i class="fas fa-info-circle"></i> Auto-filled from selected warranty
                </small>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label>Spare Category</label>
                <input
                  type="text"
                  class="form-control"
                  v-model="form.spare_category_name"
                  readonly
                >
                <small v-if="selectedWarranty" class="text-muted">
                  <i class="fas fa-info-circle"></i> Auto-filled from selected warranty
                </small>
                <select class="form-control" v-model="form.spare_category_id" style="display: none;">
                  <option v-for="category in categories" :key="category.id" :value="category.id">
                    {{ category.name }}
                  </option>
                </select>
              </div>
            </div>
          </div>

          <!-- Date Fields -->
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Date Start</label>
                <div v-if="form.date_start" class="form-control-plaintext bg-light p-2 rounded">{{ formatDate(form.date_start) }}</div>
                <button v-else type="button" class="btn btn-success btn-sm" :disabled="!form.id || starting" @click="startWarrantyNow">
                  <span v-if="starting" class="spinner-border spinner-border-sm mr-1"></span>
                  <i v-else class="fas fa-play mr-1"></i> Start Warranty
                </button>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label>Loan Date End</label>
                <div class="input-group">
                  <input
                    type="date"
                    class="form-control"
                    v-model="form.loan_date_end"
                    :min="form.date_start"
                    readonly
                  >
                  <div class="input-group-append" v-if="form.date_start && form.reset_status !== '1'">
                    <button type="button" class="btn btn-outline-primary" :disabled="addingMonth" @click="addMonth">
                      <span v-if="addingMonth" class="spinner-border spinner-border-sm"></span>
                      <span v-else><i class="fas fa-plus mr-1"></i>Add Month</span>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Retrieve -->
          <div class="row" v-if="form.date_start && form.reset_status !== '1'">
            <div class="col-md-12">
              <button type="button" class="btn btn-outline-danger btn-sm" :disabled="retrieving" @click="retrieveItem">
                <span v-if="retrieving" class="spinner-border spinner-border-sm mr-1"></span>
                <i v-else class="fas fa-undo mr-1"></i> Retrieve to Inventory
              </button>
            </div>
          </div>

          <!-- Form Actions -->
          <div class="form-actions">
            <router-link to="/care-warranty" class="btn btn-secondary">
              Cancel
            </router-link>
            <button
              type="submit"
              class="btn btn-primary"
              :disabled="saving || !form.care_data_id || !form.product_id || !form.i_qvca_id"
            >
              <span v-if="saving" class="spinner-border spinner-border-sm mr-1"></span>
              {{ saving ? 'Updating...' : 'Update' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios'
import debounce from 'lodash/debounce'
import Swal from 'sweetalert2'

export default {
  name: 'CareWarrantyEdit',
  data() {
    return {
      debugMode: false,
      form: {
        id: null,
        care_warranty_id: '',
        care_data_id: '',
        care_invoice_id: '',
        product_id: '',
        category_id: '',
        eligible_warranty: '0',
        eligible_qvca: '0',
        i_qvca_id: '',
        spare_item_name: '',
        spare_category_id: '',
        spare_category_name: '',
        date_start: '',
        loan_date_end: '',
        reset_status: '0'
      },
      categories: [],
      isLoadingCategories: false,
      errors: {},
      loading: false,
      saving: false,
      autoPopulatedInvoice: false,
      searchQuery: '',
      careDataResults: [],
      careDataLoading: false,
      showDropdown: false,
      selectedCareData: null,
      highlightedIndex: -1,
      searchCache: new Map(),
      abortController: null,
      orderProducts: [],
      selectedProduct: null,
      selectedProductId: null,
      loadingProducts: false,
      debouncedSearch: null,

      // Warranty related
      availableWarranties: [],
      filteredWarranties: [],
      selectedWarranty: null,
      selectedWarrantyId: null,
      loadingWarranties: false,
      warrantySearch: '',

      // Flag to track if we've loaded the warranty by ID
      loadedWarrantyById: false,

      starting: false,
      addingMonth: false,
      retrieving: false
    }
  },
  computed: {
    isLocked() {
      return !!this.form.date_start
    }
  },
  mounted() {
    this.fetchWarranty()
    this.fetchCategories()
    this.debouncedSearch = debounce(this.searchCareDataApi, 300)
  },
  methods: {
    async fetchCategories() {
      this.isLoadingCategories = true
      try {
        const response = await axios.get('/api/categories/all')
        this.categories = response.data || []
      } catch (error) {
        console.error('Error fetching categories:', error)
      } finally {
        this.isLoadingCategories = false
      }
    },

    getCategoryName(categoryId) {
      if (!categoryId) return 'Unknown'
      const category = this.categories.find(c => c.id == categoryId)
      return category ? category.name : `ID: ${categoryId}`
    },

    formatCurrency(value) {
      if (!value) return 'RM 0'
      return new Intl.NumberFormat('ms-MY', {
        style: 'currency',
        currency: 'MYR',
        minimumFractionDigits: 0
      }).format(value)
    },

    formatDate(dateString) {
      if (!dateString) return 'N/A'
      return new Date(dateString).toLocaleDateString('en-MY', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
      })
    },

    async fetchWarranty() {
      this.loading = true
      try {
        const id = this.$route.params.id
        const response = await axios.get(`/api/care-warranty/${id}`)

        const warrantyData = response.data.data || response.data

        // Format dates for input fields (YYYY-MM-DD)
        const formatDateForInput = (dateString) => {
          if (!dateString) return ''
          return dateString.split('T')[0]
        }

        this.form = {
          id: warrantyData.id || null,
          care_warranty_id: warrantyData.care_warranty_id || '',
          care_data_id: warrantyData.care_data_id || '',
          care_invoice_id: warrantyData.care_invoice_id || '',
          product_id: warrantyData.product_id?.toString() || '',
          category_id: warrantyData.category_id?.toString() || '',
          eligible_warranty: warrantyData.eligible_warranty ? '1' : '0',
          eligible_qvca: warrantyData.eligible_qvca ? '1' : '0',
          i_qvca_id: warrantyData.i_qvca_id?.toString() || '',
          spare_item_name: warrantyData.spare_item_name || '',
          spare_category_id: warrantyData.spare_category_id?.toString() || '',
          spare_category_name: warrantyData.spare_category_name || '',
          date_start: formatDateForInput(warrantyData.date_start),
          loan_date_end: formatDateForInput(warrantyData.loan_date_end),
          reset_status: warrantyData.reset_status ? '1' : '0'
        }

        // First, try to load the warranty by ID if it exists
        if (this.form.i_qvca_id) {
          await this.loadWarrantyById(this.form.i_qvca_id)
        }

        // If care_data_id exists, fetch the care data details
        if (this.form.care_data_id) {
          await this.fetchCareDataDetails(this.form.care_data_id)
        }

      } catch (error) {
        console.error('Error fetching warranty:', error)
        if (this.$toast) {
          this.$toast.error(error.response?.data?.message || 'Failed to load warranty')
        }
        this.$router.push('/care-warranty')
      } finally {
        this.loading = false
      }
    },

    async loadWarrantyById(warrantyId) {
      try {
        console.log('Loading warranty by ID:', warrantyId)

        const response = await axios.get(`/api/inv-care/${warrantyId}`)

        if (response.data.success) {
          const warranty = response.data.data
          console.log('Loaded warranty:', warranty)

          const categoryName = warranty.categoryLookup ? warranty.categoryLookup.name : null

          // Store the warranty as selected
          this.selectedWarranty = warranty
          this.selectedWarrantyId = warranty.id

          // Auto-fill spare item fields
          if (warranty.item_name) {
            this.form.spare_item_name = warranty.item_name
          }

          if (categoryName) {
            this.form.spare_category_name = categoryName
          }

          if (warranty.category) {
            this.form.spare_category_id = warranty.category
          } else if (categoryName) {
            const category = this.categories.find(c =>
              c.name.toLowerCase() === categoryName.toLowerCase()
            )
            if (category) {
              this.form.spare_category_id = category.id
            }
          }

          this.loadedWarrantyById = true
        }
      } catch (error) {
        console.error('Error loading warranty by ID:', error)
      }
    },

    async fetchCareDataDetails(careDataId) {
      try {
        const response = await axios.get(`/api/care-data/${careDataId}`)

        const careData = response.data.data || response.data

        if (!careData) {
          console.warn('No care data found')
          return
        }

        this.selectedCareData = careData
        this.searchQuery = careData.care_id || ''
        this.autoPopulatedInvoice = true

        // If order exists, fetch products
        const orderData = careData.order || (careData.orders && careData.orders[0])
        if (orderData && orderData.id) {
          await this.fetchOrderProducts(orderData.id)
        } else {
          console.warn('No order found for this care data')
        }
      } catch (error) {
        console.error('Error fetching care data details:', error)
        if (this.$toast) {
          this.$toast.error('Failed to load care data details')
        }
      }
    },

    async fetchOrderProducts(orderId) {
      this.loadingProducts = true
      this.orderProducts = []

      try {
        const response = await axios.get(`/api/order/with-details/${orderId}`)

        if (response.data.success) {
          if (response.data.details && Array.isArray(response.data.details)) {
            this.orderProducts = response.data.details
          } else if (response.data.data && response.data.data.details) {
            this.orderProducts = response.data.data.details
          } else if (response.data.data && Array.isArray(response.data.data)) {
            this.orderProducts = response.data.data
          } else if (Array.isArray(response.data)) {
            this.orderProducts = response.data
          }

          console.log('Order products loaded:', this.orderProducts)

          // After products are loaded, check if we have a product_id from the form
          if (this.form.product_id && this.orderProducts.length > 0) {
            await this.preselectExistingProduct()
          }
        }
      } catch (error) {
        console.error('Error fetching order details:', error)
        if (this.$toast) {
          this.$toast.error('Failed to load products from order')
        }
      } finally {
        this.loadingProducts = false
      }
    },

    async preselectExistingProduct() {
      // Find the product that matches the saved product_id
      const product = this.orderProducts.find(p => p.pro_id == this.form.product_id)

      if (product) {
        console.log('Preselecting existing product:', product)

        // Set the selected product
        this.selectedProduct = product
        this.selectedProductId = product.pro_id

        // Fetch available warranties for this product's category
        await this.fetchAvailableWarranties(product.cat)

        // If we haven't loaded the warranty by ID yet, try to find it in the available warranties
        if (!this.loadedWarrantyById && this.form.i_qvca_id && this.availableWarranties.length > 0) {
          const warranty = this.availableWarranties.find(w => w.id == this.form.i_qvca_id)
          if (warranty) {
            console.log('Found warranty in available list:', warranty)
            this.selectWarranty(warranty)
          }
        }
      } else {
        console.warn('Could not find product with ID:', this.form.product_id)
      }
    },

    async selectProduct(product) {
      this.selectedProduct = product
      this.selectedProductId = product.pro_id
      this.form.product_id = product.pro_id.toString()
      this.form.category_id = product.cat

      console.log('Selected product category ID:', product.cat)

      // Clear previous warranty selection
      this.clearWarrantySelection()

      // Fetch available warranties for this product's category
      await this.fetchAvailableWarranties(product.cat)

      if (this.$toast) {
        this.$toast.success(`Selected: ${product.product_name || 'Product'}`)
      }
    },

    async fetchAvailableWarranties(categoryId) {
      this.loadingWarranties = true
      this.availableWarranties = []
      this.filteredWarranties = []

      try {
        console.log('Fetching warranties for category ID:', categoryId)

        const response = await axios.get('/api/inv-care/by-category', {
          params: {
            category_id: categoryId
          }
        })

        console.log('Warranties response:', response.data)

        if (response.data.success) {
          this.availableWarranties = response.data.data || []
          this.filteredWarranties = [...this.availableWarranties]

          console.log(`Loaded ${this.availableWarranties.length} warranties for category ${categoryId}`)
        }
      } catch (error) {
        console.error('Error fetching warranties:', error)
        if (this.$toast) {
          this.$toast.error('Failed to load warranties')
        }
      } finally {
        this.loadingWarranties = false
      }
    },

    filterWarranties() {
      if (!this.warrantySearch) {
        this.filteredWarranties = [...this.availableWarranties]
        return
      }

      const search = this.warrantySearch.toLowerCase()
      this.filteredWarranties = this.availableWarranties.filter(warranty =>
        (warranty.item_name && warranty.item_name.toLowerCase().includes(search)) ||
        (warranty.sku_code && warranty.sku_code.toLowerCase().includes(search)) ||
        (warranty.inv_care && warranty.inv_care.toLowerCase().includes(search))
      )
    },

    selectWarranty(warranty) {
      this.selectedWarranty = warranty
      this.selectedWarrantyId = warranty.id
      this.form.i_qvca_id = warranty.id.toString()

      // Auto-fill spare item name and category from the warranty
      if (warranty.item_name) {
        this.form.spare_item_name = warranty.item_name
      }

      if (warranty.category_name) {
        this.form.spare_category_name = warranty.category_name
      }

      // Find and set category ID
      if (warranty.category_id) {
        this.form.spare_category_id = warranty.category_id
      } else if (warranty.category_name) {
        const category = this.categories.find(c =>
          c.name.toLowerCase() === warranty.category_name.toLowerCase()
        )
        if (category) {
          this.form.spare_category_id = category.id
        }
      }

      if (this.$toast) {
        this.$toast.success(`Selected warranty: ${warranty.inv_care || warranty.id}`)
      }
    },

    clearWarrantySelection() {
      this.selectedWarranty = null
      this.selectedWarrantyId = null
      this.form.i_qvca_id = ''
      this.form.spare_item_name = ''
      this.form.spare_category_id = ''
      this.form.spare_category_name = ''
      this.availableWarranties = []
      this.filteredWarranties = []
      this.warrantySearch = ''
      this.loadedWarrantyById = false
    },

    clearCareData() {
      this.selectedCareData = null
      this.form.care_data_id = ''
      this.form.care_invoice_id = ''
      this.form.product_id = ''
      this.form.category_id = ''
      this.autoPopulatedInvoice = false
      this.searchQuery = ''
      this.careDataResults = []
      this.orderProducts = []
      this.selectedProduct = null
      this.selectedProductId = null
      this.clearWarrantySelection()
      this.$refs.searchInput.focus()
    },

    handleSearchInput() {
      if (this.selectedCareData) return

      this.highlightedIndex = -1

      if (this.searchQuery.length >= 2) {
        this.showDropdown = true
        this.careDataLoading = true

        const cacheKey = this.searchQuery.toLowerCase().trim()
        if (this.searchCache.has(cacheKey)) {
          this.careDataResults = this.searchCache.get(cacheKey)
          this.careDataLoading = false
          return
        }

        this.debouncedSearch()
      } else {
        this.careDataResults = []
        this.showDropdown = false
        this.careDataLoading = false
      }
    },

    async searchCareDataApi() {
      if (this.abortController) {
        this.abortController.abort()
      }

      this.abortController = new AbortController()

      try {
        const response = await axios.get('/api/care-data/search', {
          params: {
            search: this.searchQuery,
            per_page: 10,
            fields: 'id,care_id,customer_id,notes,customer.full_name,customer.email,order.invoice_id,order.order_id,order.id'
          },
          signal: this.abortController.signal
        })

        const results = response.data.data || []
        this.careDataResults = results

        const cacheKey = this.searchQuery.toLowerCase().trim()
        this.searchCache.set(cacheKey, results)

        if (this.searchCache.size > 20) {
          const firstKey = this.searchCache.keys().next().value
          this.searchCache.delete(firstKey)
        }

      } catch (error) {
        if (error.name !== 'AbortError' && error.code !== 'ERR_CANCELED') {
          console.error('Error searching care data:', error)
          this.careDataResults = []
        }
      } finally {
        this.careDataLoading = false
        this.abortController = null
      }
    },

    navigateDropdown(direction) {
      if (!this.showDropdown || this.careDataResults.length === 0) return

      if (direction === 'down') {
        this.highlightedIndex = Math.min(this.highlightedIndex + 1, this.careDataResults.length - 1)
      } else if (direction === 'up') {
        this.highlightedIndex = Math.max(this.highlightedIndex - 1, -1)
      }

      this.$nextTick(() => {
        const highlightedEl = this.$el.querySelector('.list-group-item.active')
        if (highlightedEl && this.$refs.dropdown) {
          highlightedEl.scrollIntoView({ block: 'nearest' })
        }
      })
    },

    selectHighlighted() {
      if (this.highlightedIndex >= 0 && this.careDataResults[this.highlightedIndex]) {
        this.selectCareData(this.careDataResults[this.highlightedIndex])
      }
    },

    async selectCareData(item) {
      this.selectedCareData = item
      this.form.care_data_id = item.id
      this.searchQuery = item.care_id

      if (item.order && item.order.invoice_id) {
        this.form.care_invoice_id = item.order.invoice_id
        this.autoPopulatedInvoice = true
        await this.fetchOrderProducts(item.order.id)
      } else {
        this.form.care_invoice_id = ''
        this.autoPopulatedInvoice = false
        this.orderProducts = []
        this.selectedProduct = null
        this.selectedProductId = null
        this.form.product_id = ''
        this.clearWarrantySelection()
      }

      this.careDataResults = []
      this.showDropdown = false
      this.highlightedIndex = -1
    },

    onSearchFocus() {
      if (this.searchQuery.length >= 2 && !this.selectedCareData) {
        this.showDropdown = true
      }
    },

    toggleDropdown() {
      if (!this.selectedCareData) {
        this.showDropdown = !this.showDropdown
        if (this.showDropdown && this.searchQuery.length >= 2) {
          this.debouncedSearch()
        }
      }
    },

    onSearchBlur() {
      setTimeout(() => {
        if (!this.$el.querySelector('.search-dropdown:hover')) {
          this.showDropdown = false
        }
      }, 200)
    },

    async startWarrantyNow() {
      this.starting = true
      try {
        const res = await axios.patch(`/api/care-warranty/${this.form.id}/start`)
        const data = res.data.data
        this.form.date_start = data.date_start ? data.date_start.split('T')[0] : ''
        Swal.fire({ title: 'Warranty started', icon: 'success', timer: 1200, showConfirmButton: false })
      } catch (error) {
        Swal.fire('Error', error.response?.data?.message || 'Failed to start warranty', 'error')
      } finally {
        this.starting = false
      }
    },

    addMonth() {
      Swal.fire({
        title: 'Add one month to the loan?',
        text: 'This extends the loan end date by 1 month.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, add a month',
      }).then(async (result) => {
        if (!result.isConfirmed) return
        this.addingMonth = true
        try {
          const res = await axios.patch(`/api/care-warranty/${this.form.id}/add-month`)
          const data = res.data.data
          this.form.loan_date_end = data.loan_date_end ? data.loan_date_end.split('T')[0] : ''
          Swal.fire({ title: 'Extended', icon: 'success', timer: 1200, showConfirmButton: false })
        } catch (error) {
          Swal.fire('Error', error.response?.data?.message || 'Failed to extend loan', 'error')
        } finally {
          this.addingMonth = false
        }
      })
    },

    retrieveItem() {
      Swal.fire({
        title: 'Retrieve item to inventory?',
        input: 'textarea',
        inputLabel: 'Reason / Notes (optional)',
        inputPlaceholder: 'Why is this being retrieved?',
        showCancelButton: true,
        confirmButtonText: 'Retrieve',
      }).then(async (result) => {
        if (!result.isConfirmed) return
        this.retrieving = true
        try {
          const res = await axios.patch(`/api/care-warranty/${this.form.id}/retrieve`, { notes: result.value || '' })
          this.form.reset_status = res.data.data.reset_status ? '1' : '0'
          Swal.fire({ title: 'Item retrieved', icon: 'success', timer: 1200, showConfirmButton: false })
            .then(() => this.$router.push('/care-warranty'))
        } catch (error) {
          Swal.fire('Error', error.response?.data?.message || 'Failed to retrieve item', 'error')
        } finally {
          this.retrieving = false
        }
      })
    },

    async updateWarranty() {
      this.saving = true
      this.errors = {}

      try {
        await axios.put(`/api/care-warranty/${this.form.id}`, this.form)
        if (this.$toast) {
          this.$toast.success('Warranty updated successfully')
        }
        this.$router.push('/care-warranty')
      } catch (error) {
        if (error.response?.status === 422) {
          this.errors = error.response.data.errors || {}
        }
        if (this.$toast) {
          this.$toast.error(error.response?.data?.message || 'Failed to update warranty')
        }
      } finally {
        this.saving = false
      }
    }
  },
  watch: {
    showDropdown(val) {
      if (val) {
        setTimeout(() => {
          document.addEventListener('click', this.handleClickOutside)
        }, 0)
      } else {
        document.removeEventListener('click', this.handleClickOutside)
      }
    },
    warrantySearch() {
      this.filterWarranties()
    }
  },
  created() {
    this.handleClickOutside = (event) => {
      if (!event.target.closest('.input-group') && !event.target.closest('.search-dropdown')) {
        this.showDropdown = false
      }
    }
  },
  beforeDestroy() {
    document.removeEventListener('click', this.handleClickOutside)
    if (this.debouncedSearch) {
      this.debouncedSearch.cancel()
    }
    if (this.abortController) {
      this.abortController.abort()
    }
  }
}
</script>

<style scoped>
.care-warranty-edit {
  padding: 20px;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.form-check {
  padding-top: 30px;
}

.form-actions {
  margin-top: 30px;
  text-align: right;
  display: flex;
  gap: 10px;
  justify-content: flex-end;
}

.input-group-append .btn {
  border-left: none;
}

.input-group-append .btn:hover {
  background-color: #f8f9fa;
}

.search-dropdown {
  position: absolute;
  z-index: 1000;
  width: 100%;
  max-width: 500px;
  animation: fadeIn 0.1s ease-in;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(-5px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.search-dropdown .card {
  max-height: 400px;
  overflow-y: auto;
}

.list-group-item {
  cursor: pointer;
  transition: background-color 0.1s;
  padding: 0.5rem 1rem;
}

.list-group-item:hover {
  background-color: #f0f7ff;
}

.list-group-item.active {
  background-color: #007bff;
  border-color: #007bff;
}

.list-group-item.active .text-muted {
  color: rgba(255, 255, 255, 0.8) !important;
}

.customer-info {
  border: 1px solid #dee2e6;
}

.alert-success {
  background-color: #d4edda;
  border-color: #c3e6cb;
}

.product-grid,
.warranty-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 1rem;
  margin-top: 0.5rem;
  max-height: 500px;
  overflow-y: auto;
  padding: 0.5rem;
  border: 2px solid #e9ecef;
  border-radius: 0.5rem;
  background-color: #f8f9fa;
}

.product-card,
.warranty-card {
  background: white;
  border: 2px solid #dee2e6;
  border-radius: 0.5rem;
  padding: 1rem;
  cursor: pointer;
  transition: all 0.2s ease;
  position: relative;
  box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.product-card:hover,
.warranty-card:hover {
  border-color: #007bff;
  transform: translateY(-2px);
  box-shadow: 0 6px 12px rgba(0,123,255,0.15);
}

.product-card.locked,
.warranty-card.locked {
  cursor: not-allowed;
  opacity: 0.6;
}

.product-card.selected,
.warranty-card.selected {
  border-color: #28a745;
  background-color: #f0fff4;
  box-shadow: 0 4px 8px rgba(40,167,69,0.2);
}

.product-card-body,
.warranty-card-body {
  position: relative;
}

.product-name,
.warranty-id {
  font-size: 1rem;
  color: #333;
  flex: 1;
  margin-right: 0.5rem;
}

.product-details,
.warranty-details {
  background-color: #f8f9fa;
  padding: 0.75rem;
  border-radius: 0.25rem;
  margin-top: 0.5rem;
  border: 1px solid #e9ecef;
}

.selected-indicator {
  position: absolute;
  top: -0.5rem;
  right: -0.5rem;
  background: #28a745;
  color: white;
  border-radius: 20px;
  padding: 0.25rem 0.75rem;
  font-size: 0.75rem;
  display: flex;
  align-items: center;
  gap: 0.25rem;
  box-shadow: 0 2px 4px rgba(0,0,0,0.2);
  font-weight: bold;
}

.badge {
  font-size: 0.75rem;
  padding: 0.25rem 0.5rem;
}

input[readonly] {
  background-color: #f8f9fa;
  cursor: default;
}

input[readonly]:focus {
  border-color: #e9ecef;
  box-shadow: none;
}

@media (max-width: 768px) {
  .search-dropdown {
    max-width: 100%;
  }

  .product-grid,
  .warranty-grid {
    grid-template-columns: 1fr;
  }

  .selected-indicator {
    position: static;
    margin-top: 0.5rem;
    display: inline-flex;
    width: fit-content;
  }
}
</style>
