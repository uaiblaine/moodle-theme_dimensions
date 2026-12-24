# Make the Tab key wait for the click of a press that is over.
s/(=== 'Tab'\) \{\n\s+)end\(\);/$1window.clearTimeout(0);/;
