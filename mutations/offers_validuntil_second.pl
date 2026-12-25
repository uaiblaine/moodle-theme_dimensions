# Refuse the index in the last second of a window it counted, so every request of that second rebuilds it.
s/\(\$index\['validuntil'\] \?\? 0\) >= \$now/(\$index['validuntil'] ?? 0) > \$now/;
