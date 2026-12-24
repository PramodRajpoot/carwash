<template>
  <div>
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
      <div>
        <h3>Outlet Wash Management</h3>
        <p class="text-muted" style="font-size: 0.85rem;">
          Create outlet washes (Outlet services only) and assign up to 2 washes at a time.
          <span v-if="linkedCenter" class="badge badge-cyan" style="margin-left: 0.5rem;">
            🏪 {{ linkedCenter.center_name }}
          </span>
        </p>
      </div>
      <button class="btn btn-primary" @click="openCreateModal">
        + Create Outlet Wash
      </button>
    </div>

    <div v-if="loading" class="text-center text-muted" style="padding: 3rem;">
      Loading outlet washes...
    </div>

    <div v-else>
      <!-- Filters -->
      <div class="glass-card mb-4 p-4 flex flex-wrap gap-3 items-end" style="background: var(--bg-primary); margin-bottom: 1rem; display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end;">
        <div class="form-group" style="flex: 1; min-width: 200px; margin-bottom: 0;">
          <label style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; color: var(--text-muted);">Search</label>
          <input v-model="filters.search" class="form-input" placeholder="ID, Customer, Phone, Plate, Service..." />
        </div>
        <div class="form-group" style="min-width: 150px; margin-bottom: 0;">
          <label style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; color: var(--text-muted);">Status</label>
          <select v-model="filters.status" class="form-select">
            <option value="">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="assigned">Assigned</option>
            <option value="ongoing">Ongoing</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
            <option value="postponed">Postponed</option>
          </select>
        </div>
        <div class="form-group" style="min-width: 170px; margin-bottom: 0;">
          <label style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; color: var(--text-muted);">Fixed Location</label>
          <input class="form-input" :value="linkedCenter ? `${linkedCenter.center_name} (${linkedCenter.city})` : 'No location assigned'" disabled />
        </div>
        <div class="form-group" style="min-width: 140px; margin-bottom: 0;">
          <label style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; color: var(--text-muted);">Date</label>
          <input v-model="filters.date" type="date" class="form-input" />
        </div>
        <button class="btn btn-ghost" @click="clearFilters" v-if="hasFilters" title="Clear Filters" style="padding: 0.5rem; height: 42px;">✖</button>
      </div>

      <!-- Bulk Assign Selection Bar (Max 2 washes at a time) -->
      <div
        class="glass-card"
        style="padding: 0.85rem 1.25rem; margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; border: 1px solid rgba(6, 182, 212, 0.3); background: rgba(6, 182, 212, 0.06);"
      >
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
          <span class="badge badge-cyan" style="font-size: 0.82rem; font-weight: 700;">
            Selected: {{ selectedOrderIds.length }} / 2 washes
          </span>
          <span class="text-muted" style="font-size: 0.82rem;">
            Select up to <strong>2 washes</strong> to assign them to a center &amp; washer together.
          </span>
        </div>
        <div class="flex gap-2 items-center">
          <button
            v-if="selectedOrderIds.length > 0"
            type="button"
            class="btn btn-ghost btn-sm"
            @click="selectedOrderIds = []"
          >
            Clear
          </button>
          <button
            type="button"
            class="btn btn-primary btn-sm"
            :disabled="selectedOrderIds.length === 0"
            @click="openBulkAssignModal"
          >
            🏪 Assign Selected ({{ selectedOrderIds.length }}/2)
          </button>
        </div>
      </div>

      <!-- Orders Table -->
      <div v-if="filteredOrders.length" class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width: 42px; text-align: center;">Pick</th>
              <th>Order ID</th>
              <th>Customer</th>
              <th>Vehicle</th>
              <th>Outlet Service</th>
              <th>Center Assigned</th>
              <th>Assigned Washer</th>
              <th>Date &amp; Slot</th>
              <th>Price</th>
              <th>Payment</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="o in paginatedOrders" :key="o.id">
              <td style="text-align: center;">
                <input
                  v-if="canAssignOrder(o)"
                  type="checkbox"
                  :checked="isSelected(o.id)"
                  :disabled="!isSelected(o.id) && selectedOrderIds.length >= 2"
                  @change="toggleSelectOrder(o)"
                  style="width: 17px; height: 17px; accent-color: var(--accent-cyan); cursor: pointer;"
                  :title="!isSelected(o.id) && selectedOrderIds.length >= 2 ? 'Maximum 2 washes can be selected at a time' : 'Select wash for assignment'"
                />
                <span v-else class="text-muted" style="font-size: 0.75rem;">—</span>
              </td>
              <td>#{{ o.id }}</td>
              <td>
                <div style="font-weight: 600; color: var(--text-primary);">{{ o.customer?.name }}</div>
                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 2px;">
                  {{ o.customer?.phone || o.customer?.email || 'N/A' }}
                </div>
                <div v-if="o.address || o.customer?.address" style="font-size: 0.72rem; color: var(--text-muted); margin-top: 2px; max-width: 200px; white-space: normal; word-break: break-word;">
                  📍 {{ o.address || o.customer?.address }}
                </div>
              </td>
              <td>
                <div v-if="o.vehicle">
                  <div>{{ o.vehicle.make_model }}</div>
                  <div style="font-size: 0.75rem; color: var(--text-muted); font-family: monospace;">{{ o.vehicle.plate_number || o.vehicle.vehicle_type }}</div>
                </div>
                <span v-else class="text-muted">-</span>
              </td>
              <td>
                <div style="font-weight: 600; color: var(--text-primary);">{{ o.package?.name || '-' }}</div>
                <span class="badge badge-amber" style="font-size: 0.68rem; margin-top: 3px;">🏪 Outlet</span>
              </td>
              <td>
                <span v-if="o.franchisee" class="text-secondary" style="font-weight: 500;">
                  🏡 {{ o.franchisee.center_name }}
                </span>
                <span v-else class="text-muted" style="font-style: italic;">Unassigned</span>
              </td>
              <td>
                <span v-if="o.washer" class="badge badge-cyan" style="font-size: 0.78rem;">
                  🧼 {{ o.washer.user?.name || 'Washer' }}
                </span>
                <span v-else class="text-muted" style="font-size: 0.8rem; font-style: italic;">Unassigned</span>
              </td>
              <td>
                <div>{{ o.booking_date }}</div>
                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ o.slot_time }}</div>
              </td>
              <td style="font-weight: 600;">₹{{ getOrderPrice(o) }}</td>
              <td>
                <OrderPaymentCell :order="o" />
              </td>
              <td>
                <span class="badge" :class="statusBadge(o.status)">{{ o.status }}</span>
              </td>
              <td>
                <div class="flex gap-1 items-center" style="flex-wrap: wrap;">
                  <button
                    v-if="canAssignOrder(o)"
                    type="button"
                    class="btn btn-primary btn-sm"
                    style="padding: 0.25rem 0.55rem; font-size: 0.78rem;"
                    @click="openSingleAssignModal(o)"
                  >
                    Assign
                  </button>
                  <button
                    v-if="canAssignOrder(o)"
                    type="button"
                    class="btn btn-outline btn-sm"
                    style="padding: 0.25rem 0.55rem; font-size: 0.78rem;"
                    @click="openManageModal(o)"
                  >
                    Manage
                  </button>
                  <button
                    type="button"
                    class="btn btn-ghost btn-sm"
                    style="padding: 0.25rem 0.5rem; font-size: 0.78rem; border: 1px solid var(--border-color);"
                    @click="downloadInvoice(o.id)"
                    title="View Invoice"
                  >
                    📄
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="filteredOrders.length > 0" class="flex justify-between items-center" style="margin-top: 1rem; padding: 0.5rem; flex-wrap: wrap; gap: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
          <label style="font-size: 0.85rem; color: var(--text-muted);">Rows per page:</label>
          <select v-model="itemsPerPage" class="form-select" style="width: 80px; padding: 0.25rem 2rem 0.25rem 0.5rem; font-size: 0.85rem;" @change="currentPage = 1">
            <option :value="10">10</option>
            <option :value="20">20</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>
          <span class="text-muted" style="font-size: 0.85rem; margin-left: 0.5rem;">
            Showing {{ (currentPage - 1) * itemsPerPage + 1 }} to {{ Math.min(currentPage * itemsPerPage, filteredOrders.length) }} of {{ filteredOrders.length }} entries
          </span>
        </div>
        <div class="flex gap-1" v-if="totalPages > 1">
          <button class="btn btn-sm btn-outline" :disabled="currentPage === 1" @click="currentPage--">Prev</button>
          <button class="btn btn-sm btn-outline" :disabled="currentPage === totalPages" @click="currentPage++">Next</button>
        </div>
      </div>

      <div v-else class="empty-state">
        <div class="empty-icon">🏪</div>
        <p>No outlet washes found.</p>
      </div>
    </div>

    <!-- Create Outlet Wash Modal -->
    <div v-if="showCreateModal" class="modal-overlay" @click.self="showCreateModal = false">
      <div class="modal-content" style="max-width: 620px;">
        <h3>Create Outlet Wash</h3>
        <p class="text-muted" style="font-size: 0.82rem; margin-bottom: 1rem;">
          Only active <strong>Outlet Services</strong> are available for booking.
        </p>

        <form @submit.prevent="createOrder">
          <div class="form-group">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
              <label style="margin-bottom: 0;">Select Customer</label>
              <button
                type="button"
                class="btn btn-ghost btn-sm"
                style="font-size: 0.75rem; padding: 0.15rem 0.5rem; color: var(--accent-cyan);"
                @click="showAddCustomer = !showAddCustomer"
              >
                {{ showAddCustomer ? 'Cancel New Customer' : '+ New Walk-in Customer' }}
              </button>
            </div>
            <select v-model="createForm.customer_id" class="form-select" required @change="onCustomerChange">
              <option value="">-- Choose Customer --</option>
              <option v-for="u in customers" :key="u.id" :value="u.id">{{ u.name }} ({{ u.phone || u.email }})</option>
            </select>

            <!-- Inline Quick Add Customer -->
            <div v-if="showAddCustomer" style="margin-top: 0.65rem; padding: 0.75rem; border: 1px dashed var(--border-color); border-radius: 8px; background: var(--bg-secondary);">
              <div class="grid grid-3 gap-2">
                <input v-model="newCustomerForm.name" type="text" class="form-input" placeholder="Customer Name *" />
                <input v-model="newCustomerForm.phone" type="tel" class="form-input" placeholder="Phone *" />
                <input v-model="newCustomerForm.email" type="email" class="form-input" placeholder="Email *" />
              </div>
              <button type="button" class="btn btn-primary btn-sm" style="margin-top: 0.5rem;" :disabled="addingCustomer" @click="saveNewCustomer">
                {{ addingCustomer ? 'Creating...' : 'Save Customer' }}
              </button>
            </div>
          </div>

          <div class="form-group">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
              <label style="margin-bottom: 0;">Select Vehicle</label>
              <button
                v-if="createForm.customer_id"
                type="button"
                class="btn btn-ghost btn-sm"
                style="font-size: 0.75rem; padding: 0.15rem 0.5rem; color: var(--accent-cyan);"
                @click="showAddVehicle = !showAddVehicle"
              >
                {{ showAddVehicle ? 'Cancel New Vehicle' : '+ Add Vehicle' }}
              </button>
            </div>
            <select v-model="createForm.vehicle_id" class="form-select" required :disabled="!createForm.customer_id">
              <option value="">-- Choose Vehicle --</option>
              <option v-for="v in selectedCustomerVehicles" :key="v.id" :value="v.id">
                {{ v.make_model }} ({{ v.plate_number || v.vehicle_type }})
              </option>
            </select>

            <!-- Inline Quick Add Vehicle -->
            <div v-if="showAddVehicle && createForm.customer_id" style="margin-top: 0.65rem; padding: 0.75rem; border: 1px dashed var(--border-color); border-radius: 8px; background: var(--bg-secondary);">
              <div class="grid grid-3 gap-2">
                <select v-model="newVehicleForm.vehicle_type" class="form-select">
                  <option value="hatchback">Hatchback</option>
                  <option value="sedan">Sedan</option>
                  <option value="suv">SUV</option>
                  <option value="compact_suv">Compact SUV</option>
                  <option value="luxury">Luxury</option>
                </select>
                <input v-model="newVehicleForm.make_model" type="text" class="form-input" placeholder="e.g. Swift Dzire" />
                <input v-model="newVehicleForm.plate_number" type="text" class="form-input" placeholder="MH01AB1234" />
              </div>
              <button type="button" class="btn btn-primary btn-sm" style="margin-top: 0.5rem;" :disabled="addingVehicle" @click="saveNewVehicle">
                {{ addingVehicle ? 'Adding...' : 'Save Vehicle' }}
              </button>
            </div>
          </div>

          <div class="form-group">
            <label>Outlet Service Package (Outlet Only)</label>
            <select v-model="createForm.package_id" class="form-select" required @change="onPackageChange">
              <option value="">-- Choose Outlet Service --</option>
              <option v-for="p in outletServices" :key="p.id" :value="p.id">
                {{ p.name }} ({{ formatVehicleType(p.vehicle_type) }}) — ₹{{ p.price }}
              </option>
            </select>
            <div v-if="outletServices.length === 0" class="text-muted" style="font-size: 0.78rem; margin-top: 0.3rem; color: #f59e0b;">
              ⚠️ No Outlet services found in the catalog.
            </div>
          </div>

          <div class="form-group">
            <label>Fixed Outlet Location</label>
            <input class="form-input" :value="linkedCenter ? `${linkedCenter.center_name} (${linkedCenter.city})` : 'No location assigned'" disabled />
          </div>

          <div class="form-group">
            <label>Assign Washer (Optional)</label>
            <select v-model="createForm.washer_id" class="form-select" :disabled="!createForm.franchisee_id">
              <option value="">-- Unassigned --</option>
              <option v-for="w in washersForCreateCenter" :key="w.id" :value="w.id">
                {{ w.user?.name }} (Active: {{ w.active_tasks || 0 }})
              </option>
            </select>
          </div>

          <div class="grid grid-2 gap-2">
            <div class="form-group">
              <label>Wash Date</label>
              <input v-model="createForm.booking_date" type="date" class="form-input" :min="minDate" required />
            </div>
            <div class="form-group">
              <label>Time Slot</label>
              <select v-model="createForm.slot_time" class="form-select" required>
                <option>09:00 AM - 11:00 AM</option>
                <option>11:00 AM - 01:00 PM</option>
                <option>01:00 PM - 03:00 PM</option>
                <option>03:00 PM - 05:00 PM</option>
                <option>05:00 PM - 07:00 PM</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label>Address / Outlet Notes</label>
            <input v-model="createForm.address" type="text" class="form-input" placeholder="Customer or outlet address..." />
          </div>

          <div class="grid grid-2 gap-2">
            <div class="form-group">
              <label>Total Price (₹)</label>
              <input v-model.number="createForm.total_price" type="number" step="1" min="0" class="form-input" required />
            </div>
            <div class="form-group">
              <label>Payment Status</label>
              <select v-model="createForm.payment_status" class="form-select" required>
                <option value="unpaid">Unpaid</option>
                <option value="partially_paid">Partially Paid</option>
                <option value="paid">Paid</option>
              </select>
            </div>
          </div>

          <div class="flex gap-2" style="margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting || outletServices.length === 0">
              {{ submitting ? 'Creating...' : 'Create Outlet Wash' }}
            </button>
            <button type="button" class="btn btn-ghost" @click="showCreateModal = false">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Bulk / Single Assign Modal (Max 2 Washes at a Time) -->
    <div v-if="showAssignModal" class="modal-overlay" @click.self="showAssignModal = false">
      <div class="modal-content" style="max-width: 520px;">
        <h3>Assign Outlet Wash{{ assignTargetOrders.length > 1 ? 'es' : '' }} ({{ assignTargetOrders.length }}/2)</h3>
        <p class="text-muted" style="font-size: 0.82rem; margin-bottom: 1rem;">
          Assign center and optional washer for up to 2 outlet washes at a time.
        </p>

        <div style="background: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 8px; padding: 0.75rem; margin-bottom: 1rem;">
          <div v-for="ord in assignTargetOrders" :key="ord.id" style="display: flex; justify-content: space-between; align-items: center; padding: 0.25rem 0; font-size: 0.84rem;">
            <span><strong>#{{ ord.id }}</strong> — {{ ord.package?.name }}</span>
            <span class="text-muted">{{ ord.customer?.name }}</span>
          </div>
        </div>

        <form @submit.prevent="submitAssign">
          <div class="form-group">
            <label>Fixed Outlet Location</label>
            <input class="form-input" :value="linkedCenter ? `${linkedCenter.center_name} (${linkedCenter.city})` : 'No location assigned'" disabled />
          </div>

          <div class="form-group">
            <label>Assign Washer (Optional)</label>
            <select v-model="assignForm.washer_id" class="form-select" :disabled="!assignForm.franchisee_id">
              <option value="">-- Keep / No Washer --</option>
              <option v-for="w in washersForAssignCenter" :key="w.id" :value="w.id">
                {{ w.user?.name }} (Active: {{ w.active_tasks || 0 }})
              </option>
            </select>
          </div>

          <div class="flex gap-2" style="margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">
              {{ submitting ? 'Assigning...' : `Assign ${assignTargetOrders.length} Wash${assignTargetOrders.length > 1 ? 'es' : ''}` }}
            </button>
            <button type="button" class="btn btn-ghost" @click="showAssignModal = false">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Manage Single Wash Status Modal -->
    <div v-if="manageOrder" class="modal-overlay" @click.self="manageOrder = null">
      <div class="modal-content" style="max-width: 480px;">
        <h3>Manage Outlet Wash #{{ manageOrder.id }}</h3>
        <p class="text-muted" style="font-size: 0.85rem; margin-bottom: 1rem;">
          {{ manageOrder.customer?.name }} • {{ manageOrder.package?.name }}
        </p>

        <form @submit.prevent="submitManage">
          <div class="form-group">
            <label>Status</label>
            <select v-model="manageForm.status" class="form-select" required>
              <option value="pending">Pending</option>
              <option value="assigned">Assigned</option>
              <option value="ongoing">Ongoing</option>
              <option value="completed">Completed</option>
              <option value="cancelled">Cancelled</option>
              <option value="postponed">Postponed</option>
            </select>
          </div>

          <div class="form-group">
            <label>Payment Status</label>
            <select v-model="manageForm.payment_status" class="form-select" required>
              <option value="unpaid">Unpaid</option>
              <option value="partially_paid">Partially Paid</option>
              <option value="paid">Paid</option>
            </select>
          </div>

          <div v-if="manageOrder.franchisee_id" class="form-group">
            <label>Assigned Washer</label>
            <select v-model="manageForm.washer_id" class="form-select">
              <option :value="null">-- Unassigned --</option>
              <option v-for="w in washersForManageOrder" :key="w.id" :value="w.id">
                {{ w.user?.name }} (Active: {{ w.active_tasks || 0 }})
              </option>
            </select>
          </div>

          <div class="flex gap-2" style="margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">
              {{ submitting ? 'Saving...' : 'Save Changes' }}
            </button>
            <button type="button" class="btn btn-ghost" @click="manageOrder = null">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import Swal from 'sweetalert2';
import OrderPaymentCell from '@/components/OrderPaymentCell.vue';
import { getOrderTotalPrice, formatAmount } from '@/utils/bookingPayment';

export default {
  name: 'OutletManagerOrders',
  components: { OrderPaymentCell },
  data() {
    const currentUser = JSON.parse(localStorage.getItem('auth_user') || '{}');
    return {
      currentUser,
      orders: [],
      outletServices: [],
      centers: [],
      washers: [],
      customers: [],
      loading: true,
      submitting: false,
      currentPage: 1,
      itemsPerPage: 10,
      selectedOrderIds: [],

      filters: {
        search: '',
        status: '',
        franchisee_id: '',
        date: '',
      },

      showCreateModal: false,
      showAddCustomer: false,
      addingCustomer: false,
      newCustomerForm: {
        name: '',
        phone: '',
        email: '',
      },
      showAddVehicle: false,
      addingVehicle: false,
      newVehicleForm: {
        vehicle_type: 'hatchback',
        make_model: '',
        plate_number: '',
      },
      createForm: {
        customer_id: '',
        vehicle_id: '',
        package_id: '',
        franchisee_id: currentUser.franchisee_id || '',
        washer_id: '',
        booking_date: '',
        slot_time: '09:00 AM - 11:00 AM',
        address: '',
        total_price: 0,
        payment_status: 'unpaid',
      },

      showAssignModal: false,
      assignTargetOrders: [],
      assignForm: {
        franchisee_id: currentUser.franchisee_id || '',
        washer_id: '',
      },

      manageOrder: null,
      manageForm: {
        status: 'pending',
        payment_status: 'unpaid',
        washer_id: null,
      },
    };
  },
  computed: {
    linkedCenter() {
      if (this.currentUser?.assigned_franchisee) return this.currentUser.assigned_franchisee;
      if (this.currentUser?.franchisee_id) {
        return this.centers.find(c => Number(c.id) === Number(this.currentUser.franchisee_id)) || null;
      }
      return null;
    },
    hasFilters() {
      return (
        this.filters.search !== '' ||
        this.filters.status !== '' ||
        this.filters.franchisee_id !== '' ||
        this.filters.date !== ''
      );
    },
    filteredOrders() {
      return (this.orders || []).filter(o => {
        if (this.filters.status && o.status !== this.filters.status) return false;
        if (this.filters.franchisee_id && String(o.franchisee_id) !== String(this.filters.franchisee_id)) return false;
        if (this.filters.date && o.booking_date !== this.filters.date) return false;
        if (this.filters.search) {
          const s = this.filters.search.toLowerCase();
          const match =
            String(o.id).includes(s) ||
            (o.customer?.name || '').toLowerCase().includes(s) ||
            (o.customer?.phone || '').toLowerCase().includes(s) ||
            (o.vehicle?.plate_number || '').toLowerCase().includes(s) ||
            (o.package?.name || '').toLowerCase().includes(s);
          if (!match) return false;
        }
        return true;
      });
    },
    paginatedOrders() {
      const start = (this.currentPage - 1) * this.itemsPerPage;
      return this.filteredOrders.slice(start, start + this.itemsPerPage);
    },
    totalPages() {
      return Math.ceil(this.filteredOrders.length / this.itemsPerPage) || 1;
    },
    selectedCustomerVehicles() {
      if (!this.createForm.customer_id) return [];
      const customer = this.customers.find(c => Number(c.id) === Number(this.createForm.customer_id));
      return customer ? (customer.vehicles || []) : [];
    },
    washersForCreateCenter() {
      if (!this.createForm.franchisee_id) return [];
      return this.washers.filter(w => Number(w.franchisee_id) === Number(this.createForm.franchisee_id));
    },
    washersForAssignCenter() {
      if (!this.assignForm.franchisee_id) return [];
      return this.washers.filter(w => Number(w.franchisee_id) === Number(this.assignForm.franchisee_id));
    },
    washersForManageOrder() {
      if (!this.manageOrder?.franchisee_id) return [];
      return this.washers.filter(w => Number(w.franchisee_id) === Number(this.manageOrder.franchisee_id));
    },
    minDate() {
      const d = new Date();
      const year = d.getFullYear();
      const month = String(d.getMonth() + 1).padStart(2, '0');
      const day = String(d.getDate()).padStart(2, '0');
      return `${year}-${month}-${day}`;
    },
  },
  watch: {
    filters: {
      deep: true,
      handler() {
        this.currentPage = 1;
      },
    },
  },
  methods: {
    formatVehicleType(vt) {
      if (!vt) return '';
      return vt.replace(/[_-]+/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
    },
    statusBadge(s) {
      return {
        pending: 'badge-amber',
        assigned: 'badge-cyan',
        ongoing: 'badge-violet',
        completed: 'badge-emerald',
        cancelled: 'badge-rose',
        postponed: 'badge-amber',
      }[s] || 'badge-cyan';
    },
    getOrderPrice(o) {
      return formatAmount(getOrderTotalPrice(o));
    },
    canAssignOrder(o) {
      return o && o.status !== 'completed' && o.status !== 'cancelled';
    },
    isSelected(id) {
      return this.selectedOrderIds.includes(id);
    },
    toggleSelectOrder(o) {
      if (!this.canAssignOrder(o)) return;
      const idx = this.selectedOrderIds.indexOf(o.id);
      if (idx >= 0) {
        this.selectedOrderIds.splice(idx, 1);
      } else {
        if (this.selectedOrderIds.length >= 2) {
          Swal.fire({
            icon: 'warning',
            title: 'Limit Reached',
            text: 'You can assign at most 2 washes at a time.',
          });
          return;
        }
        this.selectedOrderIds.push(o.id);
      }
    },
    clearFilters() {
      this.filters = {
        search: '',
        status: '',
        franchisee_id: this.currentUser?.franchisee_id || '',
        date: '',
      };
    },
    async loadData() {
      this.loading = true;
      try {
        const [ordRes, srvRes, cntRes, wshRes, custRes] = await Promise.all([
          axios.get('/api/outlet-manager/orders'),
          axios.get('/api/outlet-manager/services'),
          axios.get('/api/outlet-manager/centers'),
          axios.get('/api/outlet-manager/washers'),
          axios.get('/api/outlet-manager/customers'),
        ]);
        this.orders = ordRes.data || [];
        this.outletServices = srvRes.data || [];
        this.centers = cntRes.data || [];
        this.washers = wshRes.data || [];
        this.customers = custRes.data || [];
        const fixedFranchiseeId = this.currentUser?.franchisee_id
          || this.currentUser?.assigned_franchisee?.id
          || (this.centers[0]?.id || '');
        this.currentUser.franchisee_id = fixedFranchiseeId;
        this.filters.franchisee_id = fixedFranchiseeId;
        this.createForm.franchisee_id = fixedFranchiseeId;
        this.assignForm.franchisee_id = fixedFranchiseeId;
      } catch (e) {
        console.error('Failed to load outlet manager data:', e);
      } finally {
        this.loading = false;
      }
    },
    openCreateModal() {
      this.showAddCustomer = false;
      this.newCustomerForm = { name: '', phone: '', email: '' };
      this.showAddVehicle = false;
      this.newVehicleForm = { vehicle_type: 'hatchback', make_model: '', plate_number: '' };
      this.createForm = {
        customer_id: '',
        vehicle_id: '',
        package_id: '',
        franchisee_id: this.currentUser?.franchisee_id || '',
        washer_id: '',
        booking_date: this.minDate,
        slot_time: '09:00 AM - 11:00 AM',
        address: '',
        total_price: 0,
        payment_status: 'unpaid',
      };
      this.showCreateModal = true;
    },
    onCustomerChange() {
      this.createForm.vehicle_id = '';
      this.showAddVehicle = false;
      const customer = this.customers.find(c => Number(c.id) === Number(this.createForm.customer_id));
      this.createForm.address = customer?.address || '';
      if (customer?.vehicles?.length === 1) {
        this.createForm.vehicle_id = customer.vehicles[0].id;
      }
    },
    onPackageChange() {
      const pkg = this.outletServices.find(p => Number(p.id) === Number(this.createForm.package_id));
      this.createForm.total_price = pkg ? pkg.price : 0;
    },
    async saveNewCustomer() {
      if (!this.newCustomerForm.name.trim() || !this.newCustomerForm.phone.trim() || !this.newCustomerForm.email.trim()) {
        Swal.fire('Missing Info', 'Please enter customer name, phone, and email.', 'warning');
        return;
      }
      this.addingCustomer = true;
      try {
        const { data } = await axios.post('/api/outlet-manager/customers', this.newCustomerForm);
        this.customers = [data.customer, ...this.customers];
        this.createForm.customer_id = data.customer.id;
        this.onCustomerChange();
        this.showAddCustomer = false;
        this.newCustomerForm = { name: '', phone: '', email: '' };
      } catch (e) {
        Swal.fire('Error', e.response?.data?.message || 'Failed to create customer.', 'error');
      } finally {
        this.addingCustomer = false;
      }
    },
    async saveNewVehicle() {
      if (!this.createForm.customer_id || !this.newVehicleForm.make_model.trim()) {
        Swal.fire('Missing Info', 'Please enter the vehicle make/model.', 'warning');
        return;
      }
      this.addingVehicle = true;
      try {
        const { data } = await axios.post(
          `/api/outlet-manager/customers/${this.createForm.customer_id}/vehicles`,
          this.newVehicleForm
        );
        const customer = this.customers.find(c => Number(c.id) === Number(this.createForm.customer_id));
        if (customer) {
          customer.vehicles = [...(customer.vehicles || []), data.vehicle];
        }
        this.createForm.vehicle_id = data.vehicle.id;
        this.showAddVehicle = false;
        this.newVehicleForm = { vehicle_type: 'hatchback', make_model: '', plate_number: '' };
      } catch (e) {
        Swal.fire('Error', e.response?.data?.message || 'Failed to add vehicle.', 'error');
      } finally {
        this.addingVehicle = false;
      }
    },
    async createOrder() {
      this.submitting = true;
      try {
        await axios.post('/api/outlet-manager/orders', this.createForm);
        this.showCreateModal = false;
        await this.loadData();
        Swal.fire('Success', 'Outlet wash created successfully.', 'success');
      } catch (e) {
        Swal.fire('Error', e.response?.data?.message || 'Failed to create outlet wash.', 'error');
      } finally {
        this.submitting = false;
      }
    },
    openSingleAssignModal(o) {
      if (!this.canAssignOrder(o)) return;
      this.assignTargetOrders = [o];
      this.assignForm = {
        franchisee_id: o.franchisee_id || this.currentUser?.franchisee_id || '',
        washer_id: o.washer_id || '',
      };
      this.showAssignModal = true;
    },
    openBulkAssignModal() {
      const selected = this.orders.filter(o => this.selectedOrderIds.includes(o.id) && this.canAssignOrder(o));
      if (selected.length === 0) return;
      if (selected.length > 2) {
        Swal.fire('Limit Reached', 'You can assign at most 2 washes at a time.', 'warning');
        return;
      }
      this.assignTargetOrders = selected;
      const firstCenter = selected[0]?.franchisee_id || this.currentUser?.franchisee_id || '';
      this.assignForm = {
        franchisee_id: firstCenter,
        washer_id: '',
      };
      this.showAssignModal = true;
    },
    async submitAssign() {
      if (this.assignTargetOrders.length === 0 || this.assignTargetOrders.length > 2) return;
      this.submitting = true;
      try {
        await axios.post('/api/outlet-manager/orders/assign', {
          booking_ids: this.assignTargetOrders.map(o => o.id),
          franchisee_id: this.assignForm.franchisee_id,
          washer_id: this.assignForm.washer_id || null,
        });
        this.showAssignModal = false;
        this.selectedOrderIds = [];
        await this.loadData();
        Swal.fire(
          'Assigned',
          `${this.assignTargetOrders.length} outlet wash${this.assignTargetOrders.length > 1 ? 'es' : ''} assigned successfully.`,
          'success'
        );
      } catch (e) {
        Swal.fire('Error', e.response?.data?.message || 'Failed to assign wash(es).', 'error');
      } finally {
        this.submitting = false;
      }
    },
    openManageModal(o) {
      this.manageOrder = o;
      this.manageForm = {
        status: o.status,
        payment_status: o.payment_status,
        washer_id: o.washer_id || null,
      };
    },
    async submitManage() {
      if (!this.manageOrder) return;
      this.submitting = true;
      try {
        await axios.put(`/api/outlet-manager/orders/${this.manageOrder.id}/status`, this.manageForm);
        this.manageOrder = null;
        await this.loadData();
      } catch (e) {
        Swal.fire('Error', e.response?.data?.message || 'Failed to update wash.', 'error');
      } finally {
        this.submitting = false;
      }
    },
    async downloadInvoice(id) {
      try {
        const response = await axios.get(`/api/outlet-manager/orders/${id}/invoice`);
        const printWindow = window.open('', '_blank');
        printWindow.document.write(response.data);
        printWindow.document.close();
      } catch (e) {
        Swal.fire('Error', e.response?.data?.message || 'Failed to load invoice.', 'error');
      }
    },
  },
  mounted() {
    this.loadData();
  },
};
</script>

