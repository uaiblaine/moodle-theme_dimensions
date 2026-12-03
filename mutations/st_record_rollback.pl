# A record is no longer written in a transaction of its own: a failure leaves what was written before it.
s/\$transaction = \$DB->start_delegated_transaction\(\);/\$transaction = new class { public function allow_commit() {} public function rollback(\$e) { throw \$e; } };/;
