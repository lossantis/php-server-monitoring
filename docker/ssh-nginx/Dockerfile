FROM debian:12-slim

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl \
        iputils-ping \
        nginx \
        openssh-server \
        procps \
    && rm -rf /var/lib/apt/lists/*

RUN useradd -m -s /bin/bash monitor \
    && mkdir -p /home/monitor/.ssh /var/run/sshd \
    && touch /home/monitor/.ssh/authorized_keys \
    && chown -R monitor:monitor /home/monitor/.ssh \
    && chmod 700 /home/monitor/.ssh \
    && chmod 600 /home/monitor/.ssh/authorized_keys

RUN sed -i 's/^#\?PasswordAuthentication .*/PasswordAuthentication no/' /etc/ssh/sshd_config \
    && sed -i 's/^#\?PubkeyAuthentication .*/PubkeyAuthentication yes/' /etc/ssh/sshd_config \
    && sed -i 's|^#\?AuthorizedKeysFile .*|AuthorizedKeysFile .ssh/authorized_keys|' /etc/ssh/sshd_config \
    && sed -i 's/^#\?PermitRootLogin .*/PermitRootLogin no/' /etc/ssh/sshd_config \
    && grep -q '^AllowUsers monitor$' /etc/ssh/sshd_config || echo 'AllowUsers monitor' >> /etc/ssh/sshd_config

COPY docker/ssh-nginx/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80 22

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

