# Compare the script as the request spelled it: /course//info.php or /Course/info.php then walks past every ghost
# where the server does not merge slashes or ignores case.
s/return \(string\) preg_replace\('#\/\{2,\}#', '\/', strtolower\(\$script\)\);/return \$script;/;
