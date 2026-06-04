#!/bin/sh
set -eu

KEY_SOURCE="/run/keys/server_monitor.pub"
KEY_TARGET="/home/monitor/.ssh/authorized_keys"

if [ -f "$KEY_SOURCE" ]; then
  install -d -m 700 -o monitor -g monitor /home/monitor/.ssh
  cp "$KEY_SOURCE" "$KEY_TARGET"
  chown monitor:monitor "$KEY_TARGET"
  chmod 600 "$KEY_TARGET"
else
  echo "Warning: $KEY_SOURCE not found; SSH key auth for monitor is not configured."
fi

/usr/sbin/sshd
nginx -g 'daemon off;'


