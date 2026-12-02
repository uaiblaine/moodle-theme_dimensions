# Let the guest account count a method only a real account can use.
s/if \(\$guest\) \{\n            return false;\n        \}/if (false) {\n            return false;\n        }/;
