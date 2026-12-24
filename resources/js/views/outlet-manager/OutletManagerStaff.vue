<template>
  <div>
    <div class="flex justify-between items-center" style="margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
      <div>
        <h3>Outlet Staff Management</h3>
        <p class="text-muted" style="font-size: 0.85rem;">Manage washers, detailers, supervisors, and support staff at your outlet.</p>
      </div>
      <button class="btn btn-primary btn-sm" @click="openAddModal">+ Add Staff Member</button>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-3 gap-3" style="margin-bottom: 1.25rem;">
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald);">👥</div>
        <div class="stat-value">{{ activeCount }}</div>
        <div class="stat-label">Active Staff</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(245, 158, 11, 0.15); color: var(--accent-amber);">🧼</div>
        <div class="stat-value">{{ washerCount }}</div>
        <div class="stat-label">Washers / Detailers</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(6, 182, 212, 0.15); color: var(--accent-cyan);">💵</div>
        <div class="stat-value">₹{{ monthlyPayroll.toLocaleString('en-IN') }}</div>
        <div class="stat-label">Active Monthly Payroll</div>
      </div>
    </div>

    <!-- Filters -->
    <div class="glass-card" style="margin-bottom: 1.25rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
      <input v-model="search" class="form-input" style="flex: 1; min-width: 220px;" placeholder="Search staff by name, phone, or email..." />
      <select v-model="roleFilter" class="form-select" style="width: 170px;">
        <option value="">All Designations</option>
        <option value="washer">Washer</option>
        <option value="detailer">Detailer</option>
        <option value="supervisor">Supervisor</option>
        <option value="receptionist">Receptionist</option>
        <option value="helper">Helper</option>
        <option value="other">Other</option>
      </select>
      <select v-model="statusFilter" class="form-select" style="width: 150px;">
        <option value="">All Statuses</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>
    </div>

    <div v-if="loading" class="text-center text-muted" style="padding: 3rem;">Loading outlet staff...</div>

    <div v-else>
      <div v-if="filteredStaff.length" class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Staff Member</th>
              <th>Role</th>
              <th>Contact</th>
              <th>Monthly Salary</th>
              <th>Joined</th>
              <th>Wash Assignment</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="s in filteredStaff" :key="s.id">
              <td style="font-weight: 600; color: var(--text-primary);">{{ s.name }}</td>
              <td><span class="badge badge-cyan">{{ s.role_title }}</span></td>
              <td>
                <div>{{ s.phone || 'N/A' }}</div>
                <div class="text-muted" style="font-size: 0.75rem;">{{ s.email || '-' }}</div>
              </td>
              <td>₹{{ Number(s.salary || 0).toLocaleString('en-IN') }}</td>
              <td>{{ s.joining_date || '-' }}</td>
              <td>
                <span v-if="s.washer_id" class="badge badge-emerald">Enabled</span>
                <span v-else class="text-muted" style="font-size: 0.8rem;">Staff Only</span>
              </td>
              <td>
                <span class="badge" :class="s.status === 'active' ? 'badge-emerald' : 'badge-amber'">{{ s.status }}</span>
              </td>
              <td>
                <div class="flex gap-1">
                  <button class="btn btn-outline btn-sm" style="padding: 0.25rem 0.5rem;" @click="openEditModal(s)">✏️</button>
                  <button class="btn btn-ghost btn-sm text-danger" style="padding: 0.25rem 0.5rem;" @click="deleteStaff(s)">🗑️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="empty-state">
        <div class="empty-icon">👥</div>
        <p>No staff members found for this outlet.</p>
      </div>
    </div>

    <!-- Add / Edit Staff Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
      <div class="modal-content" style="max-width: 580px;">
        <h3>{{ isEdit ? 'Update Staff Member' : 'Add Outlet Staff Member' }}</h3>
        <div v-if="error" class="alert alert-error">{{ error }}</div>

        <form @submit.prevent="saveStaff">
          <div class="grid grid-2 gap-2">
            <div class="form-group">
              <label>Full Name *</label>
              <input v-model="form.name" class="form-input" required />
            </div>
            <div class="form-group">
              <label>Designation *</label>
              <select v-model="form.role_title" class="form-select" required>
                <option value="washer">Washer</option>
                <option value="detailer">Detailer</option>
                <option value="supervisor">Supervisor</option>
                <option value="receptionist">Receptionist</option>
                <option value="helper">Helper</option>
                <option value="other">Other</option>
              </select>
            </div>
          </div>

          <div class="grid grid-2 gap-2">
            <div class="form-group">
              <label>Phone Number</label>
              <input v-model="form.phone" type="tel" class="form-input" />
            </div>
            <div class="form-group">
              <label>Email {{ form.enable_washer_account ? '*' : '' }}</label>
              <input v-model="form.email" type="email" class="form-input" :required="form.enable_washer_account" />
            </div>
          </div>

          <div class="grid grid-3 gap-2">
            <div class="form-group">
              <label>Monthly Salary (₹)</label>
              <input v-model.number="form.salary" type="number" min="0" step="100" class="form-input" />
            </div>
            <div class="form-group">
              <label>Joining Date</label>
              <input v-model="form.joining_date" type="date" class="form-input" />
            </div>
            <div class="form-group">
              <label>Status *</label>
              <select v-model="form.status" class="form-select" required>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
          </div>

          <div v-if="!isEdit" style="margin-bottom: 1rem; padding: 0.75rem; border: 1px dashed var(--border-color); border-radius: 8px;">
            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; margin-bottom: 0;">
              <input type="checkbox" v-model="form.enable_washer_account" />
              <span>Enable Washer App Login &amp; Wash Assignment</span>
            </label>
            <div v-if="form.enable_washer_account" class="form-group" style="margin-top: 0.75rem; margin-bottom: 0;">
              <label>Washer Login Password *</label>
              <input v-model="form.password" type="password" class="form-input" placeholder="Min 6 characters" :required="form.enable_washer_account" />
            </div>
          </div>

          <div class="form-group">
            <label>Notes</label>
            <textarea v-model="form.notes" class="form-textarea" placeholder="Shift timing, ID details, skills..."></textarea>
          </div>

          <div class="flex gap-2" style="margin-top: 1.25rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">
              {{ submitting ? 'Saving...' : 'Save Staff' }}
            </button>
            <button type="button" class="btn btn-ghost" @click="showModal = false">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import Swal from 'sweetalert2';

export default {
  name: 'OutletManagerStaff',
  data() {
    return {
      staff: [],
      loading: true,
      search: '',
      roleFilter: '',
      statusFilter: '',
      showModal: false,
      isEdit: false,
      editingId: null,
      submitting: false,
      error: '',
      form: {
        name: '',
        phone: '',
        email: '',
        role_title: 'washer',
        salary: 0,
        joining_date: new Date().toISOString().slice(0, 10),
        status: 'active',
        notes: '',
        enable_washer_account: false,
        password: '',
      },
    };
  },
  computed: {
    activeCount() {
      return this.staff.filter(s => s.status === 'active').length;
    },
    washerCount() {
      return this.staff.filter(s => ['washer', 'detailer'].includes(s.role_title) || s.washer_id).length;
    },
    monthlyPayroll() {
      return this.staff
        .filter(s => s.status === 'active')
        .reduce((sum, s) => sum + Number(s.salary || 0), 0);
    },
    filteredStaff() {
      const q = this.search.trim().toLowerCase();
      return (this.staff || []).filter(s => {
        if (this.roleFilter && s.role_title !== this.roleFilter) return false;
        if (this.statusFilter && s.status !== this.statusFilter) return false;
        if (!q) return true;
        return (
          (s.name || '').toLowerCase().includes(q) ||
          (s.phone || '').toLowerCase().includes(q) ||
          (s.email || '').toLowerCase().includes(q)
        );
      });
    },
  },
  methods: {
    async loadStaff() {
      this.loading = true;
      try {
        const { data } = await axios.get('/api/outlet-manager/staff');
        this.staff = data;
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
      this.form = {
        name: '',
        phone: '',
        email: '',
        role_title: 'washer',
        salary: 0,
        joining_date: new Date().toISOString().slice(0, 10),
        status: 'active',
        notes: '',
        enable_washer_account: false,
        password: '',
      };
      this.showModal = true;
    },
    openEditModal(s) {
      this.isEdit = true;
      this.editingId = s.id;
      this.error = '';
      this.form = {
        name: s.name,
        phone: s.phone || '',
        email: s.email || '',
        role_title: s.role_title || 'washer',
        salary: s.salary || 0,
        joining_date: s.joining_date || '',
        status: s.status || 'active',
        notes: s.notes || '',
        enable_washer_account: Boolean(s.washer_id),
        password: '',
      };
      this.showModal = true;
    },
    async saveStaff() {
      this.submitting = true;
      this.error = '';
      try {
        if (this.isEdit) {
          await axios.put(`/api/outlet-manager/staff/${this.editingId}`, this.form);
        } else {
          await axios.post('/api/outlet-manager/staff', this.form);
        }
        this.showModal = false;
        await this.loadStaff();
      } catch (e) {
        const errs = e.response?.data?.errors;
        this.error = errs ? Object.values(errs).flat()[0] : (e.response?.data?.message || 'Failed to save staff member.');
      } finally {
        this.submitting = false;
      }
    },
    async deleteStaff(s) {
      const res = await Swal.fire({ title: `Remove ${s.name}?`, icon: 'warning', showCancelButton: true, confirmButtonText: 'Remove' });
      if (!res.isConfirmed) return;
      await axios.delete(`/api/outlet-manager/staff/${s.id}`);
      await this.loadStaff();
    },
  },
  mounted() {
    this.loadStaff();
  },
};
</script>
