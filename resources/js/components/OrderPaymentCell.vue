<template>
  <div style="min-width: 145px;">
    <!-- Status Badge -->
    <div style="margin-bottom: 0.3rem;">
      <span v-if="isSub" class="badge badge-emerald" style="font-size: 0.7rem;">
        ✓ Paid (Subscription)
      </span>
      <span v-else-if="order.payment_status === 'paid'" class="badge badge-emerald" style="font-size: 0.7rem;">
        ✓ Fully Paid
      </span>
      <span v-else-if="order.payment_status === 'partially_paid'" class="badge badge-amber" style="font-size: 0.7rem; font-weight: 700;">
        ⚠️ Partial Payment
      </span>
      <span v-else-if="order.payment_status === 'pending_payment'" class="badge badge-amber" style="font-size: 0.7rem;">
        ⏳ Pending Payment
      </span>
      <span v-else-if="order.payment_status === 'refunded'" class="badge badge-violet" style="font-size: 0.7rem;">
        ↩️ Refunded
      </span>
      <span v-else class="badge badge-rose" style="font-size: 0.7rem;">
        {{ order.payment_status === 'failed' ? '✗ Failed' : 'Unpaid' }}
      </span>
    </div>

    <!-- Advance Paid & Rest Amount Breakdown -->
    <div style="font-size: 0.75rem; line-height: 1.45;">
      <div style="display: flex; justify-content: space-between; gap: 0.5rem;">
        <span class="text-muted">{{ order.payment_status === 'paid' && order.payment_type !== 'partial' ? 'Paid:' : 'Advance Paid:' }}</span>
        <strong :style="{ color: paidAmount > 0 ? 'var(--accent-emerald)' : 'var(--text-muted)' }">
          ₹{{ formatAmount(paidAmount) }}
        </strong>
      </div>
      <div v-if="order.payment_type === 'partial' && order.payment_status === 'paid' && parseFloat(order.advance_amount || 0) > 0" style="font-size: 0.68rem; color: var(--text-muted);">
        (Initial Adv: ₹{{ formatAmount(order.advance_amount) }})
      </div>
      <div v-if="order.payment_status !== 'refunded'" style="display: flex; justify-content: space-between; gap: 0.5rem;">
        <span class="text-muted">Rest Amount:</span>
        <strong :style="{ color: restAmount > 0 ? 'var(--accent-amber)' : 'var(--text-muted)', fontWeight: restAmount > 0 ? 700 : 500 }">
          ₹{{ formatAmount(restAmount) }}
        </strong>
      </div>
    </div>

    <!-- Payment Method Badge -->
    <div style="margin-top: 0.3rem;">
      <span v-if="isSub" class="badge badge-cyan" style="font-size: 0.65rem;">📦 Subscription</span>
      <template v-else-if="order.payment_status === 'partially_paid'">
        <span v-if="order.payment_method === 'cod'" class="badge badge-amber" style="font-size: 0.65rem;">
          💵 Rest via COD
        </span>
        <span v-else class="badge badge-cyan" style="font-size: 0.65rem;">
          💳 Rest Online
        </span>
      </template>
      <template v-else>
        <span v-if="order.payment_method === 'cod'" class="badge badge-amber" style="font-size: 0.65rem;">💵 COD</span>
        <span v-else-if="order.payment_method === 'manual'" class="badge badge-cyan" style="font-size: 0.65rem;">✍️ Manual</span>
        <span v-else class="badge badge-cyan" style="font-size: 0.65rem;">💳 Online</span>
      </template>
    </div>
  </div>
</template>

<script>
import {
  isSubscriptionWash,
  getAdvancePaidAmount,
  getRestAmount,
  formatAmount,
} from '@/utils/bookingPayment';

export default {
  name: 'OrderPaymentCell',
  props: {
    order: {
      type: Object,
      required: true,
    },
  },
  computed: {
    isSub() {
      return isSubscriptionWash(this.order);
    },
    paidAmount() {
      return getAdvancePaidAmount(this.order);
    },
    restAmount() {
      return getRestAmount(this.order);
    },
  },
  methods: {
    formatAmount,
  },
};
</script>
