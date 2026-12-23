# Draw the period's chip anew at every answer.
s/settleChips\(period, periods\);/period.replaceChildren(...periods.map(createChip));/;
