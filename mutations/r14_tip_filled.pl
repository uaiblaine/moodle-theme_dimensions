# Fill the name and leave its tooltip empty.
s/element\.closest\(TIP\)\?\.setAttribute/element.closest('.none')?.setAttribute/;
