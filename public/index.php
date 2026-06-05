<?php

declare(strict_types=1);

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>System Monitoring</title>
    <link rel="stylesheet" href="/public/assets/style.css">
</head>
<body>
<div class="container">
    <header class="page-header">
        <h1>System Monitoring</h1>
        <p>Manage servers and view monitoring history.</p>
    </header>

    <section class="panel">
        <div class="panel-header">
            <h2>Servers</h2>
            <div class="panel-actions">
                <button type="button" id="refreshServersBtn" class="btn btn-secondary">Refresh</button>
                <button type="button" id="runMonitoringBtn" class="btn btn-primary">Run monitoring now</button>
            </div>
        </div>
        <div id="runMonitoringMessage" class="message" role="status" aria-live="polite"></div>
        <div id="serversTableWrap" class="table-wrap">
            <div class="table-loading" aria-hidden="true">
                <div class="lds-ring"><div></div><div></div><div></div><div></div></div>
            </div>
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Target</th>
                    <th>Web Server</th>
                    <th>Active</th>
                    <th>CPU/Memory</th>
                    <th>Latest Status</th>
                    <th>Last Checked</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody id="serversTableBody">
                <tr>
                    <td colspan="10" class="empty">Loading servers...</td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>

    <div class="two-column">
        <section class="panel">
            <div class="panel-header">
                <h2 id="formTitle">Create Server</h2>
                <button type="button" id="newServerBtn" class="btn btn-secondary">New</button>
            </div>

            <div id="formMessage" class="message" role="status" aria-live="polite"></div>

            <form id="serverForm" novalidate>
                <input type="hidden" id="serverId" name="serverId">

                <div class="form-row">
                    <label for="name">Name</label>
                    <input type="text" id="name" name="name" required>
                </div>

                <div class="form-row">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3"></textarea>
                </div>

                <div class="form-row">
                    <label for="connection_type">Connection Type</label>
                    <select id="connection_type" name="connection_type" required>
                        <option value="ssh">ssh</option>
                        <option value="docker">docker</option>
                        <option value="http">http</option>
                    </select>
                </div>

                <div id="group_hostname" class="form-row form-group-ssh">
                    <label for="hostname">Hostname</label>
                    <input type="text" id="hostname" name="hostname">
                </div>

                <div id="group_ip_address" class="form-row form-group-ssh">
                    <label for="ip_address">IP Address</label>
                    <input type="text" id="ip_address" name="ip_address">
                </div>

                <div id="group_ssh_user" class="form-row form-group-ssh">
                    <label for="ssh_user">SSH User</label>
                    <input type="text" id="ssh_user" name="ssh_user">
                </div>

                <div id="group_ssh_port" class="form-row form-group-ssh">
                    <label for="ssh_port">SSH Port</label>
                    <input type="number" id="ssh_port" name="ssh_port" min="1" max="65535" placeholder="22">
                </div>

                <div id="group_ssh_private_key" class="form-row form-group-ssh">
                    <label for="ssh_private_key">SSH Private Key</label>
                    <textarea id="ssh_private_key" name="ssh_private_key" rows="8" placeholder="-----BEGIN OPENSSH PRIVATE KEY-----&#10;...&#10;-----END OPENSSH PRIVATE KEY-----"></textarea>
                    <p class="form-help">The private key will be saved as a file in the monitoring container. It will not be stored in the database or shown again.</p>
                </div>

                <div id="group_ssh_key_path" class="form-row form-group-ssh">
                    <label for="ssh_key_path">SSH Key Path</label>
                    <input type="text" id="ssh_key_path" name="ssh_key_path" placeholder="Generated automatically" readonly>
                </div>

                <div id="generatedPublicKeyWrap" class="form-row hidden">
                    <label for="generated_public_key">Generated Public Key</label>
                    <textarea id="generated_public_key" rows="6" readonly></textarea>
                    <p class="form-help">Copy this public key to the remote server's ~/.ssh/authorized_keys file.</p>
                </div>

                <div id="group_docker_container_name" class="form-row form-group-docker">
                    <label for="docker_container_name">Docker Container Name</label>
                    <input type="text" id="docker_container_name" name="docker_container_name">
                </div>

                <div id="group_url" class="form-row form-group-http">
                    <label for="url">URL</label>
                    <input type="url" id="url" name="url" placeholder="https://example.com">
                </div>

                <div id="group_web_server_type" class="form-row form-group-ssh form-group-docker">
                    <label for="web_server_type">Web Server Type</label>
                    <input type="text" id="web_server_type" name="web_server_type" placeholder="nginx, apache...">
                </div>

                <div class="form-row checkbox-row">
                    <label>
                        <input type="checkbox" id="is_active" name="is_active" checked>
                        Is active
                    </label>
                </div>

                <div class="form-row checkbox-row">
                    <label>
                        <input type="checkbox" id="monitor_usage" name="monitor_usage">
                        Monitor CPU/Memory usage
                    </label>
                </div>

                <div class="form-actions">
                    <button type="submit" id="saveServerBtn" class="btn btn-primary">Create server</button>
                    <button type="button" id="cancelEditBtn" class="btn btn-secondary hidden">Cancel edit</button>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="panel-header">
                <h2>Checks / History</h2>
                <button type="button" id="refreshChecksBtn" class="btn btn-secondary" disabled>Refresh checks</button>
            </div>
            <p id="checksTitle" class="checks-title">Select a server to view checks.</p>
            <div id="checksTableWrap" class="table-wrap">
                <div class="table-loading" aria-hidden="true">
                    <div class="lds-ring"><div></div><div></div><div></div><div></div></div>
                </div>
                <table>
                    <thead>
                    <tr>
                        <th>Checked At</th>
                        <th>Status</th>
                        <th>Online</th>
                        <th>HTTP</th>
                        <th>Response (ms)</th>
                        <th>CPU (%)</th>
                        <th>Memory (%)</th>
                        <th>Error</th>
                    </tr>
                    </thead>
                    <tbody id="checksTableBody">
                    <tr>
                        <td colspan="8" class="empty">No server selected.</td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="/public/assets/app.js" defer></script>
</body>
</html>

