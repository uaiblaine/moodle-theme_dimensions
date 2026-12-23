# Leave the class report's bar deaf to the page's presses: every fold is at once.
s/\n        press\.listeners\.forEach\(\(\[type, listener\]\) => document\.addEventListener\(type, listener, true\)\);//;
