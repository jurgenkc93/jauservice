<?php

return [
    // Set the IP/CIDR of the actual Coolify reverse proxy; an empty value trusts no proxy.
    'proxies'=>env('TRUSTED_PROXIES'),
];
