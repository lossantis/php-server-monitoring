(function ($) {
    'use strict';

    var API_BASE = '/api';
    var state = {
        servers: [],
        selectedServerId: null,
        editingServerId: null
    };

    var STATUS_BADGES = {
        running: 'badge-running',
        stopped: 'badge-stopped',
        not_found: 'badge-not_found',
        unreachable: 'badge-unreachable',
        error: 'badge-error'
    };

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function normalizeStatus(status) {
        if (!status) {
            return 'unknown';
        }

        var normalized = String(status).toLowerCase();
        return STATUS_BADGES[normalized] ? normalized : 'unknown';
    }

    function statusBadge(status) {
        var normalized = normalizeStatus(status);
        var badgeClass = STATUS_BADGES[normalized] || 'badge-unknown';
        return '<span class="badge ' + badgeClass + '">' + escapeHtml(normalized) + '</span>';
    }

    function formatDate(value) {
        if (!value) {
            return '-';
        }

        var date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return escapeHtml(value);
        }

        return date.toLocaleString();
    }

    function serverTarget(server) {
        if (server.connection_type === 'ssh') {
            var pieces = [];
            if (server.hostname) {
                pieces.push(server.hostname);
            }
            if (server.ip_address) {
                pieces.push(server.ip_address);
            }
            return pieces.length > 0 ? pieces.join(' / ') : '-';
        }

        if (server.connection_type === 'docker') {
            return server.docker_container_name || '-';
        }

        if (server.connection_type === 'http') {
            return server.url || '-';
        }

        return '-';
    }

    function showMessage(selector, type, text) {
        var $message = $(selector);
        $message
            .removeClass('message-success message-error')
            .addClass('message-' + type)
            .text(text)
            .show();
    }

    function hideMessage(selector) {
        $(selector)
            .removeClass('message-success message-error')
            .text('')
            .hide();
    }

    function renderServers() {
        var $tbody = $('#serversTableBody');

        if (state.servers.length === 0) {
            $tbody.html('<tr><td colspan="10" class="empty">No servers found.</td></tr>');
            return;
        }

        var html = '';
        $.each(state.servers, function (_, server) {
            var latestStatus = server.last_check_status || server.status;
            var activeText = Number(server.is_active) === 1 ? 'Yes' : 'No';
            var monitorUsageText = Number(server.monitor_usage) === 1 ? 'Enabled' : 'Disabled';

            html += '<tr>' +
                '<td>' + escapeHtml(server.id) + '</td>' +
                '<td>' + escapeHtml(server.name) + '</td>' +
                '<td>' + escapeHtml(server.connection_type || '-') + '</td>' +
                '<td>' + escapeHtml(serverTarget(server)) + '</td>' +
                '<td>' + escapeHtml(server.web_server_type || '-') + '</td>' +
                '<td>' + activeText + '</td>' +
                '<td>' + monitorUsageText + '</td>' +
                '<td>' + statusBadge(latestStatus) + '</td>' +
                '<td>' + escapeHtml(formatDate(server.last_checked_at)) + '</td>' +
                '<td>' +
                '<div class="action-group">' +
                '<button type="button" class="btn btn-secondary btn-sm js-view-checks" data-id="' + escapeHtml(server.id) + '">History</button>' +
                '<button type="button" class="btn btn-secondary btn-sm js-edit" data-id="' + escapeHtml(server.id) + '">Edit</button>' +
                '<button type="button" class="btn btn-danger btn-sm js-delete" data-id="' + escapeHtml(server.id) + '">Delete</button>' +
                '</div>' +
                '</td>' +
                '</tr>';
        });

        $tbody.html(html);
    }

    function renderChecks(checks) {
        var $tbody = $('#checksTableBody');

        if (!checks || checks.length === 0) {
            $tbody.html('<tr><td colspan="8" class="empty">No checks found for this server.</td></tr>');
            return;
        }

        var html = '';
        $.each(checks, function (_, check) {
            var online = Number(check.is_online) === 1 ? 'Yes' : 'No';
            html += '<tr>' +
                '<td>' + escapeHtml(formatDate(check.checked_at)) + '</td>' +
                '<td>' + statusBadge(check.status) + '</td>' +
                '<td>' + online + '</td>' +
                '<td>' + escapeHtml(check.http_status_code || '-') + '</td>' +
                '<td>' + escapeHtml(check.response_time_ms || '-') + '</td>' +
                '<td>' + escapeHtml(check.cpu_usage || '-') + '</td>' +
                '<td>' + escapeHtml(check.memory_usage || '-') + '</td>' +
                '<td>' + escapeHtml(check.error_message || '-') + '</td>' +
                '</tr>';
        });

        $tbody.html(html);
    }

    function updateConnectionFields() {
        var type = $('#connection_type').val();

        $('#group_hostname, #group_ip_address, #group_ssh_user, #group_ssh_port, #group_ssh_private_key, #group_ssh_key_path, #group_docker_container_name, #group_url, #group_web_server_type')
            .addClass('hidden');

        if (type === 'ssh') {
            $('#group_hostname, #group_ip_address, #group_ssh_user, #group_ssh_port, #group_ssh_private_key, #group_ssh_key_path, #group_web_server_type').removeClass('hidden');
            return;
        }

        if (type === 'docker') {
            $('#group_docker_container_name, #group_web_server_type').removeClass('hidden');
            return;
        }

        if (type === 'http') {
            $('#group_url').removeClass('hidden');
        }
    }

    function clearIrrelevantFields(type) {
        if (type !== 'ssh') {
            $('#hostname, #ip_address, #ssh_user, #ssh_port, #ssh_private_key, #ssh_key_path').val('');
        }

        if (type !== 'docker') {
            $('#docker_container_name').val('');
        }

        if (type !== 'http') {
            $('#url').val('');
        }

        if (type === 'http') {
            $('#web_server_type').val('');
        }
    }

    function setFormMode(editing) {
        if (editing) {
            $('#formTitle').text('Edit Server');
            $('#saveServerBtn').text('Update server');
            $('#cancelEditBtn').removeClass('hidden');
            return;
        }

        $('#formTitle').text('Create Server');
        $('#saveServerBtn').text('Create server');
        $('#cancelEditBtn').addClass('hidden');
    }

    function resetForm() {
        $('#serverForm')[0].reset();
        $('#serverId').val('');
        $('#connection_type').val('ssh');
        $('#ssh_private_key').val('');
        $('#ssh_key_path').val('');
        $('#generated_public_key').val('');
        $('#generatedPublicKeyWrap').addClass('hidden');
        $('#is_active').prop('checked', true);
        $('#monitor_usage').prop('checked', false);
        state.editingServerId = null;
        setFormMode(false);
        hideMessage('#formMessage');
        updateConnectionFields();
    }

    function collectFormData() {
        var type = $('#connection_type').val();
        clearIrrelevantFields(type);

        var sshPortValue = $('#ssh_port').val();
        var payload = {
            name: $('#name').val().trim(),
            description: $('#description').val().trim(),
            hostname: $('#hostname').val().trim(),
            ip_address: $('#ip_address').val().trim(),
            connection_type: type,
            ssh_user: $('#ssh_user').val().trim(),
            ssh_port: sshPortValue ? Number(sshPortValue) : null,
            ssh_private_key: $('#ssh_private_key').val(),
            docker_container_name: $('#docker_container_name').val().trim(),
            url: $('#url').val().trim(),
            web_server_type: $('#web_server_type').val().trim(),
            is_active: $('#is_active').is(':checked'),
            monitor_usage: $('#monitor_usage').is(':checked') ? 1 : 0
        };

        // Send null instead of empty strings so backend stores clean nullable fields.
        $.each(payload, function (key, value) {
            if (value === '') {
                payload[key] = null;
            }
        });

        if (payload.connection_type !== 'ssh') {
            payload.ip_address = null;
            payload.ssh_user = null;
            payload.ssh_port = null;
            payload.ssh_private_key = null;
            if (payload.connection_type !== 'docker') {
                payload.hostname = null;
            }
        }

        if (payload.connection_type === 'ssh') {
            if (payload.ssh_private_key === null || payload.ssh_private_key === undefined || payload.ssh_private_key.trim() === '') {
                delete payload.ssh_private_key;
            }
        } else {
            delete payload.ssh_private_key;
        }

        if (payload.connection_type !== 'docker') {
            payload.docker_container_name = null;
        }

        if (payload.connection_type !== 'http') {
            payload.url = null;
        }

        if (payload.connection_type === 'http') {
            payload.web_server_type = null;
        }

        return payload;
    }

    function loadServers() {
        hideMessage('#runMonitoringMessage');

        return $.ajax({
            url: API_BASE + '/servers',
            method: 'GET',
            dataType: 'json'
        }).done(function (servers) {
            state.servers = Array.isArray(servers) ? servers : [];
            renderServers();
        }).fail(function (xhr) {
            state.servers = [];
            renderServers();
            showMessage('#runMonitoringMessage', 'error', apiErrorMessage(xhr, 'Could not load servers.'));
        });
    }

    function loadServerForEdit(id) {
        hideMessage('#formMessage');

        return $.ajax({
            url: API_BASE + '/servers/' + id,
            method: 'GET',
            dataType: 'json'
        }).done(function (server) {
            state.editingServerId = Number(id);

            $('#serverId').val(server.id);
            $('#name').val(server.name || '');
            $('#description').val(server.description || '');
            $('#connection_type').val(server.connection_type || 'ssh');
            $('#hostname').val(server.hostname || '');
            $('#ip_address').val(server.ip_address || '');
            $('#ssh_user').val(server.ssh_user || '');
            $('#ssh_port').val(server.ssh_port || '');
            $('#ssh_private_key').val(''); // Leave empty on edit
            $('#ssh_key_path').val(server.ssh_key_path || '');
            $('#generated_public_key').val('');
            $('#generatedPublicKeyWrap').addClass('hidden');
            $('#docker_container_name').val(server.docker_container_name || '');
            $('#url').val(server.url || '');
            $('#web_server_type').val(server.web_server_type || '');
            $('#is_active').prop('checked', Number(server.is_active) === 1);
            $('#monitor_usage').prop('checked', Number(server.monitor_usage) === 1);

            setFormMode(true);
            updateConnectionFields();
        }).fail(function (xhr) {
            showMessage('#formMessage', 'error', apiErrorMessage(xhr, 'Could not load server.'));
        });
    }

    function loadChecks(serverId) {
        state.selectedServerId = Number(serverId);
        $('#refreshChecksBtn').prop('disabled', false);

        var selected = findServer(serverId);
        var selectedName = selected ? selected.name : '#' + serverId;
        $('#checksTitle').text('Checks for ' + selectedName);

        return $.ajax({
            url: API_BASE + '/servers/' + serverId + '/checks',
            method: 'GET',
            dataType: 'json'
        }).done(function (checks) {
            renderChecks(Array.isArray(checks) ? checks : []);
        }).fail(function (xhr) {
            renderChecks([]);
            $('#checksTitle').text(apiErrorMessage(xhr, 'Could not load checks.'));
        });
    }

    function saveServer(payload) {
        var isEdit = state.editingServerId !== null;
        var url = isEdit ? API_BASE + '/servers/' + state.editingServerId : API_BASE + '/servers';
        var method = isEdit ? 'PUT' : 'POST';

        return $.ajax({
            url: url,
            method: method,
            data: JSON.stringify(payload),
            contentType: 'application/json',
            dataType: 'json'
        }).done(function (response) {
            resetForm();

            if (response && response.generated_public_key) {
                $('#generated_public_key').val(response.generated_public_key);
                $('#generatedPublicKeyWrap').removeClass('hidden');
                if (response.ssh_key_path) {
                    $('#ssh_key_path').val(response.ssh_key_path);
                }
                showMessage('#formMessage', 'success', 'Server saved. Copy this public key to the remote server\'s ~/.ssh/authorized_keys file.');
            } else {
                showMessage('#formMessage', 'success', isEdit ? 'Server updated.' : 'Server created.');
            }

            loadServers();
        }).fail(function (xhr) {
            showMessage('#formMessage', 'error', apiValidationOrError(xhr));
        });
    }

    function deleteServer(id) {
        return $.ajax({
            url: API_BASE + '/servers/' + id,
            method: 'DELETE',
            dataType: 'json'
        }).done(function () {
            if (state.selectedServerId === Number(id)) {
                state.selectedServerId = null;
                $('#checksTitle').text('Select a server to view checks.');
                $('#checksTableBody').html('<tr><td colspan="8" class="empty">No server selected.</td></tr>');
                $('#refreshChecksBtn').prop('disabled', true);
            }

            loadServers();
        }).fail(function (xhr) {
            showMessage('#runMonitoringMessage', 'error', apiErrorMessage(xhr, 'Could not delete server.'));
        });
    }

    function setMonitoringLoading(isLoading) {
        var $tables = $('#serversTableWrap, #checksTableWrap');
        $tables.toggleClass('is-loading', isLoading);
        $tables.attr('aria-busy', isLoading ? 'true' : 'false');
    }

    function apiValidationOrError(xhr) {
        var response = xhr && xhr.responseJSON ? xhr.responseJSON : null;

        if (response && response.errors) {
            var messages = [];
            $.each(response.errors, function (key, value) {
                messages.push(key + ': ' + value);
            });
            return messages.join(' | ');
        }

        return apiErrorMessage(xhr, 'Request failed.');
    }

    function apiErrorMessage(xhr, fallback) {
        if (xhr && xhr.responseJSON) {
            if (xhr.responseJSON.error) {
                return xhr.responseJSON.error;
            }
            if (xhr.responseJSON.message) {
                return xhr.responseJSON.message;
            }
        }

        return fallback;
    }

    function findServer(id) {
        var numericId = Number(id);
        var match = null;
        $.each(state.servers, function (_, server) {
            if (Number(server.id) === numericId) {
                match = server;
                return false;
            }
            return true;
        });
        return match;
    }

    function bindEvents() {
        $('#connection_type').on('change', function () {
            updateConnectionFields();
        });

        $('#serverForm').on('submit', function (event) {
            event.preventDefault();
            hideMessage('#formMessage');

            // Frontend validation for SSH servers on create
            var isCreating = state.editingServerId === null;
            var connectionType = $('#connection_type').val();
            var sshPrivateKey = $('#ssh_private_key').val().trim();

            if (isCreating && connectionType === 'ssh' && sshPrivateKey === '') {
                showMessage('#formMessage', 'error', 'ssh_private_key: SSH private key is required when creating an SSH server.');
                return;
            }

            saveServer(collectFormData());
        });

        $('#newServerBtn, #cancelEditBtn').on('click', function () {
            resetForm();
        });

        $('#refreshServersBtn').on('click', function () {
            loadServers();
        });

        $('#refreshChecksBtn').on('click', function () {
            if (state.selectedServerId !== null) {
                loadChecks(state.selectedServerId);
            }
        });

        $('#runMonitoringBtn').on('click', function () {
            var $button = $(this);
            $button.prop('disabled', true);
            setMonitoringLoading(true);

            $.ajax({
                url: API_BASE + '/monitoring/run',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({}),
                dataType: 'json'
            }).done(function () {
                showMessage('#runMonitoringMessage', 'success', 'Monitoring triggered. Refreshing server list...');
                var refreshes = [loadServers()];
                if (state.selectedServerId !== null) {
                    refreshes.push(loadChecks(state.selectedServerId));
                }
                $.when.apply($, refreshes).always(function () {
                    setMonitoringLoading(false);
                    $button.prop('disabled', false);
                });
            }).fail(function (xhr) {
                hideMessage('#runMonitoringMessage');
                showMessage('#runMonitoringMessage', 'error', apiErrorMessage(xhr, 'Could not trigger monitoring run.'));
                setMonitoringLoading(false);
                $button.prop('disabled', false);
            });
        });

        $('#serversTableBody').on('click', '.js-view-checks', function () {
            var id = $(this).data('id');
            loadChecks(id);
        });

        $('#serversTableBody').on('click', '.js-edit', function () {
            var id = $(this).data('id');
            loadServerForEdit(id);
        });

        $('#serversTableBody').on('click', '.js-delete', function () {
            var id = Number($(this).data('id'));
            if (!window.confirm('Delete server #' + id + '?')) {
                return;
            }
            deleteServer(id);
        });
    }

    $(function () {
        bindEvents();
        resetForm();
        loadServers();
    });
}(jQuery));

