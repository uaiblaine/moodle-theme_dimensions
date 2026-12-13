# Leave the price row out of a receding card's inks (R10-L5): the amount and "Free" stay at full contrast over a
# dimmed card while the listing previews another. The sweep exercises category_scss_test.
s/,\n    \.dim-vitrine--previewing \.dim-card--dim \.dim-card__price,\n    \.dim-vitrine--previewing \.dim-card--dim \.dim-card__amount,\n    \.dim-vitrine--previewing \.dim-card--dim \.dim-card__price--free \.dim-card__amount \{/ {/;
