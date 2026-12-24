# A retry reads the report while a write waits.
s/if \(writes\.current > 0\) \{\s*owed\.current = true;\s*return;\s*\}\s*read\(\);/read();/;
