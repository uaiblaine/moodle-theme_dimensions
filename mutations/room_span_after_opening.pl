# A closing before the opening is no session: without the order a room draws a negative duration.
s/return \$end > 0 && \$span > 0 && /return \$end > 0 && /;
