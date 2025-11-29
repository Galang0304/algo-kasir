// Minimal JS: confirm actions and simple helpers
document.addEventListener('click', (e) => {
  const t = e.target;
  if (t.matches('[data-confirm]')) {
    if (!confirm(t.getAttribute('data-confirm'))) {
      e.preventDefault();
    }
  }
});

// Sidebar toggle for mobile
window.addEventListener('DOMContentLoaded', () => {
  const layout = document.querySelector('.layout');
  if (!layout) return;
  document.querySelectorAll('#toggleSidebar').forEach(btn => {
    btn.addEventListener('click', () => {
      layout.classList.toggle('sidebar-open');
    });
  });
  // Close sidebar after navigating (mobile)
  document.querySelectorAll('.sidebar .nav a').forEach(a => {
    a.addEventListener('click', () => {
      layout.classList.remove('sidebar-open');
    });
  });

  // Desktop collapse button
  const collapseBtn = document.getElementById('collapseSidebar');
  const LS_KEY = 'sidebarCollapsed';
  function applyPersisted(){
    if (window.innerWidth > 860) {
      const saved = localStorage.getItem(LS_KEY);
      if (saved === '1') layout.classList.add('sidebar-collapsed');
    } else {
      layout.classList.remove('sidebar-collapsed');
    }
  }
  applyPersisted();
  collapseBtn && collapseBtn.addEventListener('click', () => {
    layout.classList.toggle('sidebar-collapsed');
    const isCollapsed = layout.classList.contains('sidebar-collapsed');
    localStorage.setItem(LS_KEY, isCollapsed ? '1' : '0');
    collapseBtn.textContent = isCollapsed ? '▶ Sidebar' : '◀ Sidebar';
  });
  window.addEventListener('resize', applyPersisted);
  if (collapseBtn) {
    const initCollapsed = layout.classList.contains('sidebar-collapsed');
    collapseBtn.textContent = initCollapsed ? '▶ Sidebar' : '◀ Sidebar';
  }

  // Close modal with ESC
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const overlay = document.getElementById('modalOverlay');
      if (overlay && !overlay.hidden) {
        overlay.hidden = true; document.body.style.overflow='auto';
      }
    }
  });

  // Cart: live cash/change and button state
  const cashInput = document.getElementById('cashInput');
  const changeOut = document.getElementById('changeOut');
  const checkoutBtn = document.getElementById('checkoutBtn');
  const totalEl = document.getElementById('orderTotal');
  const total = totalEl ? parseInt(totalEl.getAttribute('data-total') || '0', 10) : 0;
  const fmt = (v) => {
    try { return new Intl.NumberFormat('id-ID', { style:'currency', currency:'IDR', maximumFractionDigits:0 }).format(v); }
    catch(e){ return 'Rp ' + (v||0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  };
  const updateState = () => {
    if (!cashInput) return;
    const val = parseInt(cashInput.value || '0', 10);
    const change = Math.max(0, val - total);
    if (changeOut) changeOut.textContent = fmt(change);
    if (checkoutBtn) checkoutBtn.disabled = !(Number.isFinite(val) && val >= total && total > 0);
  };
  if (cashInput){
    cashInput.addEventListener('input', updateState);
    updateState();
  }
});
