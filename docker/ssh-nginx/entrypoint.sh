#!/bin/sh
set -eu

KEY_SOURCE=""
KEY_TARGET="/home/monitor/.ssh/authorized_keys"

case "${HOSTNAME:-}" in
  server_3)
    KEY_SOURCE="/run/keys/server3_20260603.pub"
    ;;
  server_5)
    KEY_SOURCE="/run/keys/server5_20260603.pub"
    ;;
esac

if [ -n "$KEY_SOURCE" ] && [ -f "$KEY_SOURCE" ]; then
  install -d -m 700 -o monitor -g monitor /home/monitor/.ssh
  cp "$KEY_SOURCE" "$KEY_TARGET"
  chown monitor:monitor "$KEY_TARGET"
  chmod 600 "$KEY_TARGET"
else
  echo "Warning: no configured public key for ${HOSTNAME:-unknown}; SSH key auth for monitor is not configured."
fi

/usr/sbin/sshd
nginx -g 'daemon off;'


