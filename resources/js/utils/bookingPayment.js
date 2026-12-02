/**
 * Shared helpers for computing order totals, advance/paid amounts, and remaining rest amounts.
 */

export function isSubscriptionWash(order) {
  if (!order) return false;
  return (
    order.payment_method === 'subscription' ||
    Boolean(
      order.package &&
        (order.package.is_subscription || [4, 26].includes(Number(order.package.max_bookings)))
    )
  );
}

export function getOrderTotalPrice(order) {
  if (!order) return 0;
  const total = parseFloat(order.total_price ?? 0);
  if (total > 0) return total;

  if (isSubscriptionWash(order) && order.package) {
    const base = parseFloat(order.package.price ?? 0);
    if (base > 0) {
      const gst = Math.round(base * 0.18);
      return base + gst;
    }
  }
  return 0;
}

export function getAdvancePaidAmount(order) {
  if (!order) return 0;
  if (order.advance_paid !== undefined && order.advance_paid !== null) {
    return Math.max(0, parseFloat(order.advance_paid) || 0);
  }

  const total = getOrderTotalPrice(order);
  if (order.payment_status === 'paid') {
    const paid = parseFloat(order.paid_amount ?? 0);
    return paid > 0 ? paid : total;
  }

  return Math.max(0, parseFloat(order.paid_amount ?? 0) || 0);
}

export function getRestAmount(order) {
  if (!order) return 0;
  if (order.rest_amount !== undefined && order.rest_amount !== null) {
    return Math.max(0, parseFloat(order.rest_amount) || 0);
  }

  if (
    order.payment_status === 'paid' ||
    order.payment_status === 'refunded' ||
    isSubscriptionWash(order)
  ) {
    return 0;
  }

  const total = getOrderTotalPrice(order);
  const paid = getAdvancePaidAmount(order);
  return Math.max(0, total - paid);
}

export function formatAmount(value) {
  return (parseFloat(value) || 0).toFixed(2);
}
