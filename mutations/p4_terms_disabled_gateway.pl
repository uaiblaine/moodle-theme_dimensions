# A gateway disabled on the account is kept, as if core offered it.
s/if \(empty\(\$row->gatewayenabled\) \|\| preg_match/if (preg_match/;
