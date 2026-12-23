# Remember a row only when it takes the focus: a browser that does not focus a link on a press loses the row.
s/\n[^\n]*document\.addEventListener\('click', hold, true\);//;
