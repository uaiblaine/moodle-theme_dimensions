# A room's key is a hash: without it a Zoom account's id leaves the server.
s/substr\(hash_hmac\('sha256', \$message, get_site_identifier\(\)\), 0, 20\)/\$value/;
