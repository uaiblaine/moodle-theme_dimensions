# The list is read after the redraw took the pressed row out of it: the press throws and the focus is lost.
s/\[\.\.\.list\.querySelectorAll\('button'\)\]/[...row.parentElement.querySelectorAll('button')]/;
