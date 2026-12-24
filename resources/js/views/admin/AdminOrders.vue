<template>
  <div>
    <div style="margin-bottom: 1.5rem;">
      <h3>Global Service Bookings</h3>
      <p class="text-muted" style="font-size: 0.85rem;">
        {{ isSuperAdmin ? 'View all active cleaning appointments, reassign centers, and handle rescheduling requests.' : 'View all active cleaning appointments (including outlet bookings) and download invoices.' }}
      </p>
    </div>

    <div v-if="loading" class="text-center text-muted" style="padding: 3rem;">
      Loading global ledger...
    </div>

    <div v-else>
      <!-- Booking Tabs: 1. Services | 2. Subscription Plans -->
      <div class="booking-tabs-nav">
        <button 
          type="button" 
          class="booking-tab-btn" 
          :class="{ active: activeTab === 'services' }" 
          @click="activeTab = 'services'; currentPage = 1">
          🚗 Services
          <span class="booking-tab-count">{{ servicesCount }}</span>
        </button>
        <button 
          type="button" 
          class="booking-tab-btn" 
          :class="{ active: activeTab === 'subscriptions' }" 
          @click="activeTab = 'subscriptions'; currentPage = 1">
          📦 Subscription Plans
          <span class="booking-tab-count badge-sub">{{ subscriptionsCount }}</span>
        </button>
      </div>

      <div class="glass-card mb-4 p-4 flex flex-wrap gap-3 items-end" style="background: var(--bg-primary); margin-bottom: 1.5rem; display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end;">
        <div class="form-group" style="flex: 1; min-width: 200px; margin-bottom: 0;">
          <label style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; color: var(--text-muted);">Search</label>
          <input v-model="filters.search" class="form-input" placeholder="ID, Name, Email, Phone, Address, Plate..." />
        </div>
        <div class="form-group" style="min-width: 140px; margin-bottom: 0;">
          <label style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; color: var(--text-muted);">Status</label>
          <select v-model="filters.status" class="form-select">
            <option value="">All</option>
            <option value="upcoming">Upcoming (Active)</option>
            <option value="pending">Pending</option>
            <option value="assigned">Assigned</option>
            <option value="ongoing">Ongoing</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
            <option value="postponed">Postponed</option>
          </select>
        </div>
        <div class="form-group" style="min-width: 180px; margin-bottom: 0;">
          <label style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; color: var(--text-muted);">Sort By</label>
          <select v-model="filters.sortBy" class="form-select">
            <option value="upcoming">Next Upcoming Wash</option>
            <option value="date_asc">Date & Time (Earliest First)</option>
            <option value="date_desc">Date & Time (Latest First)</option>
            <option value="id_desc">Order ID (Newest First)</option>
            <option value="id_asc">Order ID (Oldest First)</option>
          </select>
        </div>
        <div class="form-group" style="min-width: 150px; margin-bottom: 0;">
          <label style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; color: var(--text-muted);">Center</label>
          <select v-model="filters.franchisee_id" class="form-select">
            <option value="">All Centers</option>
            <option v-for="c in centers" :key="c.id" :value="c.id">{{ c.center_name }}</option>
          </select>
        </div>
        <div class="form-group" style="min-width: 140px; margin-bottom: 0;">
          <label style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; color: var(--text-muted);">Payment</label>
          <select v-model="filters.payment_status" class="form-select">
            <option value="">All</option>
            <option value="paid">Paid</option>
            <option value="partially_paid">Partially Paid</option>
            <option value="pending_payment">Pending Payment</option>
            <option value="unpaid">Unpaid</option>
            <option value="failed">Failed</option>
            <option value="refunded">Refunded</option>
          </select>
        </div>
        <div class="form-group" style="min-width: 140px; margin-bottom: 0;">
          <label style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; color: var(--text-muted);">Date</label>
          <input v-model="filters.date" type="date" class="form-input" />
        </div>
        <button class="btn btn-ghost" @click="clearFilters" v-if="hasFilters" title="Clear Filters" style="padding: 0.5rem; height: 42px;">✖</button>
      </div>

      <div v-if="filteredOrders.length" class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Customer</th>
              <th>Vehicle</th>
              <th>Service package</th>
              <th>Center Assigned</th>
              <th @click="toggleSortDate" style="cursor: pointer; user-select: none;" title="Click to sort by Date & Time">
                Wash Date
                <span v-if="filters.sortBy === 'upcoming'" style="color: var(--accent-cyan); font-size: 0.8rem;"> (Upcoming)</span>
                <span v-else-if="filters.sortBy === 'date_asc'" style="color: var(--accent-cyan); font-size: 0.8rem;"> ▲</span>
                <span v-else-if="filters.sortBy === 'date_desc'" style="color: var(--accent-cyan); font-size: 0.8rem;"> ▼</span>
              </th>
              <th>Price</th>
              <th>Payment</th>
              <th>Progress</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="o in paginatedOrders" :key="o.id">
              <td>#{{ o.id }}</td>
              <td>
                <div style="font-weight:600; color:var(--text-primary);">{{ o.customer?.name }}</div>
                <div style="font-size:0.75rem; color:var(--text-muted); margin-top: 2px;">
                  <a v-if="o.customer?.phone" :href="'tel:' + o.customer.phone" style="color: var(--accent-cyan); text-decoration: none;">
                    📞 {{ o.customer.phone }}
                  </a>
                  <span v-else>📞 No Phone</span>
                </div>
                <div style="font-size:0.72rem; color:var(--text-muted); margin-top: 3px; max-width: 220px; line-height: 1.3; white-space: normal; word-break: break-word;" :title="o.address || o.customer?.address || ''">
                  📍 {{ o.address || o.customer?.address || 'No Address' }}
                </div>
              </td>
              <td>{{ o.vehicle?.make_model }} ({{ o.vehicle?.plate_number }})</td>
              <td>
                <div style="font-weight:600; color:var(--text-primary);">{{ o.package?.name || 'Custom Package' }}</div>

                <!-- Package Wash Numbering: 1/4 in Green and Red -->
                <div v-if="o.package && o.package.max_bookings > 1" style="margin-top: 0.3rem;">
                  <span style="display: inline-flex; align-items: center; gap: 3px; font-size: 0.75rem; font-weight: 700; background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.3); padding: 2px 7px; border-radius: 6px;" title="Wash Progress">
                    <span style="color: #10b981; font-weight: 800;">{{ getWashIndex(o) }}</span>
                    <span style="color: #94a3b8; font-weight: 600;">/</span>
                    <span style="color: #ef4444; font-weight: 800;">{{ o.package.max_bookings }}</span>
                    <span style="color: var(--text-muted); font-size: 0.68rem; font-weight: 500; margin-left: 2px;">Washes</span>
                  </span>
                </div>
                <div v-else-if="o.package" style="margin-top: 0.3rem;">
                  <span style="display: inline-flex; align-items: center; gap: 3px; font-size: 0.72rem; font-weight: 700; background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.3); padding: 2px 6px; border-radius: 6px;">
                    <span style="color: #10b981; font-weight: 800;">1</span>
                    <span style="color: #94a3b8; font-weight: 600;">/</span>
                    <span style="color: #ef4444; font-weight: 800;">1</span>
                    <span style="color: var(--text-muted); font-size: 0.68rem; font-weight: 500; margin-left: 2px;">Wash</span>
                  </span>
                </div>

                <!-- Add-on Services: Clean name and price tags -->
                <div v-if="getAddons(o).length" style="margin-top: 0.35rem; display: flex; flex-direction: column; gap: 2px;">
                  <div v-for="(a, i) in getAddons(o)" :key="i" style="font-size: 0.72rem; color: var(--accent-cyan); display: flex; align-items: center; gap: 4px;">
                    <span style="color: #10b981; font-weight: 700;">+</span>
                    <span>{{ a.name }}</span>
                    <span v-if="a.price" class="text-muted" style="font-size: 0.68rem;">(₹{{ a.price }})</span>
                  </div>
                </div>
              </td>
              <td>
                <span v-if="o.franchisee" class="text-secondary" style="font-weight: 500;">
                  🏡 {{ o.franchisee.center_name }}
                </span>
                <span v-else class="text-muted" style="font-style: italic;">Unassigned</span>
              </td>
              <td>
                <div>{{ o.booking_date }}</div>
                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ o.slot_time }}</div>
              </td>
              <td>
                <div style="font-weight:600; color:var(--text-primary);">₹{{ getOrderPrice(o) }}</div>
                <div v-if="isSubscriptionWash(o)" style="font-size: 0.68rem; color: var(--accent-cyan); font-weight: 600; margin-top: 2px;">
                  📦 Plan Price
                </div>
                <div v-if="o.coupon_code || parseFloat(o.coupon_discount || 0) > 0" style="font-size: 0.68rem; color: var(--accent-emerald); font-weight: 600;">
                  🎟️ {{ o.coupon_code }}: -₹{{ parseFloat(o.coupon_discount || 0).toFixed(2) }}
                </div>
              </td>
              <td>
                <OrderPaymentCell :order="o" />
              </td>
              <td><span class="badge" :class="statusBadge(o.status)">{{ o.status }}</span></td>
              <td>
                <!-- Cancelled: No options at all -->
                <span v-if="o.status === 'cancelled'" class="text-muted" style="font-size: 0.85rem;">—</span>

                <!-- 26-wash plan: When not completed, no actions available yet -->
                <span v-else-if="is26WashPlan(o) && o.status !== 'completed'" class="text-muted" style="font-size: 0.85rem;" title="Invoice available upon completion">—</span>

                <!-- 26-wash plan (completed): 1 option -> Download Invoice -->
                <select v-else-if="is26WashPlan(o) && o.status === 'completed'" class="form-select" style="padding: 0.25rem; font-size: 0.8rem; width: 130px;" @change="handleAction($event, o)">
                  <option value="">-- Actions --</option>
                  <option value="invoice">Download Invoice</option>
                </select>

                <!-- 4-wash plan: 2 options -> Edit (if super_admin & not completed) & Download Invoice -->
                <select v-else-if="is4WashPlan(o)" class="form-select" style="padding: 0.25rem; font-size: 0.8rem; width: 130px;" @change="handleAction($event, o)">
                  <option value="">-- Actions --</option>
                  <option value="edit" v-if="isSuperAdmin && o.status !== 'completed'">Edit</option>
                  <option value="invoice">Download Invoice</option>
                </select>

                <!-- Regular / All other plans -->
                <select v-else class="form-select" style="padding: 0.25rem; font-size: 0.8rem; width: 130px;" @change="handleAction($event, o)">
                  <option value="">-- Actions --</option>
                  <option value="edit" v-if="isSuperAdmin && o.status !== 'completed'">Edit</option>
                  <option value="invoice">Download Invoice</option>
                </select>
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
            <option :value="75">75</option>
            <option :value="100">100</option>
            <option :value="200">200</option>
          </select>
          <span class="text-muted" style="font-size: 0.85rem; margin-left: 0.5rem;">
            Showing {{ (currentPage - 1) * itemsPerPage + 1 }} to {{ Math.min(currentPage * itemsPerPage, filteredOrders.length) }} of {{ filteredOrders.length }} entries
          </span>
        </div>
        <div class="flex gap-1" v-if="totalPages > 1">
          <button class="btn btn-sm btn-outline" :disabled="currentPage === 1" @click="currentPage--">Previous</button>
          
          <template v-for="page in totalPages" :key="page">
            <button v-if="page === 1 || page === totalPages || (page >= currentPage - 1 && page <= currentPage + 1)"
              class="btn btn-sm" 
              :class="currentPage === page ? 'btn-primary' : 'btn-outline'"
              @click="currentPage = page">
              {{ page }}
            </button>
            <span v-else-if="page === currentPage - 2 || page === currentPage + 2" class="text-muted" style="padding: 0 0.25rem;">...</span>
          </template>
          
          <button class="btn btn-sm btn-outline" :disabled="currentPage === totalPages" @click="currentPage++">Next</button>
        </div>
      </div>
      <div v-else-if="!orders.length" class="empty-state">
        <p>No bookings have been made on the platform yet.</p>
      </div>
      <div v-else class="empty-state">
        <p>No bookings match your current filter criteria.</p>
      </div>
    </div>

    <!-- Edit Order Modal -->
    <div v-if="selectedOrder" class="modal-overlay" @click.self="selectedOrder = null">
      <div class="modal-content">
        <h3>Modify Order #{{ selectedOrder.id }}</h3>
        
        <form @submit.prevent="updateOrder">
          <div class="form-group">
            <label>Assigned Franchisee Center</label>
            <select v-model="form.franchisee_id" class="form-select">
              <option value="">-- Unassigned --</option>
              <option v-for="c in centers" :key="c.id" :value="c.id">{{ c.center_name }} ({{ c.city }})</option>
            </select>
          </div>

          <div class="grid grid-2 gap-2">
            <div class="form-group">
              <label>Wash Date</label>
              <input v-model="form.booking_date" type="date" class="form-input" :min="minDate" required />
            </div>
            <div class="form-group">
              <label>Time Slot</label>
              <select v-model="form.slot_time" class="form-select" required>
                <option>09:00 AM - 11:00 AM</option>
                <option>11:00 AM - 01:00 PM</option>
                <option>01:00 PM - 03:00 PM</option>
                <option>03:00 PM - 05:00 PM</option>
              </select>
            </div>
          </div>

          <!-- Payment Breakdown Summary -->
          <div style="background: rgba(245, 158, 11, 0.08); border-radius: var(--radius-sm); padding: 0.75rem 0.9rem; margin-bottom: 1rem; border: 1px solid rgba(245, 158, 11, 0.3); font-size: 0.85rem;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
              <span>Total Order Price:</span>
              <strong>₹{{ getOrderPrice(selectedOrder) }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
              <span>Advance Paid:</span>
              <strong style="color: var(--accent-emerald);">₹{{ formatAmount(getPaidAmount(selectedOrder)) }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
              <span>Rest Amount:</span>
              <strong :style="{ color: getRestAmount(selectedOrder) > 0 ? 'var(--accent-amber)' : 'var(--text-muted)', fontSize: '0.95rem' }">
                ₹{{ formatAmount(getRestAmount(selectedOrder)) }}
              </strong>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span>Payment Mode:</span>
              <strong :style="{ color: selectedOrder.payment_method === 'cod' ? 'var(--accent-amber)' : 'var(--accent-cyan)' }">
                {{ isSubscriptionWash(selectedOrder) ? '📦 Subscription' : (selectedOrder.payment_method === 'cod' ? '💵 Cash on Delivery (COD)' : '💳 Online Payment') }}
              </strong>
            </div>
          </div>

          <div class="grid grid-2 gap-2">
            <div class="form-group">
              <label>Progress Status</label>
              <select v-model="form.status" class="form-select" required>
                <option value="pending">Pending</option>
                <option value="assigned">Assigned</option>
                <option value="ongoing">Ongoing</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
                <option value="postponed">Postponed</option>
              </select>
            </div>
            <div class="form-group">
              <label>Payment status</label>
              <select v-model="form.payment_status" class="form-select" required>
                <option value="unpaid">Unpaid</option>
                <option value="partially_paid">Partially Paid</option>
                <option value="paid">Paid</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label>Override Total Wash Price (₹)</label>
            <input v-model.number="form.total_price" type="number" step="1" min="0" class="form-input" required />
            <small class="text-muted" style="font-size: 0.75rem; margin-top: 0.25rem;">Only integer amounts accepted (e.g., 100, 210, 1078)</small>
          </div>

          <div class="flex gap-2" style="margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">
              {{ submitting ? 'Updating...' : 'Save Changes' }}
            </button>
            <button type="button" class="btn btn-ghost" @click="selectedOrder = null">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import OrderPaymentCell from '@/components/OrderPaymentCell.vue';
import {
  isSubscriptionWash as checkSubscriptionWash,
  getOrderTotalPrice,
  getAdvancePaidAmount,
  getRestAmount,
  formatAmount,
} from '@/utils/bookingPayment';

export default {
  name: 'AdminOrders',
  components: { OrderPaymentCell },
  data() {
    return {
      currentUser: JSON.parse(localStorage.getItem('auth_user') || '{}'),
      orders: [],
      centers: [],
      loading: true,
      selectedOrder: null,
      submitting: false,
      currentPage: 1,
      itemsPerPage: 10,
      activeTab: 'services', // 'services' | 'subscriptions'
      filters: {
        search: '',
        status: '',
        payment_status: '',
        franchisee_id: '',
        date: '',
        sortBy: 'upcoming'
      },
      form: {
        franchisee_id: '',
        booking_date: '',
        slot_time: '',
        status: '',
        payment_status: '',
        total_price: 0
      }
    };
  },
  computed: {
    isSuperAdmin() {
      return this.currentUser && this.currentUser.role === 'super_admin';
    },
    hasFilters() {
      return this.filters.search !== '' ||
        this.filters.status !== '' ||
        this.filters.payment_status !== '' ||
        this.filters.franchisee_id !== '' ||
        this.filters.date !== '' ||
        this.filters.sortBy !== 'upcoming';
    },
    servicesCount() {
      return (this.orders || []).filter(o => !this.isSubscriptionWash(o)).length;
    },
    subscriptionsCount() {
      return (this.orders || []).filter(o => this.isSubscriptionWash(o)).length;
    },
    filteredOrders() {
      const activeStatuses = ['pending', 'assigned', 'ongoing', 'postponed'];
      const todayStr = new Date().toISOString().split('T')[0];

      let list = this.orders.filter(o => {
        const isSub = this.isSubscriptionWash(o);
        if (this.activeTab === 'subscriptions' && !isSub) return false;
        if (this.activeTab === 'services' && isSub) return false;

        if (this.filters.status === 'upcoming') {
          if (!activeStatuses.includes(o.status)) return false;
        } else if (this.filters.status && o.status !== this.filters.status) {
          return false;
        }
        if (this.filters.payment_status && o.payment_status !== this.filters.payment_status) return false;
        if (this.filters.franchisee_id && String(o.franchisee_id) !== String(this.filters.franchisee_id)) return false;
        if (this.filters.date && o.booking_date !== this.filters.date) return false;
        if (this.filters.search) {
          const s = this.filters.search.toLowerCase();
          const matchId = String(o.id).includes(s);
          const matchName = o.customer?.name?.toLowerCase().includes(s);
          const matchEmail = o.customer?.email?.toLowerCase().includes(s);
          const matchPhone = o.customer?.phone?.toLowerCase().includes(s);
          const matchAddress = (o.address || o.customer?.address || '').toLowerCase().includes(s);
          const matchPlate = o.vehicle?.plate_number?.toLowerCase().includes(s);
          if (!matchId && !matchName && !matchEmail && !matchPhone && !matchAddress && !matchPlate) return false;
        }
        return true;
      });

      // Sorting
      const sortBy = this.filters.sortBy || 'upcoming';
      return list.sort((a, b) => {
        if (sortBy === 'id_desc') {
          return b.id - a.id;
        }
        if (sortBy === 'id_asc') {
          return a.id - b.id;
        }
        if (sortBy === 'date_desc') {
          const dateDiff = (b.booking_date || '').localeCompare(a.booking_date || '');
          if (dateDiff !== 0) return dateDiff;
          const timeDiff = this.getSlotMinutes(b.slot_time) - this.getSlotMinutes(a.slot_time);
          if (timeDiff !== 0) return timeDiff;
          return b.id - a.id;
        }
        if (sortBy === 'date_asc') {
          const dateDiff = (a.booking_date || '').localeCompare(b.booking_date || '');
          if (dateDiff !== 0) return dateDiff;
          const timeDiff = this.getSlotMinutes(a.slot_time) - this.getSlotMinutes(b.slot_time);
          if (timeDiff !== 0) return timeDiff;
          return a.id - b.id;
        }

        // Default 'upcoming': Prioritize upcoming active washes chronologically
        const aIsActive = activeStatuses.includes(a.status);
        const bIsActive = activeStatuses.includes(b.status);
        const aIsUpcoming = aIsActive && (a.booking_date || '') >= todayStr;
        const bIsUpcoming = bIsActive && (b.booking_date || '') >= todayStr;

        if (aIsUpcoming && !bIsUpcoming) return -1;
        if (!aIsUpcoming && bIsUpcoming) return 1;

        if (aIsUpcoming && bIsUpcoming) {
          // For upcoming active washes: earliest date first (ASC), earliest slot first (ASC)
          const dateDiff = (a.booking_date || '').localeCompare(b.booking_date || '');
          if (dateDiff !== 0) return dateDiff;
          const timeDiff = this.getSlotMinutes(a.slot_time) - this.getSlotMinutes(b.slot_time);
          if (timeDiff !== 0) return timeDiff;
          return a.id - b.id;
        }

        // For past / completed / cancelled bookings, show latest first (DESC)
        const dateDiff = (b.booking_date || '').localeCompare(a.booking_date || '');
        if (dateDiff !== 0) return dateDiff;
        const timeDiff = this.getSlotMinutes(b.slot_time) - this.getSlotMinutes(a.slot_time);
        if (timeDiff !== 0) return timeDiff;
        return b.id - a.id;
      });
    },
    paginatedOrders() {
      const start = (this.currentPage - 1) * this.itemsPerPage;
      return this.filteredOrders.slice(start, start + this.itemsPerPage);
    },
    totalPages() {
      return Math.ceil(this.filteredOrders.length / this.itemsPerPage) || 1;
    },
    minDate() {
      const d = new Date();
      const year = d.getFullYear();
      const month = String(d.getMonth() + 1).padStart(2, '0');
      const day = String(d.getDate()).padStart(2, '0');
      return `${year}-${month}-${day}`;
    }
  },
  watch: {
    filters: {
      deep: true,
      handler() {
        this.currentPage = 1;
      }
    }
  },
  methods: {
    clearFilters() {
      this.filters = { search: '', status: '', payment_status: '', franchisee_id: '', date: '', sortBy: 'upcoming' };
    },
    toggleSortDate() {
      if (this.filters.sortBy === 'upcoming') {
        this.filters.sortBy = 'date_asc';
      } else if (this.filters.sortBy === 'date_asc') {
        this.filters.sortBy = 'date_desc';
      } else if (this.filters.sortBy === 'date_desc') {
        this.filters.sortBy = 'upcoming';
      } else {
        this.filters.sortBy = 'upcoming';
      }
    },
    getSlotMinutes(slot) {
      if (!slot) return 0;
      const startTime = slot.split('-')[0].trim();
      const match = startTime.match(/(\d+):(\d+)\s*(AM|PM)/i);
      if (!match) return 0;
      let hours = parseInt(match[1], 10);
      const minutes = parseInt(match[2], 10);
      const ampm = match[3].toUpperCase();
      if (ampm === 'PM' && hours < 12) hours += 12;
      if (ampm === 'AM' && hours === 12) hours = 0;
      return hours * 60 + minutes;
    },
    getAddons(o) {
      if (!o || !o.addon_services) return [];
      let addons = o.addon_services;
      if (typeof addons === 'string') {
        try { addons = JSON.parse(addons); } catch (e) { return []; }
      }
      if (typeof addons === 'string') {
        try { addons = JSON.parse(addons); } catch (e) { return []; }
      }
      return Array.isArray(addons) ? addons : [];
    },
    getWashIndex(o) {
      if (!o || !o.package || !o.package.max_bookings) return 1;
      const max = o.package.max_bookings;
      if (max <= 1) return 1;

      const custBookings = (this.orders || [])
        .filter(b => b.customer_id === o.customer_id && b.package_id === o.package_id && b.status !== 'cancelled')
        .sort((a, b) => (new Date(a.created_at || a.booking_date || 0)) - (new Date(b.created_at || b.booking_date || 0)));

      const idx = custBookings.findIndex(b => b.id === o.id);
      if (idx === -1) return 1;
      return (idx % max) + 1;
    },
    isSubscriptionWash(o) {
      return checkSubscriptionWash(o);
    },
    getOrderPrice(o) {
      return formatAmount(getOrderTotalPrice(o));
    },
    getPaidAmount(o) {
      return getAdvancePaidAmount(o);
    },
    getRestAmount(o) {
      return getRestAmount(o);
    },
    formatAmount,
    is4WashPlan(o) {
      if (!o) return false;
      const max = Number(o.package?.max_bookings || 0);
      if (max === 4) return true;
      if (o.package?.name && /4[\s-]*(wash|slot)/i.test(o.package.name)) return true;
      return false;
    },
    is26WashPlan(o) {
      if (!o) return false;
      const max = Number(o.package?.max_bookings || 0);
      if (max === 26) return true;
      if (o.package?.name && /26[\s-]*(wash|slot)/i.test(o.package.name)) return true;
      return false;
    },
    statusBadge(s) {
      return { pending: 'badge-amber', assigned: 'badge-cyan', ongoing: 'badge-violet', completed: 'badge-emerald', cancelled: 'badge-rose', postponed: 'badge-amber' }[s] || 'badge-cyan';
    },
    async loadData() {
      try {
        const [ord, cnt] = await Promise.all([
          axios.get('/api/admin/orders'),
          axios.get('/api/centers')
        ]);
        this.orders = ord.data;
        this.centers = cnt.data;
      } catch (e) {
        console.error(e);
      }
      this.loading = false;
    },
    openEditModal(o) {
      if (o.status === 'completed' || o.status === 'cancelled') {
        alert('Completed or cancelled washes cannot be edited.');
        return;
      }
      this.selectedOrder = o;
      this.form = {
        franchisee_id: o.franchisee_id || '',
        booking_date: (o.booking_date && o.booking_date >= this.minDate) ? o.booking_date : this.minDate,
        slot_time: o.slot_time,
        status: o.status,
        payment_status: o.payment_status,
        total_price: Math.round(Number(o.total_price || 0))
      };
    },
    async updateOrder() {
      this.submitting = true;
      try {
        this.form.total_price = Math.round(Number(this.form.total_price || 0));
        await axios.put(`/api/admin/orders/${this.selectedOrder.id}`, this.form);
        this.selectedOrder = null;
        this.loadData();
      } catch (e) {
        alert(e.response?.data?.message || 'Failed to modify order.');
      }
      this.submitting = false;
    },
    handleAction(event, o) {
      const action = event.target.value;
      event.target.value = ""; // reset dropdown
      if (!action) return;

      if (action === 'edit') {
        this.openEditModal(o);
      } else if (action === 'invoice') {
        this.downloadInvoice(o.id);
      }
    },
    async downloadInvoice(id) {
      try {
        const response = await axios.get(`/api/admin/orders/${id}/invoice`);
        const printWindow = window.open('', '_blank');
        printWindow.document.write(response.data);
        printWindow.document.close();
      } catch (e) {
        alert('Failed to load invoice.');
      }
    }
  },
  mounted() {
    this.loadData();
  }
};
</script>
