# A paid way that opens later counts beside one open now.
s/        if \(\$open\) \{\n            \$paid = \$open;/        if (false) {\n            \$paid = \$open;/;
