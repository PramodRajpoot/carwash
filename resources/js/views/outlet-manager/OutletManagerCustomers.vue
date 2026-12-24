<template>
  <div>
    <div class="flex justify-between items-center" style="margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
      <div>
        <h3>Outlet Customer Management</h3>
        <p class="text-muted" style="font-size: 0.85rem;">Register walk-in customers, manage vehicles, and view outlet service history.</p>
      </div>
      <button class="btn btn-primary btn-sm" @click="openAddModal">+ Add Customer</button>
    </div>

    <!-- Filters -->
    <div class="glass-card" style="margin-bottom: 1.25rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
      <div style="flex: 1; min-width: 240px;">
        <input v-model="search" class="form-input" placeholder="Search by name, phone, email, or plate number..." />
      </div>
      <select v-model="scopeFilter" class="form-select" style="width: 220px;">
        <option value="all">All Registered Customers</option>
        <option value="outlet">Customers with Outlet Visits</option>
      </select>
    </div>

    <div v-if="loading" class="text-center text-muted" style="padding: 3rem;">Loading customers...</div>

    <div v-else>
      <div v-if="filteredCustomers.length" class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Customer</th>
              <th>Contact</th>
              <th>Vehicles</th>
              <th>Outlet Visits</th>
              <th>Outlet Spent</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in paginatedCustomers" :key="c.id">
              <td>
                <div style="font-weight: 600; color: var(--text-primary);">{{ c.name }}</div>
                <div class="text-muted" style="font-size: 0.75rem;">ID: #{{ c.id }}</div>
              </td>
              <td>
                <div>{{ c.phone || 'N/A' }}</div>
                <div class="text-muted" style="font-size: 0.75rem;">{{ c.email }}</div>
              </td>
              <td>
                <span class="badge badge-cyan">{{ c.vehicles?.length || 0 }} vehicles</span>
              </td>
              <td>{{ c.outlet_bookings_count || 0 }}</td>
              <td style="font-weight: 600;">₹{{ Number(c.outlet_total_spent || 0).toLocaleString('en-IN') }}</td>
              <td>
                <div class="flex gap-1">
                  <button class="btn btn-outline btn-sm" @click="viewCustomer(c)">View / Vehicles</button>
                  <button class="btn btn-outline btn-sm" @click="openEditModal(c)">✏️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="filteredCustomers.length > 0" class="flex justify-between items-center" style="margin-top: 1rem; padding: 0.5rem; flex-wrap: wrap; gap: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
          <label style="font-size: 0.85rem; color: var(--text-muted);">Rows per page:</label>
          <select v-model="itemsPerPage" class="form-select" style="width: 80px; padding: 0.25rem 2rem 0.25rem 0.5rem; font-size: 0.85rem;" @change="currentPage = 1">
            <option :value="10">10</option>
            <option :value="20">20</option>
            <option :value="50">50</option>
          </select>
          <span class="text-muted" style="font-size: 0.85rem; margin-left: 0.5rem;">
            Showing {{ (currentPage - 1) * itemsPerPage + 1 }} to {{ Math.min(currentPage * itemsPerPage, filteredCustomers.length) }} of {{ filteredCustomers.length }}
          </span>
        </div>
        <div class="flex gap-1" v-if="totalPages > 1">
          <button class="btn btn-sm btn-outline" :disabled="currentPage === 1" @click="currentPage--">Prev</button>
          <button class="btn btn-sm btn-outline" :disabled="currentPage === totalPages" @click="currentPage++">Next</button>
        </div>
      </div>

      <div v-if="!filteredCustomers.length" class="empty-state">
        <div class="empty-icon">🤝</div>
        <p>No matching customers found.</p>
      </div>
    </div>

    <!-- Add / Edit Customer Modal -->
    <div v-if="showFormModal" class="modal-overlay" @click.self="showFormModal = false">
      <div class="modal-content" style="max-width: 560px;">
        <h3>{{ isEdit ? 'Update Customer' : 'Add Walk-in / Outlet Customer' }}</h3>
        <div v-if="error" class="alert alert-error">{{ error }}</div>

        <form @submit.prevent="saveCustomer">
          <div class="grid grid-2 gap-2">
            <div class="form-group">
              <label>Full Name *</label>
              <input v-model="form.name" class="form-input" required />
            </div>
            <div class="form-group">
              <label>Mobile Number *</label>
              <input v-model="form.phone" type="tel" class="form-input" required />
            </div>
          </div>

          <div class="form-group">
            <label>Email Address *</label>
            <input v-model="form.email" type="email" class="form-input" required />
          </div>

          <div class="form-group">
            <label>Address</label>
            <input v-model="form.address" class="form-input" placeholder="Optional customer address" />
          </div>

          <div v-if="!isEdit" style="margin-top: 1rem; border-top: 1px dashed var(--border-color); padding-top: 1rem;">
            <h4 style="margin-bottom: 0.5rem;">🚗 Initial Vehicle (Optional)</h4>
            <div class="grid grid-3 gap-2">
              <div class="form-group">
                <label>Type</label>
                <select v-model="form.vehicle_type" class="form-select">
                  <option value="hatchback">Hatchback</option>
                  <option value="sedan">Sedan</option>
                  <option value="suv">SUV</option>
                  <option value="compact_suv">Compact SUV</option>
                  <option value="luxury">Luxury</option>
                </select>
              </div>
              <div class="form-group">
                <label>Model</label>
                <input v-model="form.make_model" class="form-input" placeholder="e.g. Honda City" />
              </div>
              <div class="form-group">
                <label>Plate No.</label>
                <input v-model="form.plate_number" class="form-input" placeholder="MH01AB1234" />
              </div>
            </div>
          </div>

          <div class="flex gap-2" style="margin-top: 1.25rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">
              {{ submitting ? 'Saving...' : 'Save Customer' }}
            </button>
            <button type="button" class="btn btn-ghost" @click="showFormModal = false">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Customer Details & Vehicles Modal -->
    <div v-if="selectedDetails" class="modal-overlay" @click.self="selectedDetails = null">
      <div class="modal-content" style="max-width: 720px; max-height: 90vh; overflow-y: auto;">
        <div class="flex justify-between items-center" style="margin-bottom: 1rem;">
          <h3 style="margin: 0;">{{ selectedDetails.customer.name }}</h3>
          <button class="btn btn-ghost btn-sm" @click="selectedDetails = null">✖</button>
        </div>

        <div class="glass-card" style="margin-bottom: 1rem; padding: 0.85rem;">
          <div><strong>Phone:</strong> {{ selectedDetails.customer.phone || 'N/A' }} &nbsp;|&nbsp; <strong>Email:</strong> {{ selectedDetails.customer.email }}</div>
          <div class="text-muted" style="font-size: 0.85rem; margin-top: 0.25rem;"><strong>Address:</strong> {{ selectedDetails.customer.address || 'N/A' }}</div>
        </div>

        <h4 style="margin-bottom: 0.5rem;">Vehicles ({{ selectedDetails.customer.vehicles?.length || 0 }})</h4>
        <div class="flex gap-2" style="flex-wrap: wrap; margin-bottom: 0.75rem;">
          <span v-for="v in selectedDetails.customer.vehicles" :key="v.id" class="badge badge-cyan" style="padding: 0.35rem 0.75rem;">
            🚗 {{ v.make_model }} ({{ v.plate_number || v.vehicle_type }})
          </span>
          <span v-if="!selectedDetails.customer.vehicles?.length" class="text-muted" style="font-size: 0.85rem;">No vehicles added yet.</span>
        </div>

        <form @submit.prevent="addVehicleToCustomer" style="margin-bottom: 1.25rem; padding: 0.75rem; border: 1px dashed var(--border-color); border-radius: 8px;">
          <div class="grid grid-3 gap-2">
            <select v-model="vehicleForm.vehicle_type" class="form-select">
              <option value="hatchback">Hatchback</option>
              <option value="sedan">Sedan</option>
              <option value="suv">SUV</option>
              <option value="compact_suv">Compact SUV</option>
              <option value="luxury">Luxury</option>
            </select>
            <input v-model="vehicleForm.make_model" class="form-input" placeholder="Model (e.g. Swift)" required />
            <input v-model="vehicleForm.plate_number" class="form-input" placeholder="Plate (MH01AB1234)" />
          </div>
          <button type="submit" class="btn btn-primary btn-sm" style="margin-top: 0.5rem;" :disabled="addingVehicle">
            {{ addingVehicle ? 'Adding...' : '+ Add Vehicle' }}
          </button>
        </form>

        <h4 style="margin-bottom: 0.5rem;">Outlet Booking History ({{ selectedDetails.bookings.length }})</h4>
        <div v-if="selectedDetails.bookings.length" class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Service</th>
                <th>Date</th>
                <th>Price</th>
                <th>Payment</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="b in selectedDetails.bookings" :key="b.id">
                <td>#{{ b.id }}</td>
                <td>{{ b.package?.name || 'Outlet Wash' }}</td>
                <td>{{ b.booking_date }}</td>
                <td>₹{{ b.total_price }}</td>
                <td><span class="badge badge-amber">{{ b.payment_status }}</span></td>
                <td><span class="badge badge-cyan">{{ b.status }}</span></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="text-muted" style="font-size: 0.85rem;">No bookings at this outlet yet.</div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  name: 'OutletManagerCustomers',
  data() {
    return {
      customers: [],
      loading: true,
      search: '',
      scopeFilter: 'all',
      currentPage: 1,
      itemsPerPage: 10,
      showFormModal: false,
      isEdit: false,
      editingId: null,
      submitting: false,
      error: '',
      form: {
        name: '',
        phone: '',
        email: '',
        address: '',
        vehicle_type: 'sedan',
        make_model: '',
        plate_number: '',
      },
      selectedDetails: null,
      addingVehicle: false,
      vehicleForm: {
        vehicle_type: 'sedan',
        make_model: '',
        plate_number: '',
      },
    };
  },
  computed: {
    filteredCustomers() {
      const s = this.search.trim().toLowerCase();
      return (this.customers || []).filter(c => {
        if (this.scopeFilter === 'outlet' && Number(c.outlet_bookings_count || 0) === 0) return false;
        if (!s) return true;
        const vehicleMatch = (c.vehicles || []).some(
          v => (v.make_model || '').toLowerCase().includes(s) || (v.plate_number || '').toLowerCase().includes(s)
        );
        return (
          (c.name || '').toLowerCase().includes(s) ||
          (c.phone || '').toLowerCase().includes(s) ||
          (c.email || '').toLowerCase().includes(s) ||
          vehicleMatch
        );
      });
    },
    paginatedCustomers() {
      const start = (this.currentPage - 1) * this.itemsPerPage;
      return this.filteredCustomers.slice(start, start + this.itemsPerPage);
    },
    totalPages() {
      return Math.ceil(this.filteredCustomers.length / this.itemsPerPage) || 1;
    },
  },
  watch: {
    search() { this.currentPage = 1; },
    scopeFilter() { this.currentPage = 1; },
  },
  methods: {
    async loadCustomers() {
      this.loading = true;
      try {
        const { data } = await axios.get('/api/outlet-manager/customers');
        this.customers = data;
      } catch (e) {
        console.error(e);
      } finally {
        this.loading = false;
      }
    },
    openAddModal() {
      this.isEdit = false;
      this.editingId = null;
      this.error = '';
      this.form = { name: '', phone: '', email: '', address: '', vehicle_type: 'sedan', make_model: '', plate_number: '' };
      this.showFormModal = true;
    },
    openEditModal(c) {
      this.isEdit = true;
      this.editingId = c.id;
      this.error = '';
      this.form = { name: c.name, phone: c.phone || '', email: c.email, address: c.address || '', vehicle_type: 'sedan', make_model: '', plate_number: '' };
      this.showFormModal = true;
    },
    async saveCustomer() {
      this.submitting = true;
      this.error = '';
      try {
        if (this.isEdit) {
          await axios.put(`/api/outlet-manager/customers/${this.editingId}`, this.form);
        } else {
          await axios.post('/api/outlet-manager/customers', this.form);
        }
        this.showFormModal = false;
        await this.loadCustomers();
      } catch (e) {
        const errs = e.response?.data?.errors;
        this.error = errs ? Object.values(errs).flat()[0] : (e.response?.data?.message || 'Failed to save customer.');
      } finally {
        this.submitting = false;
      }
    },
    async viewCustomer(c) {
      try {
        const { data } = await axios.get(`/api/outlet-manager/customers/${c.id}`);
        this.selectedDetails = data;
        this.vehicleForm = { vehicle_type: 'sedan', make_model: '', plate_number: '' };
      } catch (e) {
        console.error(e);
      }
    },
    async addVehicleToCustomer() {
      if (!this.selectedDetails) return;
      this.addingVehicle = true;
      try {
        const { data } = await axios.post(`/api/outlet-manager/customers/${this.selectedDetails.customer.id}/vehicles`, this.vehicleForm);
        this.selectedDetails.customer.vehicles = [...(this.selectedDetails.customer.vehicles || []), data.vehicle];
        this.vehicleForm = { vehicle_type: 'sedan', make_model: '', plate_number: '' };
        await this.loadCustomers();
      } catch (e) {
        console.error(e);
      } finally {
        this.addingVehicle = false;
      }
    },
  },
  mounted() {
    this.loadCustomers();
  },
};
</script>
