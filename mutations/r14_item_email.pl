# Import a mail item without its recipient.
s/\$mail, true\) && \$lacks\('email'\)/\$mail, true) \&\& false/;
