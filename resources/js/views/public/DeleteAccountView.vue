<template>
  <div class="delete-account-page">
    <section class="da-hero">
      <div class="da-container">
        <span class="da-eyebrow">Cleanatdoorstep • Privacy &amp; Data Control</span>
        <h1>Account &amp; Data <span class="text-gradient">Deletion Request</span></h1>
        <p class="da-subtitle">
          Request permanent deletion of your <strong>Cleanatdoorstep</strong> account and associated personal data.
          You can submit a request below without installing the mobile app, or directly from inside the Cleanatdoorstep app under <strong>Profile &rarr; Request Account Deletion</strong>.
        </p>
      </div>
    </section>

    <section class="da-body">
      <div class="da-container da-grid">
        <!-- Left Column: Policy & Data Transparency -->
        <div class="da-info-col">
          <div class="glass-card da-card">
            <h2>How Account Deletion Works</h2>
            <ol class="da-steps">
              <li>
                <strong>In-App Option:</strong> Open the <strong>Cleanatdoorstep</strong> app or web dashboard, go to
                <em>Profile &rarr; Account Deletion</em>, confirm your request, and submit.
              </li>
              <li>
                <strong>Web Request (No App Required):</strong> Fill out the deletion request form on this page using your
                registered email address (and optional phone number).
              </li>
              <li>
                <strong>Verification &amp; Processing:</strong> Our support &amp; privacy team verifies the request and
                permanently deletes your account and personal data within <strong>7 business days</strong> (and no later than 30 days).
              </li>
              <li>
                <strong>Confirmation:</strong> Once completed, you will receive an email confirmation at your registered address.
              </li>
            </ol>
          </div>

          <div class="glass-card da-card da-card-deleted">
            <div class="da-card-title-row">
              <span class="da-badge-icon deleted">🗑️</span>
              <h2>Data Permanently Deleted</h2>
            </div>
            <p class="da-muted">When your Cleanatdoorstep account deletion request is approved and processed, the following data is permanently erased:</p>
            <ul class="da-list">
              <li>Account profile details (full name, email address, mobile number, doorstep address, profile photo, and Google sign-in link)</li>
              <li>Saved vehicles (make, model, vehicle type, and registration/plate numbers)</li>
              <li>Saved bank account / UPI payout details</li>
              <li>E-Points wallet balance, referral code links, wishlists, and notification logs</li>
              <li>Support tickets, uploaded images, and all active login / API access tokens</li>
            </ul>
          </div>

          <div class="glass-card da-card da-card-retained">
            <div class="da-card-title-row">
              <span class="da-badge-icon retained">🛡️</span>
              <h2>Retained Data &amp; Retention Period</h2>
            </div>
            <p class="da-muted">Certain records may be retained strictly where required by law, fraud prevention, or financial compliance:</p>
            <ul class="da-list">
              <li>
                <strong>Tax &amp; Payment Records (Up to 7 Years):</strong> Completed payment gateway references, GST invoices,
                and statutory accounting records required under applicable Indian tax and commercial laws are retained in archived/anonymized form.
              </li>
              <li>
                <strong>Security &amp; Backup Logs (Up to 90 Days):</strong> Server security logs, fraud-prevention records, and encrypted database backups automatically expire and purge within 90 days.
              </li>
              <li>
                <strong>Deletion Audit Record:</strong> Your request reference ID and completion timestamp are retained to verify compliance.
              </li>
            </ul>
          </div>

          <div class="glass-card da-card">
            <h3>Need Help? Contact Privacy Support</h3>
            <p class="da-muted" style="margin-bottom:0.75rem;">
              If you cannot access your registered email or need manual assistance, contact Cleanatdoorstep Support:
            </p>
            <div class="da-support-links">
              <a href="mailto:info@cleanatdoorstep.com">✉️ info@cleanatdoorstep.com</a>
              <a href="tel:+919910226873">📞 +91 99102 26873</a>
            </div>
          </div>
        </div>

        <!-- Right Column: Working Request Form -->
        <div class="da-form-col">
          <div class="glass-card da-form-card">
            <div v-if="submittedRequest" class="da-success-box">
              <div class="da-success-icon">✓</div>
              <h2>Deletion Request Submitted</h2>
              <p class="da-muted">
                Thank you. Your account deletion request for <strong>Cleanatdoorstep</strong> has been recorded and queued for manual verification.
              </p>

              <div class="da-ref-box">
                <div><span>Reference ID:</span> <strong>{{ submittedRequest.reference_code }}</strong></div>
                <div><span>Email:</span> <strong>{{ submittedRequest.email }}</strong></div>
                <div><span>Status:</span> <strong class="status-pill">{{ submittedRequest.status }}</strong></div>
              </div>

              <p class="da-muted" style="font-size:0.84rem;margin-top:1rem;">
                We have sent a confirmation notice (where email delivery is active) and will process your deletion within <strong>7 business days</strong>.
                If you change your mind before processing, please reply to <a href="mailto:info@cleanatdoorstep.com">info@cleanatdoorstep.com</a> with your Reference ID.
              </p>

              <button type="button" class="btn btn-outline btn-sm" style="margin-top:1.25rem;" @click="resetForm">
                Submit Another Request
              </button>
            </div>

            <form v-else @submit.prevent="submitRequest" class="da-form">
              <div class="da-form-header">
                <h2>Submit Account Deletion Request</h2>
                <p class="da-muted">Enter the details associated with your Cleanatdoorstep account.</p>
              </div>

              <div class="da-field">
                <label for="da-name">Full Name <span class="req">*</span></label>
                <input
                  id="da-name"
                  v-model="form.name"
                  type="text"
                  class="form-input"
                  placeholder="Enter your full name"
                  required
                />
              </div>

              <div class="da-field">
                <label for="da-email">Registered Email Address <span class="req">*</span></label>
                <input
                  id="da-email"
                  v-model="form.email"
                  type="email"
                  class="form-input"
                  placeholder="you@example.com"
                  required
                />
              </div>

              <div class="da-field">
                <label for="da-phone">Registered Mobile Number (Optional)</label>
                <input
                  id="da-phone"
                  v-model="form.phone"
                  type="tel"
                  class="form-input"
                  placeholder="10-digit mobile number"
                  maxlength="15"
                />
              </div>

              <div class="da-field">
                <label for="da-reason">Reason for Account Deletion (Optional)</label>
                <textarea
                  id="da-reason"
                  v-model="form.reason"
                  class="form-input"
                  rows="3"
                  placeholder="Tell us why you would like to delete your account..."
                ></textarea>
              </div>

              <label class="da-checkbox-row">
                <input v-model="form.confirm_deletion" type="checkbox" required />
                <span>
                  I confirm that I want to permanently delete my <strong>Cleanatdoorstep</strong> account and associated personal data, and I understand this action cannot be undone once processed.
                </span>
              </label>

              <div v-if="errorMessage" class="da-alert da-alert-error">
                {{ errorMessage }}
              </div>

              <button type="submit" class="btn btn-danger da-submit-btn" :disabled="submitting">
                {{ submitting ? 'Submitting Request...' : 'Request Account Deletion' }}
              </button>
            </form>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  name: 'DeleteAccountView',
  data() {
    return {
      form: {
        name: '',
        email: '',
        phone: '',
        reason: '',
        confirm_deletion: false,
      },
      submitting: false,
      errorMessage: '',
      submittedRequest: null,
    };
  },
  mounted() {
    document.title = 'Account Deletion Request | Cleanatdoorstep';
  },
  methods: {
    async submitRequest() {
      this.errorMessage = '';
      if (!this.form.confirm_deletion) {
        this.errorMessage = 'Please check the confirmation box before submitting.';
        return;
      }

      this.submitting = true;
      try {
        const { data } = await axios.post('/api/account-deletion-request', this.form);
        this.submittedRequest = data.request;
      } catch (err) {
        const errs = err.response?.data?.errors;
        if (errs) {
          this.errorMessage = Object.values(errs).flat().join(' ');
        } else {
          this.errorMessage = err.response?.data?.message || 'Unable to submit request. Please try again.';
        }
      } finally {
        this.submitting = false;
      }
    },
    resetForm() {
      this.submittedRequest = null;
      this.errorMessage = '';
      this.form = {
        name: '',
        email: '',
        phone: '',
        reason: '',
        confirm_deletion: false,
      };
    },
  },
};
</script>

<style scoped>
.delete-account-page {
  min-height: 75vh;
  padding-bottom: 4rem;
}

.da-container {
  width: min(1140px, calc(100% - 32px));
  margin: 0 auto;
}

.da-hero {
  padding: 3.5rem 0 2rem;
  border-bottom: 1px solid var(--border-color);
  background: linear-gradient(180deg, rgba(0, 180, 255, 0.08), transparent);
}

.da-eyebrow {
  display: inline-block;
  padding: 0.3rem 0.85rem;
  border-radius: 999px;
  border: 1px solid rgba(0, 180, 255, 0.35);
  background: rgba(0, 180, 255, 0.08);
  color: var(--accent-cyan);
  font-size: 0.78rem;
  font-weight: 700;
  margin-bottom: 0.85rem;
}

.da-hero h1 {
  font-size: clamp(1.9rem, 3.6vw, 2.75rem);
  font-weight: 800;
  margin: 0 0 0.75rem;
}

.da-subtitle {
  max-width: 760px;
  color: var(--text-secondary);
  font-size: 0.98rem;
  line-height: 1.7;
  margin: 0;
}

.da-body {
  padding-top: 2.25rem;
}

.da-grid {
  display: grid;
  grid-template-columns: 1.15fr 0.95fr;
  gap: 1.75rem;
  align-items: start;
}

@media (max-width: 900px) {
  .da-grid {
    grid-template-columns: 1fr;
  }
}

.da-info-col {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.da-card {
  padding: 1.5rem;
}

.da-card h2 {
  font-size: 1.15rem;
  margin: 0 0 0.75rem;
}

.da-card h3 {
  font-size: 1.02rem;
  margin: 0 0 0.5rem;
}

.da-card-title-row {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  margin-bottom: 0.6rem;
}

.da-card-title-row h2 {
  margin: 0;
}

.da-badge-icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1rem;
}

.da-badge-icon.deleted {
  background: rgba(239, 68, 68, 0.14);
}

.da-badge-icon.retained {
  background: rgba(16, 185, 129, 0.14);
}

.da-muted {
  color: var(--text-secondary);
  font-size: 0.88rem;
  line-height: 1.6;
  margin: 0 0 0.75rem;
}

.da-steps,
.da-list {
  margin: 0;
  padding-left: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
  font-size: 0.88rem;
  line-height: 1.6;
  color: var(--text-secondary);
}

.da-support-links {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem;
}

.da-support-links a {
  color: var(--accent-cyan);
  text-decoration: none;
  font-weight: 600;
  font-size: 0.9rem;
}

.da-form-card {
  padding: 1.75rem;
  position: sticky;
  top: 1.5rem;
}

.da-form-header h2 {
  font-size: 1.25rem;
  margin: 0 0 0.35rem;
}

.da-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.da-field label {
  display: block;
  font-size: 0.84rem;
  font-weight: 600;
  color: var(--text-secondary);
  margin-bottom: 0.35rem;
}

.req {
  color: #ef4444;
}

.da-checkbox-row {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  font-size: 0.82rem;
  line-height: 1.55;
  color: var(--text-secondary);
  cursor: pointer;
  background: rgba(239, 68, 68, 0.06);
  border: 1px solid rgba(239, 68, 68, 0.22);
  border-radius: 10px;
  padding: 0.75rem 0.9rem;
}

.da-checkbox-row input {
  margin-top: 0.2rem;
  flex-shrink: 0;
}

.da-alert-error {
  padding: 0.75rem 0.9rem;
  border-radius: 8px;
  background: rgba(239, 68, 68, 0.12);
  border: 1px solid rgba(239, 68, 68, 0.35);
  color: #f87171;
  font-size: 0.85rem;
}

.da-submit-btn {
  width: 100%;
  padding: 0.85rem 1.25rem;
  font-weight: 700;
  border-radius: 10px;
  background: #dc2626;
  color: #ffffff;
  border: none;
  cursor: pointer;
}

.da-submit-btn:hover:not(:disabled) {
  background: #b91c1c;
}

.da-submit-btn:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.da-success-box {
  text-align: center;
  padding: 1rem 0.25rem;
}

.da-success-icon {
  width: 56px;
  height: 56px;
  margin: 0 auto 1rem;
  border-radius: 50%;
  background: rgba(16, 185, 129, 0.15);
  color: #10b981;
  font-size: 1.75rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
}

.da-ref-box {
  text-align: left;
  background: var(--bg-secondary);
  border: 1px solid var(--border-color);
  border-radius: 10px;
  padding: 1rem;
  margin-top: 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  font-size: 0.88rem;
}

.da-ref-box span {
  color: var(--text-muted);
  margin-right: 0.35rem;
}

.status-pill {
  text-transform: uppercase;
  color: var(--accent-amber);
}
</style>
