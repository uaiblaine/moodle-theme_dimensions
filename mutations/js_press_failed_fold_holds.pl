# Let the held paints go only where the fold did not fail.
s/(forget\(\);)(\n\s+\/\/ A task later)/$1\n        }\n        {$2/;
