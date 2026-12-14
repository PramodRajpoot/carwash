/**
 * Determine whether a package belongs to the Outlet category.
 */
export function isOutletService(pkg, categories = []) {
  if (!pkg) return false;
  const cName = (pkg.category?.name || pkg.category_name || '').trim().toLowerCase();
  if (cName === 'outlet' || cName.includes('outlet')) return true;
  const outletCategory = Array.isArray(categories)
    ? categories.find(c => (c.name || '').trim().toLowerCase() === 'outlet')
    : null;
  return !!(outletCategory && Number(pkg.category_id) === Number(outletCategory.id));
}

/**
 * Convert a snake/kebab vehicle type code into a readable title-cased label.
 */
export function formatVehicleType(vt) {
  if (!vt) return '';
  return String(vt)
    .replace(/[_-]+/g, ' ')
    .replace(/\b\w/g, l => l.toUpperCase());
}

/**
 * Resolve a vehicle/service type code to its configured ServiceType display name.
 */
export function resolveServiceTypeName(code, serviceTypes = [], fallbackFormatter = formatVehicleType) {
  const normalized = (code || '').trim().toLowerCase();
  if (!normalized || normalized === 'all') return 'All Vehicles';
  const matched = Array.isArray(serviceTypes)
    ? serviceTypes.find(st => (st.code || '').toLowerCase() === normalized)
    : null;
  return matched ? matched.name : fallbackFormatter(code);
}

/**
 * Build dynamic sub-filter pills for the given packages using active service types.
 */
export function buildSubFilters(pkgs, serviceTypes = [], allLabel = 'All Vehicles', fallbackFormatter = formatVehicleType) {
  const list = [{ label: allLabel, value: 'all' }];
  const addedCodes = new Set();

  if (Array.isArray(serviceTypes)) {
    serviceTypes.forEach(st => {
      if (st.status === 'active' || !st.status) {
        const code = (st.code || '').toLowerCase();
        if (code && code !== 'all') {
          const count = pkgs.filter(p => (p.vehicle_type || '').toLowerCase() === code).length;
          if (count > 0 && !addedCodes.has(code)) {
            addedCodes.add(code);
            list.push({
              label: st.name,
              value: st.code,
              count,
            });
          }
        }
      }
    });
  }

  pkgs.forEach(p => {
    const code = (p.vehicle_type || '').toLowerCase();
    if (code && code !== 'all' && code !== 'home' && !addedCodes.has(code)) {
      addedCodes.add(code);
      const count = pkgs.filter(pkg => (pkg.vehicle_type || '').toLowerCase() === code).length;
      if (count > 0) {
        list.push({
          label: fallbackFormatter(code),
          value: code,
          count,
        });
      }
    }
  });

  return list;
}

/**
 * Check whether a package matches the currently selected vehicle/type sub-filter.
 */
export function matchesSubFilter(pkg, activeSubFilter) {
  if (!activeSubFilter || activeSubFilter === 'all') return true;
  const target = String(activeSubFilter).toLowerCase();
  const pvt = (pkg?.vehicle_type || '').toLowerCase();
  return pvt === target || pvt === 'all';
}

/**
 * Parse a package description into displayable bullet feature items.
 */
export function getPackageFeatures(desc) {
  if (!desc) return [];
  let lines = desc.split(/\r?\n|•/);
  if (lines.length <= 1 && desc.includes(',')) {
    lines = desc.split(',');
  }
  return lines
    .map(l => l.trim().replace(/^[-*•]\s*/, ''))
    .filter(l => l.length > 0);
}
