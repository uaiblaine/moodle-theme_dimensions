# Draw the showcase's chips anew at every answer: a press one lands under is lost.
s/settleChips\(list, (chips\.filter\(\(chip\) => chip\.param !== CHIP_PERIOD\))\);/list.replaceChildren(...$1.map(createChip));/;
