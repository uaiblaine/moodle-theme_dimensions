# Fade the trail's days from the wrong side on a right-to-left page.
s/(&\.dir-rtl \.dim-cal__trailfade--back \{\s*background: linear-gradient\()270deg/${1}90deg/;
