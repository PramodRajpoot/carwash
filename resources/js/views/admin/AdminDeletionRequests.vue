<template>
  <div class="deletion-admin-page">
    <div class="flex justify-between items-center" style="margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
      <div>
        <h3 style="margin:0 0 0.25rem;">Account Deletion Requests</h3>
        <p class="text-muted" style="font-size:0.85rem;margin:0;">
          Verify and process user account &amp; data deletion requests from the mobile app, web profile, and public deletion page.
        </p>
      </div>
      <div class="flex gap-1" style="flex-wrap:wrap;">
        <button
          v-for="tab in statusTabs"
          :key="tab.val"
          class="btn btn-sm"
          :class="filters.status === tab.val ? 'btn-primary' : 'btn-ghost'"
          @click="changeStatusFilter(tab.val)"
        >
          {{ tab.label }} ({{ counts[tab.val] ?? 0 }})
        </button>
      </div>
    </div>

    <!-- Search Bar -->
    <div class="glass-card" style="margin-bottom:1.25rem;display:flex;gap:0.75rem;flex-wrap:wrap;align-items:center;">
      <div style="flex:1;min-width:240px;">
        <input
          v-model="filters.search"
          type="text"
          class="form-input"
          placeholder="Search by reference code, name, email, or phone..."
          @keyup.enter="fetchRequests(1)"
        />
      </div>
      <button class="btn btn-primary btn-sm" @click="fetchRequests(1)">Search</button>
      <button v-if="filters.search" class="btn btn-ghost btn-sm" @click="filters.search = ''; fetchRequests(1)">Reset</button>
    </div>

    <!-- Requests List -->
    <div class="glass-card">
      <div v-if="loading" class="text-muted" style="text-align:center;padding:2.5rem;">Loading deletion requests…</div>
      <div v-else-if="requests.length === 0" class="text-muted" style="text-align:center;padding:2.5rem;">
        No account deletion requests found for this filter.
      </div>
      <div v-else class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Reference &amp; Source</th>
              <th>Requester</th>
              <th>Matched Account</th>
              <th>Reason &amp; Notes</th>
              <th>Status</th>
              <th>Submitted</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="req in requests" :key="req.id">
              <td>
                <div style="font-weight:700;color:var(--accent-cyan);font-size:0.85rem;">{{ req.reference_code }}</div>
                <div class="text-muted" style="font-size:0.75rem;margin-top:0.2rem;">{{ formatSource(req.source) }}</div>
              </td>
              <td>
                <div style="font-weight:600;color:var(--text-primary);">{{ req.name }}</div>
                <div style="font-size:0.82rem;">{{ req.email }}</div>
                <div class="text-muted" style="font-size:0.76rem;">{{ req.phone || 'No phone' }}</div>
              </td>
              <td>
                <div v-if="req.user">
                  <span class="badge badge-cyan" style="font-size:0.72rem;text-transform:capitalize;">
                    {{ req.user.role }} #{{ req.user.id }}
                  </span>
                  <div class="text-muted" style="font-size:0.75rem;margin-top:0.25rem;">
                    Bookings: {{ req.user.bookings_count ?? 0 }} • Vehicles: {{ req.user.vehicles_count ?? 0 }}
                  </div>
                </div>
                <span v-else class="text-muted" style="font-size:0.78rem;">
                  {{ req.status === 'completed' ? 'Account Deleted' : 'No active match' }}
                </span>
              </td>
              <td style="max-width:240px;">
                <div v-if="req.reason" style="font-size:0.82rem;white-space:pre-wrap;line-height:1.45;">{{ req.reason }}</div>
                <div v-else class="text-muted" style="font-size:0.78rem;">No reason provided</div>
                <div v-if="req.admin_notes" class="text-muted" style="font-size:0.75rem;margin-top:0.35rem;border-top:1px solid var(--border-color);padding-top:0.3rem;">
                  <strong>Admin:</strong> {{ req.admin_notes }}
                </div>
              </td>
              <td>
                <span :class="['badge', statusBadgeClass(req.status)]" style="text-transform:capitalize;">
                  {{ req.status.replace('_', ' ') }}
                </span>
                <div v-if="req.processed_at" class="text-muted" style="font-size:0.72rem;margin-top:0.25rem;">
                  {{ formatDate(req.processed_at) }}
                </div>
              </td>
              <td style="font-size:0.82rem;">{{ formatDate(req.created_at) }}</td>
              <td>
                <div v-if="req.status === 'pending' || req.status === 'in_review'" class="flex gap-1" style="flex-wrap:wrap;">
                  <button
                    class="btn btn-sm btn-danger"
                    title="Verify and permanently delete account"
                    @click="openActionModal(req, 'approve')"
                  >
                    Approve &amp; Delete
                  </button>
                  <button
                    v-if="req.status === 'pending'"
                    class="btn btn-sm btn-outline"
                    @click="markInReview(req)"
                  >
                    In Review
                  </button>
                  <button
                    class="btn btn-sm btn-ghost text-danger"
                    @click="openActionModal(req, 'reject')"
                  >
                    Reject
                  </button>
                </div>
                <span v-else class="text-muted" style="font-size:0.78rem;">
                  {{ req.processed_by?.name ? 'By ' + req.processed_by.name : 'Closed' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="pagination.total > 0" class="flex justify-between items-center" style="margin-top:1rem;padding:0.5rem;flex-wrap:wrap;gap:1rem;border-top:1px solid var(--border-color);">
        <span class="text-muted" style="font-size:0.84rem;">
          Showing {{ (pagination.current_page - 1) * pagination.per_page + 1 }} to {{ Math.min(pagination.current_page * pagination.per_page, pagination.total) }} of {{ pagination.total }}
        </span>
        <div class="flex gap-1" v-if="pagination.last_page > 1">
          <button class="btn btn-sm btn-outline" :disabled="pagination.current_page === 1" @click="fetchRequests(pagination.current_page - 1)">Prev</button>
          <button class="btn btn-sm btn-outline" :disabled="pagination.current_page === pagination.last_page" @click="fetchRequests(pagination.current_page + 1)">Next</button>
        </div>
      </div>
    </div>

    <!-- Action Confirmation Modal -->
    <div v-if="modal.open" class="modal-overlay" @click.self="closeActionModal">
      <div class="modal-content" style="max-width:480px;width:94%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
          <h3 style="margin:0;">
            {{ modal.mode === 'approve' ? 'Approve & Delete User Account' : 'Reject Deletion Request' }}
          </h3>
          <button type="button" class="close-btn" @click="closeActionModal">&times;</button>
        </div>

        <p class="text-muted" style="font-size:0.85rem;line-height:1.55;margin-bottom:1rem;">
          <template v-if="modal.mode === 'approve'">
            This will permanently delete the Cleanatdoorstep account for <strong>{{ modal.request?.email }}</strong> (vehicles, wallet, wishlists, tokens, and profile data) and mark request <strong>{{ modal.request?.reference_code }}</strong> as completed.
          </template>
          <template v-else>
            Reject deletion request <strong>{{ modal.request?.reference_code }}</strong> for <strong>{{ modal.request?.email }}</strong> and notify the requester.
          </template>
        </p>

        <div class="form-group">
          <label style="font-size:0.84rem;font-weight:600;display:block;margin-bottom:0.35rem;">Admin Notes (Optional)</label>
          <textarea
            v-model="modal.notes"
            class="form-input"
            rows="3"
            :placeholder="modal.mode === 'approve' ? 'Verification notes...' : 'Reason for rejecting request...'"
          ></textarea>
        </div>

        <div v-if="modal.error" class="alert alert-error" style="margin-top:0.75rem;">{{ modal.error }}</div>

        <div style="display:flex;justify-content:flex-end;gap:0.75rem;margin-top:1.25rem;">
          <button type="button" class="btn btn-ghost btn-sm" @click="closeActionModal">Cancel</button>
          <button
            type="button"
            class="btn btn-sm"
            :class="modal.mode === 'approve' ? 'btn-danger' : 'btn-primary'"
            :disabled="modal.saving"
            @click="confirmModalAction"
          >
            {{ modal.saving ? 'Processing…' : (modal.mode === 'approve' ? 'Confirm Permanent Deletion' : 'Confirm Reject') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  name: 'AdminDeletionRequests',
  data() {
    return {
      loading: true,
      requests: [],
      counts: { all: 0, pending: 0, in_review: 0, completed: 0, rejected: 0, cancelled: 0 },
      filters: { status: 'all', search: '' },
      pagination: { current_page: 1, last_page: 1, total: 0, per_page: 15 },
      statusTabs: [
        { val: 'all', label: 'All' },
        { val: 'pending', label: 'Pending' },
        { val: 'in_review', label: 'In Review' },
        { val: 'completed', label: 'Completed' },
        { val: 'rejected', label: 'Rejected' },
      ],
      modal: { open: false, mode: 'approve', request: null, notes: '', saving: false, error: '' },
    };
  },
  computed: {
    apiBase() {
      return this.$route.path.startsWith('/super-admin')
        ? '/api/super-admin/deletion-requests'
        : '/api/admin/deletion-requests';
    },
  },
  mounted() {
    this.fetchRequests(1);
  },
  methods: {
    changeStatusFilter(val) {
      this.filters.status = val;
      this.fetchRequests(1);
    },
    async fetchRequests(page = 1) {
      this.loading = true;
      try {
        const { data } = await axios.get(this.apiBase, {
          params: {
            page,
            status: this.filters.status,
            search: this.filters.search,
            per_page: this.pagination.per_page,
          },
        });
        this.requests = data.requests?.data || [];
        this.counts = data.counts || this.counts;
        this.pagination = {
          current_page: data.requests?.current_page || 1,
          last_page: data.requests?.last_page || 1,
          total: data.requests?.total || 0,
          per_page: data.requests?.per_page || 15,
        };
      } catch (e) {
        console.error('Failed to load deletion requests:', e);
      } finally {
        this.loading = false;
      }
    },
    formatSource(src) {
      const map = {
        web_public: '🌐 Public Webpage',
        web_profile: '💻 Web Profile',
        mobile_app: '📱 Mobile App',
      };
      return map[src] || src;
    },
    statusBadgeClass(status) {
      return {
        pending: 'badge-amber',
        in_review: 'badge-cyan',
        completed: 'badge-emerald',
        rejected: 'badge-rose',
        cancelled: 'badge-secondary',
      }[status] || 'badge-amber';
    },
    formatDate(d) {
      if (!d) return '—';
      return new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
    },
    async markInReview(req) {
      try {
        await axios.put(`${this.apiBase}/${req.id}`, { status: 'in_review' });
        await this.fetchRequests(this.pagination.current_page);
      } catch (e) {
        console.error('Failed to mark in review:', e);
      }
    },
    openActionModal(req, mode) {
      this.modal = { open: true, mode, request: req, notes: '', saving: false, error: '' };
    },
    closeActionModal() {
      this.modal.open = false;
    },
    async confirmModalAction() {
      this.modal.error = '';
      this.modal.saving = true;
      try {
        if (this.modal.mode === 'approve') {
          await axios.post(`${this.apiBase}/${this.modal.request.id}/approve-delete`, {
            admin_notes: this.modal.notes,
          });
        } else {
          await axios.put(`${this.apiBase}/${this.modal.request.id}`, {
            status: 'rejected',
            admin_notes: this.modal.notes,
          });
        }
        this.modal.open = false;
        await this.fetchRequests(this.pagination.current_page);
      } catch (err) {
        this.modal.error = err.response?.data?.message || 'Action failed. Please try again.';
      } finally {
        this.modal.saving = false;
      }
    },
  },
};
</script>

<style scoped>
.btn-danger {
  background: #dc2626;
  color: #ffffff;
  border: none;
  cursor: pointer;
}
.btn-danger:hover:not(:disabled) {
  background: #b91c1c;
}
.close-btn {
  background: none;
  border: none;
  color: var(--text-muted);
  font-size: 1.5rem;
  cursor: pointer;
  line-height: 1;
}
</style>
