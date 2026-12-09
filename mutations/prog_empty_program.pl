# A program with no step to draw is neither a row nor a choice.
s/if\ \(\!\$leaves\)\ \{\n\ \ \ \ \ \ \ \ \ \ \ \ \ \ \ \ continue\;/if (false) {\n                continue;/;
