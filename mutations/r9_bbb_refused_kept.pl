# A meeting the server refused with another error is left out of the answer again, so it is asked at every request.
s/\$facts\[\$key\] = self::fact_of_error\(\$e\) \?\? self::NO_EVIDENCE;/if ((\$f = self::fact_of_error(\$e)) !== null) { \$facts[\$key] = \$f; }/;
