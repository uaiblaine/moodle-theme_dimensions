# Leave a failed column choice to the retry when a filter is chosen.
s/\n        resend\(\);(\n        writeThenRead)/$1/;
