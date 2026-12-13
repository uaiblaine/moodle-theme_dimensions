# The earlier wrong draft: core is asked about any account id, a deleted one or none at all included.
s/return \$accountid > 0 && \\core_payment\\account::record_exists\(\$accountid\);/return true;/;
