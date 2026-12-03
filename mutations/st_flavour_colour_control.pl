# A control character in a flavour colour is no longer refused.
s/!preg_match\(\x27\/\[\\x00-\\x1f\\x7f\]\/\x27, \$value\)/true/;
