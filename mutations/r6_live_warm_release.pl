# Keep the lock of a key found fresh once locked instead of releasing it at once.
s/\$lock->release\(\);(\s*\$facts\[\$key\] = \$fact;)/${1}/;
