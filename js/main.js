/* OrderFlow — main.js */

// ─── Sidebar Toggle ───────────────────────────────────────
function toggleSidebar() {
    const sidebar  = document.getElementById('sidebar');
    const overlay  = document.getElementById('sidebarOverlay');
    if (!sidebar) return;
    sidebar.classList.toggle('open');
    overlay.classList.toggle('show');
}

// ─── Bar Chart Animation ──────────────────────────────────
function animateBars() {
    document.querySelectorAll('.bar-fill[data-pct]').forEach(bar => {
        const pct = bar.getAttribute('data-pct');
        requestAnimationFrame(() => {
            setTimeout(() => { bar.style.width = pct + '%'; }, 150);
        });
    });
}

// ─── Pending Badge Count ──────────────────────────────────
function loadPendingCount() {
    const badge = document.getElementById('pendingCount');
    if (!badge) return;
    fetch('api/pending_count.php')
        .then(r => r.json())
        .then(d => { badge.textContent = d.count || '0'; })
        .catch(() => { badge.textContent = '0'; });
}

// ─── Auto-dismiss Flash ───────────────────────────────────
function autoDismissFlash() {
    const flash = document.getElementById('flashMsg');
    if (flash) {
        setTimeout(() => {
            flash.style.transition = 'opacity 0.5s, transform 0.5s';
            flash.style.opacity = '0';
            flash.style.transform = 'translateY(-10px)';
            setTimeout(() => flash.remove(), 500);
        }, 4000);
    }
}

// ─── Donut SVG Builder ────────────────────────────────────
function buildDonut(canvasId, data) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const size = 130, r = 48, cx = size / 2, cy = size / 2;
    const total = data.reduce((s, d) => s + d.value, 0);
    let startAngle = -Math.PI / 2;
    let paths = '';
    data.forEach(item => {
        const angle = (item.value / total) * 2 * Math.PI;
        const x1 = cx + r * Math.cos(startAngle);
        const y1 = cy + r * Math.sin(startAngle);
        const x2 = cx + r * Math.cos(startAngle + angle);
        const y2 = cy + r * Math.sin(startAngle + angle);
        const large = angle > Math.PI ? 1 : 0;
        paths += `<path d="M${cx},${cy} L${x1},${y1} A${r},${r} 0 ${large},1 ${x2},${y2} Z"
            fill="${item.color}" opacity="0.85"/>`;
        startAngle += angle;
    });
    canvas.innerHTML = `
        <svg width="${size}" height="${size}" viewBox="0 0 ${size} ${size}">
            <circle cx="${cx}" cy="${cy}" r="${r}" fill="var(--surface)"/>
            ${paths}
            <circle cx="${cx}" cy="${cy}" r="${r * 0.55}" fill="var(--bg2)"/>
            <text x="${cx}" y="${cy + 4}" text-anchor="middle" fill="var(--text)"
                font-size="14" font-weight="700" font-family="Syne,sans-serif">${total}</text>
        </svg>`;
}

// ─── Confirm Delete / Action ──────────────────────────────
function confirmAction(msg, url) {
    if (confirm(msg)) window.location.href = url;
}

// ─── Status Update Live Feedback ─────────────────────────
function showStatusSaved() {
    const el = document.getElementById('statusSavedMsg');
    if (!el) return;
    el.style.display = 'flex';
    el.style.animation = 'slideDown 0.3s ease';
    setTimeout(() => { el.style.opacity = '0'; setTimeout(() => el.style.display = 'none', 300); }, 2500);
}

// ─── Table Search Filter ──────────────────────────────────
function filterTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    if (!input) return;
    input.addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll(`#${tableId} tbody tr`).forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}

// ─── Init ─────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    animateBars();
    loadPendingCount();
    autoDismissFlash();
    filterTable('tableSearch', 'mainTable');

    // Build donut charts if present
    buildDonut('donutChart', window.donutData || []);
});
