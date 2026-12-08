# A room's key is a hash: without it a Zoom account's id leaves the server.
s/        return \$kind \. '-' \. substr\(hash_hmac\('sha256', \$kind \. '\|' \. \$value, get_site_identifier\(\)\), 0, 20\);/        return \$kind . '-' . \$value;/;
