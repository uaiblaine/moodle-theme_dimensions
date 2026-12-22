# A slash before the first colon makes any address relative.
s/strcspn\(\$address, '\?#'\)/strcspn(\$address, '?#\/')/;
