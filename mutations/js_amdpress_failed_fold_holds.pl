# Let the held paints of the AMD pages go only where the fold did not fail.
s/(pending\.resolve\(\);\n        \})(\n\s+\/\/ A task later)/$1\n    }\n    {$2/;
