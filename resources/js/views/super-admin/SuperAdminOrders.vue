<template>
  <div>
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
      <div>
        <h3>Super Admin Booking Management</h3>
        <p class="text-muted" style="font-size: 0.85rem;">Manage all platform bookings, assign centers, reschedule, process refunds, and generate invoices.</p>
      </div>
      <button class="btn btn-primary" @click="openCreateModal">
        + Create Booking
      </button>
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
              <th>Service</th>
              <th>Center Assigned</th>
              <th @click="toggleSortDate" style="cursor: pointer; user-select: none;" title="Click to sort by Date & Time">
                Date & Time
                <span v-if="filters.sortBy === 'upcoming'" style="color: var(--accent-cyan); font-size: 0.8rem;"> (Upcoming)</span>
                <span v-else-if="filters.sortBy === 'date_asc'" style="color: var(--accent-cyan); font-size: 0.8rem;"> ▲</span>
                <span v-else-if="filters.sortBy === 'date_desc'" style="color: var(--accent-cyan); font-size: 0.8rem;"> ▼</span>
              </th>
              <th>Price</th>
              <th>Payment</th>
              <th>Status</th>
              <th>Actions</th>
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
              <td>
                <div v-if="o.vehicle">
                  {{ o.vehicle?.make_model }}<br>
                  <span style="font-size: 0.75rem; color: var(--text-muted)">{{ o.vehicle?.plate_number }}</span>
                </div>
                <div v-else class="text-muted" style="font-size: 0.75rem;">N/A</div>
              </td>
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

                <!-- Clean Add-on Services display -->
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

                <!-- 4-wash plan: 2 options -> Reschedule (if not completed) & Download Invoice -->
                <select v-else-if="is4WashPlan(o)" class="form-select" style="padding: 0.25rem; font-size: 0.8rem; width: 130px;" @change="handleAction($event, o)">
                  <option value="">-- Actions --</option>
                  <option value="reschedule" v-if="o.status !== 'completed'">Reschedule</option>
                  <option value="invoice">Download Invoice</option>
                </select>

                <!-- Regular / All other plans -->
                <select v-else class="form-select" style="padding: 0.25rem; font-size: 0.8rem; width: 130px;" @change="handleAction($event, o)">
                  <option value="">-- Actions --</option>
                  <option value="assign" v-if="o.status !== 'completed'">Assign Center</option>
                  <option value="reschedule" v-if="o.status !== 'completed'">Reschedule</option>
                  <option value="change_plan" v-if="o.status !== 'completed'">Change / Customise Plan</option>
                  <option value="cancel" v-if="o.status !== 'completed'">Cancel Booking</option>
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

    <!-- Create Booking Modal -->
    <div v-if="showCreateModal" class="modal-overlay" @click.self="showCreateModal = false">
      <div class="modal-content" style="max-width: 600px;">
        <h3>Manual Booking creation</h3>
        
        <form @submit.prevent="createOrder">
          <div class="form-group">
            <label>Select Customer</label>
            <select v-model="createForm.customer_id" class="form-select" required @change="onCustomerChange">
              <option value="">-- Choose Customer --</option>
              <option v-for="u in customers" :key="u.id" :value="u.id">{{ u.name }} ({{ u.email }})</option>
            </select>
          </div>

          <div class="form-group">
            <label>Select Vehicle</label>
            <select v-model="createForm.vehicle_id" class="form-select" required :disabled="!createForm.customer_id">
              <option value="">-- Choose Vehicle --</option>
              <option v-for="v in selectedCustomerVehicles" :key="v.id" :value="v.id">{{ v.make_model }} ({{ v.plate_number }})</option>
            </select>
          </div>

          <div class="grid grid-2 gap-2">
            <div class="form-group">
              <label>Service Package</label>
              <select v-model="createForm.package_id" class="form-select" @change="onPackageChange">
                <option value="">-- Custom --</option>
                <option v-for="p in packages" :key="p.id" :value="p.id">{{ p.name }} (₹{{ p.price }})</option>
              </select>
            </div>
            <div class="form-group">
              <label>Assign Center (Optional)</label>
              <select v-model="createForm.franchisee_id" class="form-select">
                <option value="">-- Unassigned --</option>
                <option v-for="c in centers" :key="c.id" :value="c.id">{{ c.center_name }}</option>
              </select>
            </div>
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
              </select>
            </div>
          </div>

          <div class="form-group">
            <label>Service Address</label>
            <input v-model="createForm.address" type="text" class="form-input" placeholder="Customer service address..." />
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
                <option value="paid">Paid</option>
              </select>
            </div>
          </div>

          <div class="flex gap-2" style="margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">
              {{ submitting ? 'Creating...' : 'Create Booking' }}
            </button>
            <button type="button" class="btn btn-ghost" @click="showCreateModal = false">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Assign Modal -->
    <div v-if="assignModalOrder" class="modal-overlay" @click.self="assignModalOrder = null">
      <div class="modal-content">
        <h3>Assign Center for Order #{{ assignModalOrder.id }}</h3>
        <form @submit.prevent="submitAssign">
          <div class="form-group">
            <label>Select Center</label>
            <select v-model="assignForm.franchisee_id" class="form-select" required>
              <option value="">-- Choose Center --</option>
              <option v-for="c in centers" :key="c.id" :value="c.id">{{ c.center_name }}</option>
            </select>
          </div>
          <div class="flex gap-2" style="margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">Assign</button>
            <button type="button" class="btn btn-ghost" @click="assignModalOrder = null">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Reschedule Modal -->
    <div v-if="rescheduleModalOrder" class="modal-overlay" @click.self="rescheduleModalOrder = null">
      <div class="modal-content">
        <h3>Reschedule Order #{{ rescheduleModalOrder.id }}</h3>

        <!-- Notice for 4-wash plan -->
        <div v-if="is4WashPlan(rescheduleModalOrder) && blockedRescheduleDates.length" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 8px; padding: 0.75rem; margin-bottom: 1rem; font-size: 0.82rem; color: #f87171;">
          <div style="font-weight: 700; margin-bottom: 4px;">⚠️ 4-Wash Plan Reschedule Restriction:</div>
          <div>Another wash is already booked on: <strong>{{ blockedRescheduleDates.join(', ') }}</strong>.</div>
          <div style="font-size: 0.76rem; margin-top: 4px; color: var(--text-muted);">You cannot reschedule this wash to any of these dates.</div>
        </div>

        <form @submit.prevent="submitReschedule">
          <div class="form-group">
            <label>New Date</label>
            <input v-model="rescheduleForm.booking_date" type="date" class="form-input" :min="minDate" required @change="onRescheduleDateChange" />
          </div>
          <div class="form-group">
            <label>New Time Slot</label>
            <select v-model="rescheduleForm.slot_time" class="form-select" required>
              <option>09:00 AM - 11:00 AM</option>
              <option>11:00 AM - 01:00 PM</option>
              <option>01:00 PM - 03:00 PM</option>
              <option>03:00 PM - 05:00 PM</option>
            </select>
          </div>
          <div class="flex gap-2" style="margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">Reschedule</button>
            <button type="button" class="btn btn-ghost" @click="rescheduleModalOrder = null">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Change / Customise Plan Modal -->
    <div v-if="changePlanModalOrder" class="modal-overlay" @click.self="changePlanModalOrder = null">
      <div class="modal-content" style="max-width: 680px;">
        <h3 style="margin-bottom: 0.25rem;">Change / Customise Plan for Order #{{ changePlanModalOrder.id }}</h3>
        <p class="text-muted" style="font-size: 0.8rem; margin-bottom: 1.25rem;">
          Select a base plan and optionally add services from other packages as add-ons.
        </p>

        <form @submit.prevent="submitChangePlan">
          <!-- Base Plan Selection -->
          <div class="form-group">
            <label style="font-weight: 600;">Base Plan</label>
            <select v-model="changePlanForm.package_id" class="form-select" @change="onChangePlanPackage" required>
              <option value="">-- Select Plan --</option>
              <option v-for="pkg in availableBasePackages" :key="pkg.id" :value="pkg.id">{{ pkg.name }} - ₹{{ pkg.price }} ({{ pkg.vehicle_type }})</option>
            </select>
          </div>

          <!-- Base Price -->
          <div v-if="selectedBasePlan" style="background: var(--bg-secondary); border-radius: var(--radius-md); padding: 0.75rem 1rem; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center;">
            <div>
              <div style="font-weight: 600; font-size: 0.95rem;">{{ selectedBasePlan.name }}</div>
              <div class="text-muted" style="font-size: 0.75rem;">{{ selectedBasePlan.vehicle_type }} • {{ selectedBasePlan.description ? selectedBasePlan.description.substring(0, 60) + '...' : 'Base service package' }}</div>
            </div>
            <div style="font-weight: 700; font-size: 1.1rem; color: var(--accent-emerald);">₹{{ selectedBasePlan.price }}</div>
          </div>

          <!-- Add-on Services Section -->
          <div style="margin-bottom: 1rem;">
            <label style="font-weight: 600; display: block; margin-bottom: 0.5rem;">
              ➕ Add-on Services <span class="text-muted" style="font-weight: 400; font-size: 0.8rem;">(optional treatments)</span>
            </label>

            <div v-if="addonPackages.length === 0" class="text-muted" style="font-size: 0.85rem; padding: 0.5rem 0;">
              Select a base plan first to see available add-ons.
            </div>

            <div v-else style="max-height: 220px; overflow-y: auto; border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 0.5rem;">
              <div v-for="pkg in addonPackages" :key="pkg.id"
                style="display: flex; justify-content: space-between; align-items: center; padding: 0.6rem 0.75rem; border-bottom: 1px solid var(--border-color); cursor: pointer;"
                :style="{ background: isAddonSelected(pkg.id) ? 'rgba(16,185,129,0.08)' : 'transparent' }"
                @click="toggleAddon(pkg)">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                  <input type="checkbox" :checked="isAddonSelected(pkg.id)" style="accent-color: var(--accent-emerald); width: 16px; height: 16px; pointer-events: none;" />
                  <div>
                    <div style="font-weight: 600; font-size: 0.88rem;">{{ pkg.name }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">{{ pkg.vehicle_type }}</div>
                  </div>
                </div>
                <div style="font-weight: 700; color: var(--accent-cyan); font-size: 0.9rem; white-space: nowrap;">+ ₹{{ pkg.price }}</div>
              </div>
            </div>
          </div>

          <!-- Selected Addons Summary -->
          <div v-if="changePlanForm.addons.length > 0" style="margin-bottom: 1rem;">
            <div style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.5rem;">Selected Add-ons</div>
            <div v-for="(addon, i) in changePlanForm.addons" :key="i"
              style="display: flex; justify-content: space-between; align-items: center; padding: 0.4rem 0.75rem; background: var(--bg-secondary); border-radius: var(--radius-sm); margin-bottom: 0.35rem;">
              <span style="font-size: 0.85rem;">{{ addon.name }}</span>
              <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span style="font-weight: 600; font-size: 0.85rem; color: var(--accent-cyan);">₹{{ addon.price }}</span>
                <button type="button" class="btn btn-ghost btn-sm text-danger" style="padding: 0.1rem 0.3rem; font-size: 0.75rem;" @click="removeAddon(i)">✕</button>
              </div>
            </div>
          </div>

          <!-- Price Breakdown -->
          <div style="background: var(--bg-secondary); border-radius: var(--radius-md); padding: 1rem; margin-bottom: 1rem; border: 1px solid var(--border-color);">
            <div style="display: flex; justify-content: space-between; font-size: 0.88rem; margin-bottom: 0.3rem;">
              <span>Base Plan Price</span>
              <span>₹{{ selectedBasePlan ? Number(selectedBasePlan.price).toFixed(2) : '0.00' }}</span>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 0.88rem; margin-bottom: 0.3rem; color: var(--accent-cyan);">
              <span>Add-ons ({{ changePlanForm.addons.length }} items)</span>
              <span>+ ₹{{ addonTotal.toFixed(2) }}</span>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 0.88rem; margin-bottom: 0.3rem; color: var(--text-secondary); border-top: 1px dashed var(--border-color); padding-top: 0.3rem;">
              <span>Taxable Subtotal</span>
              <span>₹{{ taxableSubtotal.toFixed(2) }}</span>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 0.88rem; margin-bottom: 0.3rem; color: #6366f1; font-weight: 600;">
              <span>GST (18%)</span>
              <span>+ ₹{{ calculatedGst.toFixed(2) }}</span>
            </div>
            <div style="border-top: 1px solid var(--border-color); margin: 0.5rem 0 0 0; padding-top: 0.5rem; display: flex; justify-content: space-between; font-weight: 700; font-size: 1rem;">
              <span>Total (incl. 18% GST)</span>
              <span style="color: var(--accent-emerald);">₹{{ calculatedTotal.toFixed(2) }}</span>
            </div>
            <div v-if="getPaidAmount(changePlanModalOrder) > 0" style="border-top: 1px dashed var(--border-color); margin-top: 0.5rem; padding-top: 0.5rem; font-size: 0.85rem;">
              <div style="display: flex; justify-content: space-between; margin-bottom: 0.2rem;">
                <span>Advance / Already Paid:</span>
                <strong style="color: var(--accent-emerald);">₹{{ formatAmount(getPaidAmount(changePlanModalOrder)) }}</strong>
              </div>
              <div style="display: flex; justify-content: space-between;">
                <span>Updated Rest Amount:</span>
                <strong style="color: var(--accent-amber);">₹{{ formatAmount(Math.max(0, Number(changePlanForm.total_price || 0) - getPaidAmount(changePlanModalOrder))) }}</strong>
              </div>
            </div>
          </div>

          <!-- Custom Price Override -->
          <div class="form-group">
            <label style="font-weight: 600;">Final Price (₹) <span class="text-muted" style="font-weight: 400; font-size: 0.8rem;">— override if needed (integer only)</span></label>
            <input v-model.number="changePlanForm.total_price" type="number" step="1" min="0" class="form-input" required />
          </div>

          <div class="flex gap-2" style="margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">
              {{ submitting ? 'Updating...' : 'Update Plan' }}
            </button>
            <button type="button" class="btn btn-ghost" @click="changePlanModalOrder = null">Cancel</button>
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
import {
  isSubscriptionWash as checkSubscriptionWash,
  getOrderTotalPrice,
  getAdvancePaidAmount,
  getRestAmount,
  formatAmount,
} from '@/utils/bookingPayment';

export default {
  name: 'SuperAdminOrders',
  components: { OrderPaymentCell },
  data() {
    return {
      orders: [],
      centers: [],
      packages: [],
      customers: [],
      loading: true,
      submitting: false,
      currentPage: 1,
      itemsPerPage: 10,
      
      filters: {
        search: '',
        status: '',
        payment_status: '',
        franchisee_id: '',
        date: '',
        sortBy: 'upcoming'
      },

      showCreateModal: false,
      createForm: {
        customer_id: '',
        vehicle_id: '',
        package_id: '',
        franchisee_id: '',
        booking_date: '',
        slot_time: '09:00 AM - 11:00 AM',
        address: '',
        total_price: 0,
        payment_status: 'unpaid'
      },

      assignModalOrder: null,
      assignForm: { franchisee_id: '' },

      rescheduleModalOrder: null,
      rescheduleForm: { booking_date: '', slot_time: '' },
      blockedRescheduleDates: [],

      changePlanModalOrder: null,
      changePlanForm: { package_id: '', total_price: 0, addons: [] },
      activeTab: 'services' // 'services' | 'subscriptions'
    };
  },
  computed: {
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
    selectedCustomerVehicles() {
      if (!this.createForm.customer_id) return [];
      const customer = this.customers.find(c => c.id === this.createForm.customer_id);
      return customer ? customer.vehicles : [];
    },
    selectedBasePlan() {
      if (!this.changePlanForm.package_id) return null;
      return this.packages.find(p => p.id === this.changePlanForm.package_id) || null;
    },
    availableBasePackages() {
      return this.packages.filter(p => !p.is_addon);
    },
    addonPackages() {
      if (!this.changePlanForm.package_id) return [];
      return this.packages.filter(p => p.is_addon && p.id !== this.changePlanForm.package_id);
    },
    addonTotal() {
      return this.changePlanForm.addons.reduce((sum, a) => sum + parseFloat(a.price || 0), 0);
    },
    taxableSubtotal() {
      const base = this.selectedBasePlan ? parseFloat(this.selectedBasePlan.price) : 0;
      return base + this.addonTotal;
    },
    calculatedGst() {
      return Math.round(this.taxableSubtotal * 0.18);
    },
    calculatedTotal() {
      return Math.round(this.taxableSubtotal + this.calculatedGst);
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
    handleAction(event, o) {
      const action = event.target.value;
      event.target.value = ""; // reset dropdown
      
      if (!action) return;

      if (['assign', 'reschedule', 'change_plan', 'cancel'].includes(action)) {
        if (o.status === 'completed' || o.status === 'cancelled') {
          Swal.fire({
            icon: 'warning',
            title: 'Action Not Allowed',
            text: `Bookings that are ${o.status} cannot be edited.`
          });
          return;
        }
      }

      if (this.is26WashPlan(o) && action !== 'invoice') {
        Swal.fire({
          icon: 'warning',
          title: 'Action Not Allowed',
          text: '26-wash plan only allows invoice download once service is completed.'
        });
        return;
      }

      if (this.is4WashPlan(o) && !['reschedule', 'invoice'].includes(action)) {
        Swal.fire({
          icon: 'warning',
          title: 'Action Not Allowed',
          text: '4-wash plan only allows Reschedule and Download Invoice.'
        });
        return;
      }

      if (action === 'assign') {
        this.openAssignModal(o);
      } else if (action === 'reschedule') {
        this.openRescheduleModal(o);
      } else if (action === 'change_plan') {
        this.openChangePlanModal(o);
      } else if (action === 'cancel') {
        this.cancelOrder(o.id);
      } else if (action === 'refund') {
        this.refundOrder(o.id);
      } else if (action === 'invoice') {
        this.downloadInvoice(o.id);
      }
    },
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
      this.loading = true;
      try {
        const [ord, cnt, pkg, usr] = await Promise.all([
          axios.get('/api/super-admin/orders'),
          axios.get('/api/centers'),
          axios.get('/api/packages'),
          axios.get('/api/super-admin/users')
        ]);
        this.orders = ord.data;
        this.centers = cnt.data;
        this.packages = pkg.data;
        this.customers = usr.data.filter(u => u.role === 'customer');
      } catch (e) {
        console.error(e);
      }
      this.loading = false;
    },
    openCreateModal() {
      this.createForm = {
        customer_id: '',
        vehicle_id: '',
        package_id: '',
        franchisee_id: '',
        booking_date: '',
        slot_time: '09:00 AM - 11:00 AM',
        address: '',
        total_price: 0,
        payment_status: 'unpaid'
      };
      this.showCreateModal = true;
    },
    onCustomerChange() {
      this.createForm.vehicle_id = '';
      const customer = this.customers.find(c => c.id === this.createForm.customer_id);
      this.createForm.address = customer?.address || '';
    },
    onPackageChange() {
      if (this.createForm.package_id) {
        const pkg = this.packages.find(p => p.id === this.createForm.package_id);
        if (pkg) this.createForm.total_price = pkg.price;
      } else {
        this.createForm.total_price = 0;
      }
    },
    async createOrder() {
      this.submitting = true;
      try {
        await axios.post('/api/super-admin/orders', this.createForm);
        this.showCreateModal = false;
        this.loadData();
      } catch (e) {
        alert(e.response?.data?.message || 'Failed to create booking.');
      }
      this.submitting = false;
    },
    openAssignModal(o) {
      if (o.status === 'completed' || o.status === 'cancelled') {
        Swal.fire('Action Not Allowed', `Bookings that are ${o.status} cannot be edited.`, 'warning');
        return;
      }
      this.assignModalOrder = o;
      this.assignForm.franchisee_id = o.franchisee_id || '';
    },
    async submitAssign() {
      this.submitting = true;
      try {
        await axios.put(`/api/super-admin/orders/${this.assignModalOrder.id}/assign`, this.assignForm);
        this.assignModalOrder = null;
        this.loadData();
      } catch (e) {
        alert(e.response?.data?.message || 'Failed to assign center.');
      }
      this.submitting = false;
    },
    openRescheduleModal(o) {
      if (o.status === 'completed' || o.status === 'cancelled') {
        Swal.fire('Action Not Allowed', `Completed or cancelled washes cannot be edited or rescheduled.`, 'warning');
        return;
      }
      this.rescheduleModalOrder = o;
      this.rescheduleForm = {
        booking_date: (o.booking_date && o.booking_date >= this.minDate) ? o.booking_date : this.minDate,
        slot_time: o.slot_time
      };

      if (this.is4WashPlan(o)) {
        this.blockedRescheduleDates = (this.orders || [])
          .filter(b => b.id !== o.id && b.customer_id === o.customer_id && b.package_id === o.package_id && b.status !== 'cancelled')
          .map(b => b.booking_date)
          .filter(Boolean);
      } else {
        this.blockedRescheduleDates = [];
      }
    },
    onRescheduleDateChange() {
      if (this.is4WashPlan(this.rescheduleModalOrder) && this.rescheduleForm.booking_date) {
        if (this.blockedRescheduleDates.includes(this.rescheduleForm.booking_date)) {
          const bookedDate = this.rescheduleForm.booking_date;
          this.rescheduleForm.booking_date = '';
          Swal.fire({
            icon: 'warning',
            title: 'Date Already Booked',
            text: `Another wash for this 4-wash plan is already scheduled on ${bookedDate}. You cannot select this date.`
          });
        }
      }
    },
    async submitReschedule() {
      if (this.is4WashPlan(this.rescheduleModalOrder) && this.blockedRescheduleDates.includes(this.rescheduleForm.booking_date)) {
        Swal.fire({
          icon: 'warning',
          title: 'Date Already Booked',
          text: `Another wash for this 4-wash plan is already scheduled on ${this.rescheduleForm.booking_date}. You cannot select this date.`
        });
        return;
      }
      this.submitting = true;
      try {
        await axios.put(`/api/super-admin/orders/${this.rescheduleModalOrder.id}/reschedule`, this.rescheduleForm);
        this.rescheduleModalOrder = null;
        this.loadData();
      } catch (e) {
        alert(e.response?.data?.message || 'Failed to reschedule booking.');
      }
      this.submitting = false;
    },
    openChangePlanModal(o) {
      if (o.status === 'completed' || o.status === 'cancelled') {
        Swal.fire('Action Not Allowed', `Bookings that are ${o.status} cannot be edited.`, 'warning');
        return;
      }
      this.changePlanModalOrder = o;
      const existingAddons = o.addon_services || [];
      this.changePlanForm = {
        package_id: o.package_id || '',
        total_price: o.total_price || 0,
        addons: existingAddons.map(a => ({ ...a }))
      };
    },
    onChangePlanPackage() {
      this.changePlanForm.addons = [];
      this.recalcTotal();
    },
    isAddonSelected(pkgId) {
      return this.changePlanForm.addons.some(a => a.id === pkgId);
    },
    toggleAddon(pkg) {
      const idx = this.changePlanForm.addons.findIndex(a => a.id === pkg.id);
      if (idx >= 0) {
        this.changePlanForm.addons.splice(idx, 1);
      } else {
        this.changePlanForm.addons.push({ id: pkg.id, name: pkg.name, price: parseFloat(pkg.price) });
      }
      this.recalcTotal();
    },
    removeAddon(index) {
      this.changePlanForm.addons.splice(index, 1);
      this.recalcTotal();
    },
    recalcTotal() {
      this.changePlanForm.total_price = Math.round(this.calculatedTotal);
    },
    async submitChangePlan() {
      this.submitting = true;
      try {
        const payload = {
          package_id: this.changePlanForm.package_id,
          total_price: Math.round(Number(this.changePlanForm.total_price)),
          gst_amount: Math.round(Number(this.calculatedGst)),
          addon_services: this.changePlanForm.addons.map(a => ({ name: a.name, price: a.price })),
          addon_price: Math.round(Number(this.addonTotal))
        };
        await axios.put(`/api/super-admin/orders/${this.changePlanModalOrder.id}/change-plan`, payload);
        this.changePlanModalOrder = null;
        this.loadData();
      } catch (e) {
        alert(e.response?.data?.message || 'Failed to update plan.');
      }
      this.submitting = false;
    },
    async cancelOrder(id) {
      const order = this.orders.find(o => o.id === id);
      if (order && (order.status === 'completed' || order.status === 'cancelled')) {
        Swal.fire('Action Not Allowed', `Bookings that are ${order.status} cannot be cancelled.`, 'warning');
        return;
      }

      const result = await Swal.fire({
        title: 'Confirm Cancellation',
        text: 'Are you sure you want to cancel this booking?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: 'var(--accent-rose)',
        confirmButtonText: 'Yes, cancel it!'
      });

      if (result.isConfirmed) {
        try {
          await axios.put(`/api/super-admin/orders/${id}/cancel`);
          this.loadData();
          Swal.fire('Cancelled!', 'The booking has been cancelled.', 'success');
        } catch (e) {
          Swal.fire('Error', 'Failed to cancel booking.', 'error');
        }
      }
    },
    async refundOrder(id) {
      const result = await Swal.fire({
        title: 'Process Refund',
        text: 'Mark this cancelled booking as refunded?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: 'var(--accent-violet)',
        confirmButtonText: 'Yes, process refund'
      });

      if (result.isConfirmed) {
        try {
          await axios.put(`/api/super-admin/orders/${id}/refund`);
          this.loadData();
          Swal.fire('Refunded!', 'The booking has been marked as refunded.', 'success');
        } catch (e) {
          Swal.fire('Error', e.response?.data?.message || 'Failed to refund booking.', 'error');
        }
      }
    },
    async downloadInvoice(id) {
      try {
        const response = await axios.get(`/api/super-admin/orders/${id}/invoice`);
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
