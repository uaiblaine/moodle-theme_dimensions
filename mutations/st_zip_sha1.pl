# An entry whose bytes do not hash to the manifest's sha1 is handed out.
s/ \|\| sha1\(\$bytes\) !== \$entry\['sha1'\]//;
