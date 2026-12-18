<template>
  <div class="profile-page">
    <div class="profile-grid">

      <!-- Left Column: Avatar + Info -->
      <div class="profile-left">
        <div class="profile-card">
          <div class="profile-avatar-section">
            <div class="avatar-ring" @click="triggerAvatarUpload">
              <div class="avatar-inner">
                <img v-if="user.avatar" :src="'/' + user.avatar" class="avatar-photo" alt="Profile Photo" />
                <div v-else class="avatar-initials">{{ userInitial }}</div>
                <div class="avatar-cam">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                </div>
              </div>
              <input type="file" ref="avatarInput" @change="uploadAvatar" accept="image/jpeg,image/png,image/jpg,image/webp" style="display:none" />
            </div>
            <div v-if="avatarUploading" class="avatar-badge uploading">Uploading…</div>
            <div v-if="avatarMsg" :class="['avatar-badge', avatarMsgType]">{{ avatarMsg }}</div>
          </div>

          <h2 class="profile-name">{{ user.name || 'User' }}</h2>
          <span class="profile-role-badge">{{ user.role || 'customer' }}</span>

          <div class="profile-meta">
            <div class="meta-row">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 7l-10 7L2 7"/></svg>
              <span>{{ user.email || '—' }}</span>
            </div>
            <div class="meta-row" v-if="user.phone">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
              <span>{{ user.phone }}</span>
            </div>
            <div class="meta-row">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              <span>Member since {{ memberSince }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Forms -->
      <div class="profile-right">

        <!-- Update Profile -->
        <div class="form-card">
          <div class="form-card-header">
            <div class="form-icon-wrap cyan">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </div>
            <div>
              <h3>Personal Information</h3>
              <p class="text-muted" style="font-size:0.8rem;margin-top:0.15rem">Update your name, email and phone number</p>
            </div>
          </div>

          <div class="form-body">
            <div class="form-row">
              <div class="field">
                <label for="profile-name">Full Name <span class="req">*</span></label>
                <input v-model="profileForm.name" type="text" class="form-input" id="profile-name" placeholder="Full Name" />
              </div>
            </div>
            <div class="form-row two-col">
              <div class="field">
                <label for="profile-email">Email Address <span class="req">*</span></label>
                <input v-model="profileForm.email" type="email" class="form-input" id="profile-email" placeholder="Email Address" />
              </div>
              <div class="field">
                <label for="profile-phone">Mobile Number</label>
                <input v-model="profileForm.phone" type="tel" class="form-input" id="profile-phone" placeholder="Mobile Number" maxlength="10" @input="filterPhone" />
              </div>
            </div>
            <div class="form-row">
              <div class="field">
                <label for="profile-address">Default Doorstep Service Address</label>
                <textarea v-model="profileForm.address" class="form-input" id="profile-address" rows="3" placeholder="Flat/House No., Building, Street, Landmark, Area, City, Pincode" style="resize: vertical;"></textarea>
                <p class="text-muted" style="font-size:0.75rem;margin-top:0.25rem">This address will be automatically suggested when you book a car wash slot.</p>
              </div>
            </div>
            <div v-if="profileError" class="msg msg-error">{{ profileError }}</div>
            <div v-if="profileSuccess" class="msg msg-success">✓ {{ profileSuccess }}</div>
            <div class="form-actions">
              <button class="btn btn-primary btn-sm" @click="updateProfile" :disabled="profileLoading">
                <svg v-if="profileLoading" class="spin" width="16" height="16" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" fill="none" stroke-linecap="round" stroke-dasharray="31.4 31.4" /></svg>
                {{ profileLoading ? 'Saving…' : 'Save Changes' }}
              </button>
            </div>
          </div>
        </div>

        <!-- Change Password -->
        <div class="form-card">
          <div class="form-card-header">
            <div class="form-icon-wrap emerald">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>
            <div>
              <h3>Security</h3>
              <p class="text-muted" style="font-size:0.8rem;margin-top:0.15rem">Change your account password</p>
            </div>
          </div>

          <div class="form-body">
            <div class="form-row">
              <div class="field">
                <label for="current-pwd">Current Password <span class="req">*</span></label>
                <div class="input-wrapper">
                  <input v-model="passwordForm.current_password" :type="showPwd.current ? 'text' : 'password'" class="form-input" id="current-pwd" placeholder="Enter current password" />
                  <span class="pwd-toggle" @click="showPwd.current = !showPwd.current">
                    <svg v-if="!showPwd.current" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                  </span>
                </div>
              </div>
            </div>
            <div class="form-row two-col">
              <div class="field">
                <label for="new-pwd">New Password <span class="req">*</span></label>
                <div class="input-wrapper">
                  <input v-model="passwordForm.password" :type="showPwd.new ? 'text' : 'password'" class="form-input" id="new-pwd" placeholder="Min 6 characters" />
                  <span class="pwd-toggle" @click="showPwd.new = !showPwd.new">
                    <svg v-if="!showPwd.new" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                  </span>
                </div>
              </div>
              <div class="field">
                <label for="confirm-pwd">Confirm Password <span class="req">*</span></label>
                <div class="input-wrapper">
                  <input v-model="passwordForm.password_confirmation" :type="showPwd.confirm ? 'text' : 'password'" class="form-input" id="confirm-pwd" placeholder="Re-enter new password" />
                  <span class="pwd-toggle" @click="showPwd.confirm = !showPwd.confirm">
                    <svg v-if="!showPwd.confirm" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                  </span>
                </div>
              </div>
            </div>
            <div v-if="pwdError" class="msg msg-error">{{ pwdError }}</div>
            <div v-if="pwdSuccess" class="msg msg-success">✓ {{ pwdSuccess }}</div>
            <div class="form-actions">
              <button class="btn btn-primary btn-sm" @click="changePassword" :disabled="pwdLoading">
                <svg v-if="pwdLoading" class="spin" width="16" height="16" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" fill="none" stroke-linecap="round" stroke-dasharray="31.4 31.4" /></svg>
                {{ pwdLoading ? 'Updating…' : 'Update Password' }}
              </button>
            </div>
          </div>
        </div>

        <!-- Account Deletion -->
        <div v-if="user.role !== 'super_admin'" class="form-card danger-card">
          <div class="form-card-header">
            <div class="form-icon-wrap danger">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
            </div>
            <div>
              <h3>Account &amp; Data Deletion</h3>
              <p class="text-muted" style="font-size:0.8rem;margin-top:0.15rem">Request permanent deletion of your Cleanatdoorstep account</p>
            </div>
          </div>

          <div class="form-body">
            <div v-if="deletionRequest && (deletionRequest.status === 'pending' || deletionRequest.status === 'in_review')" class="deletion-status-box">
              <div class="deletion-status-head">
                <strong>Deletion Request {{ deletionRequest.status === 'in_review' ? 'In Review' : 'Pending Verification' }}</strong>
                <span class="deletion-ref">{{ deletionRequest.reference_code }}</span>
              </div>
              <p class="text-muted" style="font-size:0.84rem;margin:0.45rem 0 0.85rem;line-height:1.55;">
                Your request was submitted on {{ formatDateTime(deletionRequest.created_at) }}. Our team will verify and permanently delete your account within 7 business days.
              </p>
              <button
                v-if="deletionRequest.status === 'pending'"
                type="button"
                class="btn btn-outline btn-sm"
                :disabled="deletionLoading"
                @click="cancelDeletionRequest"
              >
                {{ deletionLoading ? 'Cancelling…' : 'Cancel Deletion Request' }}
              </button>
            </div>

            <div v-else>
              <p class="text-muted" style="font-size:0.85rem;line-height:1.6;margin:0 0 0.85rem;">
                Deleting your account permanently removes your profile, saved vehicles, wishlist, E-Points wallet, bank/UPI details, and active sessions. Completed payment/GST records may be retained in archived form for up to 7 years for statutory compliance.
              </p>
              <div v-if="deletionRequest && deletionRequest.status === 'rejected'" class="msg msg-error" style="margin-bottom:0.85rem;">
                Previous request ({{ deletionRequest.reference_code }}) was rejected{{ deletionRequest.admin_notes ? ': ' + deletionRequest.admin_notes : '.' }}
              </div>
              <div v-if="deletionMsg" :class="['msg', deletionMsgType === 'error' ? 'msg-error' : 'msg-success']">{{ deletionMsg }}</div>
              <div class="form-actions" style="justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
                <router-link to="/delete-account" class="text-muted" style="font-size:0.82rem;text-decoration:underline;">View full deletion &amp; retention policy</router-link>
                <button type="button" class="btn btn-danger-outline btn-sm" @click="openDeletionModal">
                  Request Account Deletion
                </button>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- Account Deletion Confirmation Modal -->
    <div v-if="showDeletionModal" class="modal-overlay" @click.self="showDeletionModal = false">
      <div class="modal-content" style="max-width:500px;width:94%;">
        <div class="modal-header" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
          <h3 style="margin:0;">Request Account Deletion</h3>
          <button type="button" class="close-btn" @click="showDeletionModal = false">&times;</button>
        </div>
        <p class="text-muted" style="font-size:0.86rem;line-height:1.6;margin-bottom:1rem;">
          Your Cleanatdoorstep account (<strong>{{ user.email }}</strong>) and associated personal data will be verified by our admin team and permanently deleted within 7 business days.
        </p>
        <div class="field" style="margin-bottom:1rem;">
          <label for="deletion-reason">Reason for leaving (Optional)</label>
          <textarea
            id="deletion-reason"
            v-model="deletionForm.reason"
            class="form-input"
            rows="3"
            placeholder="Let us know why you are deleting your account..."
            style="resize:vertical;"
          ></textarea>
        </div>
        <label class="deletion-confirm-check">
          <input type="checkbox" v-model="deletionForm.confirm_deletion" />
          <span>I understand that once processed, my account and personal data cannot be recovered.</span>
        </label>
        <div v-if="deletionModalError" class="msg msg-error" style="margin-top:0.75rem;">{{ deletionModalError }}</div>
        <div style="display:flex;justify-content:flex-end;gap:0.75rem;margin-top:1.25rem;">
          <button type="button" class="btn btn-ghost btn-sm" @click="showDeletionModal = false">Cancel</button>
          <button type="button" class="btn btn-danger btn-sm" :disabled="deletionLoading" @click="submitDeletionRequest">
            {{ deletionLoading ? 'Submitting…' : 'Confirm Deletion Request' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
export default {
  name: 'CustomerProfile',
  data() {
    return {
      user: JSON.parse(localStorage.getItem('auth_user') || '{}'),
      profileForm: { name: '', email: '', phone: '', address: '' },
      passwordForm: { current_password: '', password: '', password_confirmation: '' },
      profileLoading: false, profileError: '', profileSuccess: '',
      pwdLoading: false, pwdError: '', pwdSuccess: '',
      avatarUploading: false, avatarMsg: '', avatarMsgType: '',
      showPwd: { current: false, new: false, confirm: false },
      deletionRequest: null,
      deletionLoading: false,
      deletionMsg: '',
      deletionMsgType: 'success',
      showDeletionModal: false,
      deletionModalError: '',
      deletionForm: { reason: '', confirm_deletion: false },
    };
  },
  computed: {
    userInitial() {
      return this.user.name ? this.user.name.charAt(0).toUpperCase() : 'U';
    },
    memberSince() {
      if (!this.user.created_at) return '—';
      return new Date(this.user.created_at).toLocaleDateString('en-IN', { month: 'short', year: 'numeric' });
    },
  },
  mounted() {
    this.loadProfile();
    this.loadDeletionStatus();
  },
  methods: {
    async loadProfile() {
      try {
        const { data } = await axios.get('/api/auth/me');
        this.user = data;
        localStorage.setItem('auth_user', JSON.stringify(data));
      } catch (e) {}
      this.profileForm.name = this.user.name || '';
      this.profileForm.email = this.user.email || '';
      this.profileForm.phone = this.user.phone || '';
      this.profileForm.address = this.user.address || '';
    },

    filterPhone() {
      this.profileForm.phone = this.profileForm.phone.replace(/[^0-9]/g, '');
    },

    triggerAvatarUpload() {
      this.$refs.avatarInput.click();
    },

    async uploadAvatar(e) {
      const file = e.target.files[0];
      if (!file) return;
      this.avatarUploading = true;
      this.avatarMsg = '';
      const formData = new FormData();
      formData.append('avatar', file);
      try {
        const { data } = await axios.post('/api/auth/avatar', formData, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });
        this.user.avatar = data.avatar;
        this.user = { ...this.user, ...data.user };
        localStorage.setItem('auth_user', JSON.stringify(this.user));
        window.dispatchEvent(new Event('user-updated'));
        this.avatarMsg = 'Photo updated!';
        this.avatarMsgType = 'success';
      } catch (err) {
        const errs = err.response?.data?.errors;
        this.avatarMsg = errs ? Object.values(errs).flat().join(' ') : (err.response?.data?.message || 'Upload failed.');
        this.avatarMsgType = 'error';
      } finally {
        this.avatarUploading = false;
        this.$refs.avatarInput.value = '';
      }
    },

    async updateProfile() {
      this.profileError = ''; this.profileSuccess = ''; this.profileLoading = true;
      try {
        const { data } = await axios.put('/api/auth/profile', this.profileForm);
        this.user = data.user;
        localStorage.setItem('auth_user', JSON.stringify(data.user));
        window.dispatchEvent(new Event('user-updated'));
        this.profileSuccess = data.message || 'Profile updated!';
      } catch (err) {
        const errs = err.response?.data?.errors;
        this.profileError = errs ? Object.values(errs).flat().join(' ') : (err.response?.data?.message || 'Update failed.');
      } finally { this.profileLoading = false; }
    },

    async changePassword() {
      this.pwdError = ''; this.pwdSuccess = ''; this.pwdLoading = true;
      if (!this.passwordForm.current_password || !this.passwordForm.password || !this.passwordForm.password_confirmation) {
        this.pwdError = 'All password fields are required.';
        this.pwdLoading = false;
        return;
      }
      if (this.passwordForm.password.length < 6) {
        this.pwdError = 'New password must be at least 6 characters.';
        this.pwdLoading = false;
        return;
      }
      if (this.passwordForm.password !== this.passwordForm.password_confirmation) {
        this.pwdError = 'New passwords do not match.';
        this.pwdLoading = false;
        return;
      }
      try {
        const { data } = await axios.put('/api/auth/password', this.passwordForm);
        this.pwdSuccess = data.message || 'Password changed!';
        this.passwordForm = { current_password: '', password: '', password_confirmation: '' };
      } catch (err) {
        const errs = err.response?.data?.errors;
        this.pwdError = errs ? Object.values(errs).flat().join(' ') : (err.response?.data?.message || 'Password change failed.');
      } finally { this.pwdLoading = false; }
    },

    formatDateTime(d) {
      if (!d) return '—';
      return new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
    },

    async loadDeletionStatus() {
      try {
        const { data } = await axios.get('/api/auth/deletion-request');
        this.deletionRequest = data.request || null;
      } catch (e) {}
    },

    openDeletionModal() {
      this.deletionModalError = '';
      this.deletionForm = { reason: '', confirm_deletion: false };
      this.showDeletionModal = true;
    },

    async submitDeletionRequest() {
      this.deletionModalError = '';
      if (!this.deletionForm.confirm_deletion) {
        this.deletionModalError = 'Please confirm that you understand deletion is permanent.';
        return;
      }
      this.deletionLoading = true;
      try {
        const { data } = await axios.post('/api/auth/deletion-request', {
          reason: this.deletionForm.reason,
          confirm_deletion: this.deletionForm.confirm_deletion,
          source: 'web_profile',
        });
        this.deletionRequest = data.request;
        this.showDeletionModal = false;
        this.deletionMsg = data.message;
        this.deletionMsgType = 'success';
      } catch (err) {
        const errs = err.response?.data?.errors;
        this.deletionModalError = errs
          ? Object.values(errs).flat().join(' ')
          : (err.response?.data?.message || 'Failed to submit deletion request.');
      } finally {
        this.deletionLoading = false;
      }
    },

    async cancelDeletionRequest() {
      this.deletionLoading = true;
      this.deletionMsg = '';
      try {
        const { data } = await axios.delete('/api/auth/deletion-request');
        this.deletionRequest = data.request;
        this.deletionMsg = data.message || 'Deletion request cancelled.';
        this.deletionMsgType = 'success';
      } catch (err) {
        this.deletionMsg = err.response?.data?.message || 'Failed to cancel deletion request.';
        this.deletionMsgType = 'error';
      } finally {
        this.deletionLoading = false;
      }
    },
  },
};
</script>

<style scoped>
/* ── Grid Layout ─────────────────────────────── */
.profile-grid {
  display: grid;
  grid-template-columns: 300px 1fr;
  gap: 1.75rem;
  align-items: start;
}

@media (max-width: 900px) {
  .profile-grid { grid-template-columns: 1fr; }
}

/* ── Left Column: Profile Card ────────────────── */
.profile-card {
  background: var(--bg-glass);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  padding: 2rem 1.5rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  position: sticky;
  top: 2rem;
}

/* ── Avatar ────────────────────────────────────── */
.avatar-ring {
  position: relative;
  width: 110px;
  height: 110px;
  border-radius: 50%;
  padding: 4px;
  background: linear-gradient(135deg, var(--accent-cyan), var(--accent-emerald));
  cursor: pointer;
  margin-bottom: 0.5rem;
}

.avatar-inner {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  overflow: hidden;
  position: relative;
  background: var(--bg-secondary);
}

.avatar-photo {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.avatar-initials {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2.5rem;
  font-weight: 800;
  color: var(--accent-cyan);
  background: var(--bg-secondary);
}

.avatar-cam {
  position: absolute;
  inset: 0;
  background: rgba(0,0,0,0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  opacity: 0;
  transition: opacity 0.25s ease;
  border-radius: 50%;
}

.avatar-ring:hover .avatar-cam {
  opacity: 1;
}

.avatar-badge {
  font-size: 0.75rem;
  padding: 0.2rem 0.75rem;
  border-radius: var(--radius-full);
  font-weight: 600;
}
.avatar-badge.success { color: var(--accent-emerald); background: rgba(16,185,129,0.12); }
.avatar-badge.error { color: #ef4444; background: rgba(239,68,68,0.1); }
.avatar-badge.uploading { color: var(--accent-amber); background: rgba(245,158,11,0.12); }

.profile-name {
  font-size: 1.3rem;
  font-weight: 700;
  margin: 0.75rem 0 0.35rem;
}

.profile-role-badge {
  display: inline-block;
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1px;
  padding: 0.2rem 0.85rem;
  border-radius: var(--radius-full);
  background: rgba(6,182,212,0.12);
  color: var(--accent-cyan);
  margin-bottom: 1.25rem;
}

.profile-meta {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  border-top: 1px solid var(--border-color);
  padding-top: 1.25rem;
}

.meta-row {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  font-size: 0.85rem;
  color: var(--text-secondary);
}

.meta-row svg {
  flex-shrink: 0;
  color: var(--text-muted);
}

/* ── Right Column: Form Cards ─────────────────── */
.form-card {
  background: var(--bg-glass);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  overflow: hidden;
}

.form-card + .form-card {
  margin-top: 1.5rem;
}

.form-card:hover {
  border-color: var(--border-glow);
  box-shadow: var(--shadow-glow);
}

.form-card-header {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid var(--border-color);
}

.form-card-header h3 {
  font-size: 1.05rem;
  margin: 0;
}

.form-icon-wrap {
  width: 42px;
  height: 42px;
  border-radius: var(--radius-md);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.form-icon-wrap.cyan {
  background: rgba(6,182,212,0.12);
  color: var(--accent-cyan);
}
.form-icon-wrap.emerald {
  background: rgba(16,185,129,0.12);
  color: var(--accent-emerald);
}

.form-body {
  padding: 1.5rem;
}

.form-row {
  margin-bottom: 1rem;
}

.form-row.two-col {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

@media (max-width: 600px) {
  .form-row.two-col { grid-template-columns: 1fr; }
}

.field label {
  display: block;
  font-size: 0.82rem;
  font-weight: 600;
  color: var(--text-secondary);
  margin-bottom: 0.35rem;
}

.req {
  color: #ef4444;
  font-weight: 700;
}

.input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}
.input-wrapper .form-input {
  padding-right: 2.5rem;
}
.pwd-toggle {
  position: absolute;
  right: 12px;
  cursor: pointer;
  color: var(--text-muted);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: color 0.2s;
}
.pwd-toggle:hover {
  color: var(--accent-cyan);
}

.msg {
  font-size: 0.82rem;
  padding: 0.5rem 0.75rem;
  border-radius: var(--radius-sm, 8px);
  margin-bottom: 0.75rem;
}
.msg-error {
  color: #ef4444;
  background: rgba(239,68,68,0.08);
  border: 1px solid rgba(239,68,68,0.2);
}
.msg-success {
  color: var(--accent-emerald);
  background: rgba(16,185,129,0.08);
  border: 1px solid rgba(16,185,129,0.2);
}

.form-actions {
  display: flex;
  justify-content: flex-end;
}

.form-actions .btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.spin {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.form-icon-wrap.danger {
  background: rgba(239, 68, 68, 0.12);
  color: #ef4444;
}

.danger-card {
  border-color: rgba(239, 68, 68, 0.25);
}

.btn-danger-outline {
  background: rgba(239, 68, 68, 0.1);
  color: #ef4444;
  border: 1px solid rgba(239, 68, 68, 0.4);
  cursor: pointer;
}

.btn-danger-outline:hover {
  background: #dc2626;
  color: #ffffff;
}

.btn-danger {
  background: #dc2626;
  color: #ffffff;
  border: none;
  cursor: pointer;
}

.btn-danger:hover:not(:disabled) {
  background: #b91c1c;
}

.deletion-status-box {
  background: rgba(245, 158, 11, 0.08);
  border: 1px solid rgba(245, 158, 11, 0.3);
  border-radius: 10px;
  padding: 1rem;
}

.deletion-status-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.deletion-ref {
  font-size: 0.78rem;
  font-weight: 700;
  padding: 0.2rem 0.65rem;
  border-radius: 999px;
  background: rgba(245, 158, 11, 0.18);
  color: var(--accent-amber);
}

.deletion-confirm-check {
  display: flex;
  align-items: flex-start;
  gap: 0.6rem;
  font-size: 0.84rem;
  line-height: 1.5;
  color: var(--text-secondary);
  cursor: pointer;
  padding: 0.7rem 0.85rem;
  border-radius: 8px;
  background: rgba(239, 68, 68, 0.07);
  border: 1px solid rgba(239, 68, 68, 0.25);
}

.deletion-confirm-check input {
  margin-top: 0.2rem;
  flex-shrink: 0;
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
