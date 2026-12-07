import { ApiClient } from './api.js';

const api = new ApiClient(window.NEMS_API_BASE, window.NEMS_API_TOKEN);

const appView = document.getElementById('app-view');
const viewTitle = document.getElementById('view-title');
const navLinks = document.querySelectorAll('.nems-tool-sidebar a');
const compileBtn = document.getElementById('btn-compile');

// Add some dynamic CSS to the document for our tables
const style = document.createElement('style');
style.textContent = `
    .config-table { width: 100%; border-collapse: collapse; text-align: left; background: rgba(30, 41, 59, 0.6); border-radius: 6px; overflow: hidden; border: 1px solid var(--border-color); }
    .config-table th { padding: 12px 20px; background: rgba(15, 23, 42, 0.9); color: var(--text-muted); border-bottom: 2px solid var(--border-color); font-weight: bold; }
    .config-table td { padding: 12px 20px; border-bottom: 1px solid var(--border-color); vertical-align: middle; color: var(--text-light); }
    .config-table tr:hover { background: rgba(255,255,255,0.05); }
    .config-badge { padding: 4px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; background: #334155; }
    .config-badge.active { background: var(--success); color: white; }
    .config-badge.paused { background: var(--warning); color: white; }
    .config-btn { background: #334155; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 0.85rem; margin-left: 5px; transition: background 0.2s; }
    .config-btn:hover { background: #475569; }
    .config-btn.danger { background: var(--danger); color: white; }
    .config-btn.primary { background: var(--accent); color: var(--bg-darker); }
`;
document.head.appendChild(style);

function renderEndpointsTable(endpoints) {
    if (!endpoints || endpoints.length === 0) {
        return `<div style="padding: 20px; color: var(--text-muted);">No endpoints configured yet.</div>`;
    }

    let html = `
        <div style="margin-bottom: 15px;">
            <button class="config-btn primary"><i class="fa fa-plus"></i> Add New Endpoint</button>
        </div>
        <table class="config-table">
            <thead>
                <tr>
                    <th>Endpoint Name</th>
                    <th>Alias / Description</th>
                    <th>Address</th>
                    <th>Base Template</th>
                    <th>Status</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
    `;

    endpoints.forEach(ep => {
        const badgeClass = ep.status === 'ACTIVE' ? 'active' : 'paused';
        html += `
            <tr>
                <td><strong>${ep.hostname}</strong></td>
                <td>${ep.display_name || '-'}</td>
                <td><span style="font-family: monospace;">${ep.address}</span></td>
                <td>${ep.template_name || '-'}</td>
                <td><span class="config-badge ${badgeClass}">${ep.status}</span></td>
                <td style="text-align: right;">
                    <button class="config-btn primary" onclick="window.manageChecks('${ep.hostname}')"><i class="fa fa-tasks"></i> Manage Checks</button>
                    <button class="config-btn" onclick="alert('Edit Settings for ${ep.hostname}')"><i class="fa fa-cog"></i></button>
                    <button class="config-btn danger" onclick="alert('Delete ${ep.hostname}')"><i class="fa fa-trash"></i></button>
                </td>
            </tr>
        `;
    });

    html += `</tbody></table>`;
    return html;
}

// Helper to translate Nagios technobabble into human-friendly check names
function getFriendlyCheckName(command) {
    if (!command) return 'Custom Check';
    if (command.includes('check_ping') || command.includes('check_icmp')) return '<i class="fa fa-wifi"></i> Ping / Network Status';
    if (command.includes('check_http')) return '<i class="fa fa-globe"></i> Web Server (HTTP/HTTPS)';
    if (command.includes('check_disk')) return '<i class="fa fa-hdd-o"></i> Disk Space';
    if (command.includes('check_load')) return '<i class="fa fa-tachometer"></i> CPU Load';
    if (command.includes('check_ssh')) return '<i class="fa fa-terminal"></i> SSH Service';
    return `<i class="fa fa-cogs"></i> ${command.split('!')[0]}`; // Fallback to the base command name
}

// Attach to window so our inline onclick handlers can reach it
window.manageChecks = async function(hostname) {
    appView.innerHTML = '<div style="color: var(--text-muted);"><i class="fa fa-spinner fa-spin"></i> Loading checks...</div>';
    viewTitle.innerHTML = `<span style="color: var(--text-muted); cursor: pointer;" onclick="window.loadView('endpoints')"><i class="fa fa-server"></i> Endpoints</span> <i class="fa fa-angle-right" style="margin: 0 10px; color: var(--border-color);"></i> ${hostname}`;

    try {
        const allServices = await api.get('/services.php');
        
        // Let's dump all services to the browser console to see the exact keys
        console.log("🕵️ ALL RAW SERVICES:", allServices);

        // Loosened filter to catch arrays or alternate keys just in case
        const endpointChecks = allServices.filter(s => 
            s.hostname === hostname || 
            s.host_name === hostname ||
            (Array.isArray(s.hostname) && s.hostname.includes(hostname))
        );
        
        console.log(`🎯 FILTERED CHECKS FOR ${hostname}:`, endpointChecks);
        
        appView.innerHTML = renderChecksTable(hostname, endpointChecks);
    } catch (error) {
        appView.innerHTML = `<div class="alert alert-danger">Error loading checks: ${error.message}</div>`;
    }
};

function renderChecksTable(hostname, checks) {
    let html = `
        <div style="display: flex; justify-content: space-between; margin-bottom: 15px; align-items: center;">
            <button class="config-btn" onclick="window.loadView('endpoints')"><i class="fa fa-arrow-left"></i> Back to Endpoints</button>
            <button class="config-btn primary"><i class="fa fa-plus"></i> Add New Check</button>
        </div>
    `;

    if (checks.length === 0) {
        html += `<div style="padding: 40px; text-align: center; background: rgba(30, 41, 59, 0.6); border-radius: 6px; border: 1px dashed var(--border-color);">
            <i class="fa fa-shield" style="font-size: 3rem; color: var(--text-muted); margin-bottom: 15px;"></i>
            <h3 style="margin: 0 0 10px 0; color: white;">No Checks Configured</h3>
            <p style="color: var(--text-muted); margin-bottom: 20px;">This endpoint is only being monitored for basic UP/DOWN status.<br>Add checks to monitor disk space, web services, and more.</p>
            <button class="config-btn primary"><i class="fa fa-plus"></i> Add First Check</button>
        </div>`;
        return html;
    }

    html += `
        <table class="config-table">
            <thead>
                <tr>
                    <th>Check Type</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
    `;

    checks.forEach(check => {
        const badgeClass = check.status === 'ACTIVE' ? 'active' : 'paused';
        const friendlyName = getFriendlyCheckName(check.check_command);
        
        html += `
            <tr>
                <td><strong>${friendlyName}</strong></td>
                <td>${check.service_description || '-'}</td>
                <td><span class="config-badge ${badgeClass}">${check.status || 'ACTIVE'}</span></td>
                <td style="text-align: right;">
                    <button class="config-btn" onclick="alert('Configure ${check.service_description}')"><i class="fa fa-sliders"></i> Configure</button>
                    <button class="config-btn danger" onclick="alert('Remove ${check.service_description}')"><i class="fa fa-trash"></i></button>
                </td>
            </tr>
        `;
    });

    html += `</tbody></table>`;
    return html;
}

window.loadView = async function(route) {
    appView.innerHTML = '<div style="color: var(--text-muted);"><i class="fa fa-spinner fa-spin"></i> Loading data...</div>';
    
    navLinks.forEach(link => {
        link.classList.toggle('active', link.dataset.route === route);
    });

    try {
        if (route === 'endpoints' || route === 'hosts') {
            viewTitle.innerHTML = '<i class="fa fa-server"></i> Endpoints';
            const endpoints = await api.get('/hosts.php');
            appView.innerHTML = renderEndpointsTable(endpoints);
        } 
        else if (route === 'advanced') {
            viewTitle.innerHTML = '<i class="fa fa-cogs"></i> Advanced (Legacy)';
            appView.innerHTML = `<p style="color: var(--text-muted);">Raw Check Commands, legacy Services, and advanced configurations will live here.</p>`;
        } 
        else {
            viewTitle.innerText = route.charAt(0).toUpperCase() + route.slice(1).replace('-', ' ');
            appView.innerHTML = `<p style="color: var(--text-muted);">View for ${route} is under construction.</p>`;
        }
    } catch (error) {
        appView.innerHTML = `<div style="color: #ef4444; padding: 15px; border: 1px solid #fca5a5; background: rgba(239, 68, 68, 0.1); border-radius: 4px;">
            <strong>Error loading data:</strong> ${error.message}
        </div>`;
    }
}

function renderServicesTable(services) {
    if (!services || services.length === 0) {
        return `<div style="padding: 20px; color: var(--text-muted);">No services configured yet.</div>`;
    }

    let html = `
        <div style="margin-bottom: 15px;">
            <button class="config-btn primary"><i class="fa fa-plus"></i> Add New Service</button>
        </div>
        <table class="config-table">
            <thead>
                <tr>
                    <th>Host / Hostgroup</th>
                    <th>Service Description</th>
                    <th>Check Command</th>
                    <th>Template</th>
                    <th>Status</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
    `;

    services.forEach(service => {
        const badgeClass = service.status === 'ACTIVE' ? 'active' : 'paused';
        // Handle whether the service is assigned to a specific host or a hostgroup
        const assignedTo = service.hostname ? service.hostname : 
                          (service.hostgroup_name ? `Group: ${service.hostgroup_name}` : 'Unknown');

        html += `
            <tr>
                <td><strong>${assignedTo}</strong></td>
                <td>${service.service_description || '-'}</td>
                <td><span style="font-family: monospace; color: var(--accent);">${service.check_command || '-'}</span></td>
                <td>${service.template_name || '-'}</td>
                <td><span class="config-badge ${badgeClass}">${service.status || 'ACTIVE'}</span></td>
                <td style="text-align: right;">
                    <button class="config-btn" onclick="alert('Edit Service: ${service.service_description}')"><i class="fa fa-pencil"></i> Edit</button>
                    <button class="config-btn danger" onclick="alert('Delete Service: ${service.service_description}')"><i class="fa fa-trash"></i></button>
                </td>
            </tr>
        `;
    });

    html += `</tbody></table>`;
    return html;
}

navLinks.forEach(link => {
    link.addEventListener('click', (e) => {
        e.preventDefault();
        loadView(e.target.dataset.route);
    });
});

compileBtn.addEventListener('click', async () => {
    if (!confirm("Are you sure you want to compile and deploy the active configuration to Nagios?")) return;
    
    const originalText = compileBtn.innerHTML;
    compileBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Compiling...';
    compileBtn.disabled = true;
    
    try {
        const result = await api.post('/compile.php');
        alert(`Success: ${result.message}`);
    } catch (error) {
        alert(`Compilation Failed:\n\n${error.message}`);
    } finally {
        compileBtn.innerHTML = originalText;
        compileBtn.disabled = false;
    }
});

// Load default view
loadView('hosts');
