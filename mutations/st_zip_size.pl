# An entry whose size differs from the manifest's is handed out (both size checks).
s/ \|\| \(int\) \$stat\['size'\] !== \$entry\['size'\]//;
s/ \|\| strlen\(\$bytes\) !== \$entry\['size'\]//;
